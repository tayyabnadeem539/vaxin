<?php
/**
 * VAXIN Admin Panel — Account Management
 * Create and manage Admin, Hospital, and Parent/User accounts
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

$error = '';
$show_form = false;
$selected_type = 'parent';
$form_data = [
    'account_type'    => 'parent',
    'full_name'       => '',
    'hospital_name'   => '',
    'license_number'  => '',
    'contact_person'  => '',
    'email'           => '',
    'phone'           => '',
    'city'            => '',
    'address'         => '',
    'operating_hours' => '09:00 AM - 05:00 PM',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_account') {
        $show_form = true;
        $account_type     = clean_input($_POST['account_type'] ?? '');
        $email            = clean_input($_POST['email'] ?? '');
        $password         = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $full_name        = clean_input($_POST['full_name'] ?? '');
        $hospital_name    = clean_input($_POST['hospital_name'] ?? '');
        $license_number   = clean_input($_POST['license_number'] ?? '');
        $contact_person   = clean_input($_POST['contact_person'] ?? '');
        $phone            = clean_input($_POST['phone'] ?? '');
        $city             = clean_input($_POST['city'] ?? '');
        $address          = clean_input($_POST['address'] ?? '');
        $operating_hours  = clean_input($_POST['operating_hours'] ?? '09:00 AM - 05:00 PM');
        if ($operating_hours === '') {
            $operating_hours = '09:00 AM - 05:00 PM';
        }

        $selected_type = in_array($account_type, ['admin', 'hospital', 'parent'], true) ? $account_type : 'parent';
        $form_data = [
            'account_type'    => $selected_type,
            'full_name'       => $full_name,
            'hospital_name'   => $hospital_name,
            'license_number'  => $license_number,
            'contact_person'  => $contact_person,
            'email'           => $email,
            'phone'           => $phone,
            'city'            => $city,
            'address'         => $address,
            'operating_hours' => $operating_hours,
        ];

        // Common server-side validation
        if (!in_array($account_type, ['admin', 'hospital', 'parent'], true)) {
            $error = 'Please select a valid account type.';
        } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } elseif ($password === '' || strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirm_password) {
            $error = 'Password and Confirm Password do not match.';
        } elseif ($account_type === 'admin' && $full_name === '') {
            $error = 'Full Name is required for Admin accounts.';
        } elseif ($account_type === 'hospital' && ($hospital_name === '' || $license_number === '' || $phone === '' || $city === '' || $address === '')) {
            $error = 'Hospital Name, License Number, Contact Number, City, and Hospital Address are required for Hospital accounts.';
        } elseif ($account_type === 'parent' && ($full_name === '' || $phone === '')) {
            $error = 'Full Name and Contact Number are required for Parent / User accounts.';
        } else {
            // Check duplicate email
            $dup_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $dup_stmt->bind_param("s", $email);
            $dup_stmt->execute();
            $email_exists = $dup_stmt->get_result()->num_rows > 0;
            $dup_stmt->close();

            if ($email_exists) {
                $error = 'An account with this email address already exists.';
            } else {
                $license_exists = false;
                if ($account_type === 'hospital') {
                    $lic_stmt = $conn->prepare("SELECT id FROM hospitals WHERE license_number = ? LIMIT 1");
                    $lic_stmt->bind_param("s", $license_number);
                    $lic_stmt->execute();
                    $license_exists = $lic_stmt->get_result()->num_rows > 0;
                    $lic_stmt->close();
                }

                if ($license_exists) {
                    $error = 'This medical license number is already registered to another hospital.';
                } else {
                    $conn->begin_transaction();
                    try {
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        $status = 'active';

                        $u_stmt = $conn->prepare("INSERT INTO users (email, password_hash, role, status) VALUES (?, ?, ?, ?)");
                        $u_stmt->bind_param("ssss", $email, $password_hash, $account_type, $status);
                        if (!$u_stmt->execute()) {
                            throw new Exception('Failed to create user credentials.');
                        }
                        $new_user_id = $conn->insert_id;
                        $u_stmt->close();

                        if ($account_type === 'hospital') {
                            $h_stmt = $conn->prepare("INSERT INTO hospitals (user_id, hospital_name, license_number, contact_person, phone, address, city, operating_hours) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                            $h_stmt->bind_param("isssssss", $new_user_id, $hospital_name, $license_number, $contact_person, $phone, $address, $city, $operating_hours);
                            if (!$h_stmt->execute()) {
                                throw new Exception('Failed to create hospital profile.');
                            }
                            $h_stmt->close();
                        } elseif ($account_type === 'parent') {
                            $p_stmt = $conn->prepare("INSERT INTO parents (user_id, full_name, phone, address, city) VALUES (?, ?, ?, ?, ?)");
                            $p_stmt->bind_param("issss", $new_user_id, $full_name, $phone, $address, $city);
                            if (!$p_stmt->execute()) {
                                throw new Exception('Failed to create parent profile.');
                            }
                            $p_stmt->close();
                        }

                        $conn->commit();
                        $role_label = $account_type === 'parent' ? 'Parent / User' : ucfirst($account_type);
                        set_flash('success', "{$role_label} account ({$email}) created successfully and is active.");
                        redirect('/admin/accounts.php');
                    } catch (Throwable $e) {
                        $conn->rollback();
                        $error = 'Account creation failed: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Filters for Accounts Directory
$filter_role = clean_input($_GET['role'] ?? '');
if (!in_array($filter_role, ['', 'admin', 'hospital', 'parent'], true)) {
    $filter_role = '';
}
$filter_search = clean_input($_GET['search'] ?? '');

$query = "
    SELECT u.id, u.email, u.role, u.status, u.created_at,
           h.hospital_name, h.phone AS hospital_phone, h.city AS hospital_city, h.license_number,
           p.full_name AS parent_name, p.phone AS parent_phone, p.city AS parent_city
    FROM users u
    LEFT JOIN hospitals h ON h.user_id = u.id
    LEFT JOIN parents p ON p.user_id = u.id
    WHERE 1=1
";
$types = '';
$params = [];

if ($filter_role !== '') {
    $query .= " AND u.role = ?";
    $types .= 's';
    $params[] = $filter_role;
}

if ($filter_search !== '') {
    $query .= " AND (u.email LIKE ? OR h.hospital_name LIKE ? OR p.full_name LIKE ?)";
    $types .= 'sss';
    $st = '%' . $filter_search . '%';
    $params[] = $st;
    $params[] = $st;
    $params[] = $st;
}

$query .= " ORDER BY u.created_at DESC, u.id DESC";

$stmt = $conn->prepare($query);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$accounts = $stmt->get_result();

// Summary Metrics
$total_accounts   = (int)($conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0);
$admin_accounts   = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'admin'")->fetch_assoc()['c'] ?? 0);
$hospital_accounts = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'hospital'")->fetch_assoc()['c'] ?? 0);
$parent_accounts  = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'parent'")->fetch_assoc()['c'] ?? 0);

$page_title = 'Account Management — VAXIN Central Admin';
$page_heading = 'Account Management';
require_once __DIR__ . '/header.php';
?>

<!-- Header Action Bar -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-muted small mb-0">Provision and manage Admin, Hospital, and Parent / User portal accounts from one place.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-teal btn-sm" id="toggleCreateAccountBtn" aria-expanded="<?= $show_form ? 'true' : 'false' ?>">
            <i class="bi bi-person-plus me-1"></i> Add New Account
        </button>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Dynamic Account Creation Card -->
<div class="admin-card mb-4 <?= $show_form ? '' : 'd-none' ?>" id="createAccountCard">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title"><i class="bi bi-person-plus-fill text-teal me-2"></i>Create New Account</h6>
            <small class="text-muted">Select an account type to display its required fields.</small>
        </div>
        <button type="button" class="btn btn-outline-teal btn-sm" id="closeCreateAccountBtn">
            <i class="bi bi-x-lg me-1"></i> Close
        </button>
    </div>

    <div class="p-4">
        <form method="POST" action="<?= BASE_URL ?>/admin/accounts.php" id="createAccountForm" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_account">

            <!-- Account Type Selection -->
            <div class="mb-4">
                <label class="admin-label d-block mb-2">Account Type *</label>
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="radio" class="btn-check" name="account_type" id="roleAdmin" value="admin" <?= $selected_type === 'admin' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-teal w-100 py-2 text-start d-flex align-items-center gap-2" for="roleAdmin">
                            <i class="bi bi-shield-lock-fill fs-5"></i>
                            <div>
                                <div class="fw-bold">Admin</div>
                                <small class="opacity-75 d-block">Full system oversight</small>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-4">
                        <input type="radio" class="btn-check" name="account_type" id="roleHospital" value="hospital" <?= $selected_type === 'hospital' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-teal w-100 py-2 text-start d-flex align-items-center gap-2" for="roleHospital">
                            <i class="bi bi-hospital fs-5"></i>
                            <div>
                                <div class="fw-bold">Hospital</div>
                                <small class="opacity-75 d-block">Clinic &amp; vaccine stock portal</small>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-4">
                        <input type="radio" class="btn-check" name="account_type" id="roleParent" value="parent" <?= $selected_type === 'parent' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-teal w-100 py-2 text-start d-flex align-items-center gap-2" for="roleParent">
                            <i class="bi bi-people-fill fs-5"></i>
                            <div>
                                <div class="fw-bold">Parent / User</div>
                                <small class="opacity-75 d-block">Guardian &amp; child scheduling</small>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <!-- Admin Fields -->
                <div class="col-md-6 role-field-group" data-roles="admin">
                    <label for="adminFullName" class="admin-label">Full Name *</label>
                    <input type="text" name="full_name" id="adminFullName" class="form-control admin-input" placeholder="e.g., Dr. Sarah Ahmed" value="<?= htmlspecialchars($form_data['full_name']) ?>" data-required-for="admin">
                </div>

                <!-- Hospital Fields -->
                <div class="col-md-6 role-field-group" data-roles="hospital">
                    <label for="hospitalName" class="admin-label">Hospital Name *</label>
                    <input type="text" name="hospital_name" id="hospitalName" class="form-control admin-input" placeholder="e.g., City Care Medical Center" value="<?= htmlspecialchars($form_data['hospital_name']) ?>" data-required-for="hospital">
                </div>

                <div class="col-md-6 role-field-group" data-roles="hospital">
                    <label for="licenseNumber" class="admin-label">Medical License Number *</label>
                    <input type="text" name="license_number" id="licenseNumber" class="form-control admin-input" placeholder="e.g., LIC-2026-001" value="<?= htmlspecialchars($form_data['license_number']) ?>" data-required-for="hospital">
                </div>

                <!-- Parent Fields -->
                <div class="col-md-6 role-field-group" data-roles="parent">
                    <label for="parentFullName" class="admin-label">Full Name *</label>
                    <input type="text" name="full_name" id="parentFullName" class="form-control admin-input" placeholder="e.g., Ayesha Khan" value="<?= htmlspecialchars($form_data['full_name']) ?>" data-required-for="parent">
                </div>

                <!-- Common Email Field -->
                <div class="col-md-6">
                    <label for="accountEmail" class="admin-label">Email Address *</label>
                    <input type="email" name="email" id="accountEmail" class="form-control admin-input" placeholder="name@example.com" value="<?= htmlspecialchars($form_data['email']) ?>" required>
                </div>

                <!-- Contact Number (Hospital & Parent) -->
                <div class="col-md-6 role-field-group" data-roles="hospital parent">
                    <label for="accountPhone" class="admin-label">Contact Number *</label>
                    <input type="text" name="phone" id="accountPhone" class="form-control admin-input" placeholder="e.g., +92 300 1234567" value="<?= htmlspecialchars($form_data['phone']) ?>" data-required-for="hospital parent">
                </div>

                <!-- Contact Person (Hospital optional) -->
                <div class="col-md-6 role-field-group" data-roles="hospital">
                    <label for="contactPerson" class="admin-label">Contact Person</label>
                    <input type="text" name="contact_person" id="contactPerson" class="form-control admin-input" placeholder="e.g., Dr. Kamran Ali" value="<?= htmlspecialchars($form_data['contact_person']) ?>">
                </div>

                <!-- City (Hospital required, Parent optional) -->
                <div class="col-md-6 role-field-group" data-roles="hospital parent">
                    <label for="accountCity" class="admin-label">City <span id="cityReqStar">*</span></label>
                    <input type="text" name="city" id="accountCity" class="form-control admin-input" placeholder="e.g., Karachi" value="<?= htmlspecialchars($form_data['city']) ?>" data-required-for="hospital">
                </div>

                <!-- Operating Hours (Hospital optional) -->
                <div class="col-md-6 role-field-group" data-roles="hospital">
                    <label for="operatingHours" class="admin-label">Operating Hours</label>
                    <input type="text" name="operating_hours" id="operatingHours" class="form-control admin-input" placeholder="09:00 AM - 05:00 PM" value="<?= htmlspecialchars($form_data['operating_hours']) ?>">
                </div>

                <!-- Address (Hospital required, Parent optional) -->
                <div class="col-12 role-field-group" data-roles="hospital parent">
                    <label for="accountAddress" class="admin-label">
                        <span id="addressLabelText">Address</span> <span id="addressReqStar">*</span>
                    </label>
                    <textarea name="address" id="accountAddress" class="form-control admin-input" rows="2" placeholder="Enter street address..." data-required-for="hospital"><?= htmlspecialchars($form_data['address']) ?></textarea>
                </div>

                <!-- Password & Confirm Password -->
                <div class="col-md-6">
                    <label for="accountPassword" class="admin-label">Password *</label>
                    <input type="password" name="password" id="accountPassword" class="form-control admin-input" placeholder="Minimum 6 characters" minlength="6" required>
                </div>

                <div class="col-md-6">
                    <label for="accountConfirmPassword" class="admin-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" id="accountConfirmPassword" class="form-control admin-input" placeholder="Re-enter password" minlength="6" required>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <button type="button" class="btn btn-outline-teal btn-sm" id="cancelCreateAccountBtn">Cancel</button>
                <button type="submit" class="btn btn-teal btn-sm">
                    <i class="bi bi-check2-circle me-1"></i> Create Account
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Accounts</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-person-badge"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_accounts) ?></h3>
            <div class="admin-stat-subtext">All registered portal users</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Admin Accounts</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-shield-lock"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($admin_accounts) ?></h3>
            <div class="admin-stat-subtext teal">Central authority access</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Hospital Accounts</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-hospital"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($hospital_accounts) ?></h3>
            <div class="admin-stat-subtext">Healthcare partner portals</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Parent / User Accounts</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($parent_accounts) ?></h3>
            <div class="admin-stat-subtext text-success">Guardian &amp; family portals</div>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="admin-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" name="search" class="form-control admin-input border-start-0" placeholder="Search by email, hospital name, or parent name..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select admin-input">
                <option value="">All Roles</option>
                <option value="admin" <?= $filter_role === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="hospital" <?= $filter_role === 'hospital' ? 'selected' : '' ?>>Hospital</option>
                <option value="parent" <?= $filter_role === 'parent' ? 'selected' : '' ?>>Parent / User</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-teal w-100">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
        </div>
        <div class="col-md-1">
            <a href="<?= BASE_URL ?>/admin/accounts.php" class="btn btn-outline-teal w-100" title="Reset Filters">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Accounts Directory Table -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">Portal Account Directory</h6>
            <small class="text-muted">All Admin, Hospital, and Parent / User accounts in the system.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $accounts ? $accounts->num_rows : 0 ?> Accounts</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th>Account / Name</th>
                    <th>Role</th>
                    <th>Email Address</th>
                    <th>Contact / Location</th>
                    <th>Status</th>
                    <th>Created On</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($accounts && $accounts->num_rows > 0): ?>
                    <?php while ($acc = $accounts->fetch_assoc()): ?>
                        <?php
                        $role = $acc['role'];
                        if ($role === 'hospital') {
                            $display_name = $acc['hospital_name'] ?: 'Hospital Facility';
                            $contact_info = $acc['hospital_phone'] ?: '—';
                            $location_info = $acc['hospital_city'] ?: '';
                        } elseif ($role === 'parent') {
                            $display_name = $acc['parent_name'] ?: 'Parent Account';
                            $contact_info = $acc['parent_phone'] ?: '—';
                            $location_info = $acc['parent_city'] ?: '';
                        } else {
                            $display_name = 'Central Administrator';
                            $contact_info = 'System Authority';
                            $location_info = '';
                        }
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($display_name) ?></div>
                                <small class="text-muted font-monospace">UID: #<?= (int)$acc['id'] ?></small>
                            </td>
                            <td>
                                <?php if ($role === 'admin'): ?>
                                    <span class="badge bg-dark text-white"><i class="bi bi-shield-lock me-1"></i>Admin</span>
                                <?php elseif ($role === 'hospital'): ?>
                                    <span class="badge badge-teal"><i class="bi bi-hospital me-1"></i>Hospital</span>
                                <?php else: ?>
                                    <span class="badge badge-dark-neutral"><i class="bi bi-people me-1"></i>Parent / User</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="text-dark"><?= htmlspecialchars($acc['email']) ?></span>
                            </td>
                            <td>
                                <div class="small text-dark"><?= htmlspecialchars($contact_info) ?></div>
                                <?php if ($location_info !== ''): ?>
                                    <small class="text-muted"><?= htmlspecialchars($location_info) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($acc['status'] === 'active'): ?>
                                    <span class="badge bg-success text-white">Active</span>
                                <?php elseif ($acc['status'] === 'pending_approval'): ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php else: ?>
                                    <span class="badge bg-danger text-white">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted"><?= date('d M Y, h:i A', strtotime($acc['created_at'])) ?></small>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-person-x fs-2 d-block mb-2 opacity-50"></i>
                            No accounts found matching your criteria.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function() {
    const card = document.getElementById('createAccountCard');
    const toggleBtn = document.getElementById('toggleCreateAccountBtn');
    const closeBtn = document.getElementById('closeCreateAccountBtn');
    const cancelBtn = document.getElementById('cancelCreateAccountBtn');
    const roleRadios = document.querySelectorAll('input[name="account_type"]');
    const fieldGroups = document.querySelectorAll('.role-field-group');
    const cityReqStar = document.getElementById('cityReqStar');
    const addressReqStar = document.getElementById('addressReqStar');
    const addressLabelText = document.getElementById('addressLabelText');

    function showCard() {
        card.classList.remove('d-none');
        toggleBtn.setAttribute('aria-expanded', 'true');
        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function hideCard() {
        card.classList.add('d-none');
        toggleBtn.setAttribute('aria-expanded', 'false');
    }

    toggleBtn.addEventListener('click', function() {
        if (card.classList.contains('d-none')) {
            showCard();
        } else {
            hideCard();
        }
    });

    closeBtn.addEventListener('click', hideCard);
    cancelBtn.addEventListener('click', hideCard);

    function syncRoleFields() {
        const checked = document.querySelector('input[name="account_type"]:checked');
        const role = checked ? checked.value : 'parent';

        fieldGroups.forEach(function(group) {
            const allowed = (group.dataset.roles || '').split(/\s+/);
            const active = allowed.includes(role);
            group.classList.toggle('d-none', !active);

            group.querySelectorAll('input, textarea, select').forEach(function(el) {
                el.disabled = !active;
                const reqRoles = (el.dataset.requiredFor || '').split(/\s+/).filter(Boolean);
                el.required = active && reqRoles.includes(role);
            });
        });

        if (cityReqStar) {
            cityReqStar.classList.toggle('d-none', role !== 'hospital');
        }
        if (addressReqStar) {
            addressReqStar.classList.toggle('d-none', role !== 'hospital');
        }
        if (addressLabelText) {
            addressLabelText.textContent = role === 'hospital' ? 'Hospital Address' : 'Address';
        }
    }

    roleRadios.forEach(function(radio) {
        radio.addEventListener('change', syncRoleFields);
    });

    syncRoleFields();
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
