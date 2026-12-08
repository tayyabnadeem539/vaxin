<?php
/**
 * VAXIN — Hospital & Clinic Partner Onboarding
 * Interactive Doctor Character with Cursor Tracking & Floating Scientific Microorganism Theme
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    redirect('/' . $_SESSION['role'] . '/index.php');
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $hospital_name = clean_input($_POST['hospital_name'] ?? '');
    $license_number = clean_input($_POST['license_number'] ?? '');
    $contact_person = clean_input($_POST['contact_person'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $city = clean_input($_POST['city'] ?? '');
    $address = clean_input($_POST['address'] ?? '');
    $operating_hours = clean_input($_POST['operating_hours'] ?? '09:00 AM - 05:00 PM');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($hospital_name) || empty($license_number) || empty($email) || empty($phone) || empty($city) || empty($address) || empty($password)) {
        $error = 'Please fill out all mandatory facility fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address provided.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'An account with this email address already exists.';
        } else {
            $stmt->close();
            $l_stmt = $conn->prepare("SELECT id FROM hospitals WHERE license_number = ? LIMIT 1");
            $l_stmt->bind_param("s", $license_number);
            $l_stmt->execute();
            if ($l_stmt->get_result()->num_rows > 0) {
                $error = 'This medical license number has already been registered.';
            } else {
                $l_stmt->close();
                $conn->begin_transaction();
                try {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $role = 'hospital';
                    $status = 'pending_approval';

                    $u_stmt = $conn->prepare("INSERT INTO users (email, password_hash, role, status) VALUES (?, ?, ?, ?)");
                    $u_stmt->bind_param("ssss", $email, $hash, $role, $status);
                    $u_stmt->execute();
                    $user_id = $conn->insert_id;
                    $u_stmt->close();

                    $h_stmt = $conn->prepare("INSERT INTO hospitals (user_id, hospital_name, license_number, contact_person, phone, address, city, operating_hours) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $h_stmt->bind_param("isssssss", $user_id, $hospital_name, $license_number, $contact_person, $phone, $address, $city, $operating_hours);
                    $h_stmt->execute();
                    $h_stmt->close();

                    $conn->commit();
                    set_flash('info', 'Healthcare facility registration submitted. Central Administrator will verify the medical license before accreditation.');
                    redirect('/auth/login.php?role=hospital');
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    }
}

$page_title = 'Hospital Partner Onboarding — VAXIN';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Unified Auth Design System -->
    <link href="<?= BASE_URL ?>/assets/css/auth.css" rel="stylesheet">
</head>
<body class="vax-auth-body">

    <!-- Scientific Floating Virus & Microorganism Background -->
    <?php include __DIR__ . '/../includes/auth_background.php'; ?>

    <!-- Main Centered Authentication Container -->
    <main class="vax-auth-center-wrap vax-auth-wide">

        <!-- Interactive 3D Cartoon Doctor Component -->
        <?php include __DIR__ . '/../includes/doctor_character.php'; ?>

        <!-- Centered Modern Card -->
        <div class="vax-auth-card">
            
            <!-- Card Header -->
            <div class="vax-auth-header">
                <a href="<?= BASE_URL ?>/" class="vax-card-brand">
                    <span class="vax-brand-icon-box">
                        <i class="bi bi-shield-plus"></i>
                    </span>
                    <span class="vax-brand-text">VAXIN<span>.</span></span>
                </a>
                
                <div class="d-block mb-2">
                    <span class="vax-role-indicator-badge">
                        <i class="bi bi-hospital-fill"></i> Clinical Partner Network
                    </span>
                </div>
                
                <h1 class="vax-auth-title">Hospital & Clinic Onboarding</h1>
                <p class="vax-auth-subtitle">Join the accredited vaccination network to administer certified doses.</p>
            </div>

            <!-- Error Feedback Alert -->
            <?php if (!empty($error)): ?>
                <div class="vax-alert vax-alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <!-- Facility Registration Form -->
            <form action="<?= BASE_URL ?>/auth/register_hospital.php" method="POST" autocomplete="on">
                <?= csrf_field() ?>

                <!-- Row 1: Hospital Name & Medical License Number -->
                <div class="vax-form-row">
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospName" class="vax-form-label">
                                <span>Hospital / Facility Name <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-hospital"></i></span>
                                <input type="text" 
                                       name="hospital_name" 
                                       id="hospName" 
                                       class="vax-input" 
                                       placeholder="e.g. St. Jude Memorial Hospital" 
                                       value="<?= htmlspecialchars($_POST['hospital_name'] ?? '') ?>" 
                                       required 
                                       autofocus>
                            </div>
                        </div>
                    </div>
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospLicense" class="vax-form-label">
                                <span>Medical License Number <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-award"></i></span>
                                <input type="text" 
                                       name="license_number" 
                                       id="hospLicense" 
                                       class="vax-input" 
                                       placeholder="e.g. MED-NY-84920" 
                                       value="<?= htmlspecialchars($_POST['license_number'] ?? '') ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Contact Person & Phone -->
                <div class="vax-form-row">
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospContact" class="vax-form-label">
                                <span>Contact Person / Head Nurse <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-person-badge"></i></span>
                                <input type="text" 
                                       name="contact_person" 
                                       id="hospContact" 
                                       class="vax-input" 
                                       placeholder="e.g. Dr. Robert Vance, MD" 
                                       value="<?= htmlspecialchars($_POST['contact_person'] ?? '') ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospPhone" class="vax-form-label">
                                <span>Facility Contact Phone <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-telephone"></i></span>
                                <input type="tel" 
                                       name="phone" 
                                       id="hospPhone" 
                                       class="vax-input" 
                                       placeholder="+1 (555) 019-2831" 
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Official Email & City -->
                <div class="vax-form-row">
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospEmail" class="vax-form-label">
                                <span>Official Facility Email <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-envelope"></i></span>
                                <input type="email" 
                                       name="email" 
                                       id="hospEmail" 
                                       class="vax-input" 
                                       placeholder="immunization@hospital.org" 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospCity" class="vax-form-label">
                                <span>City / Health District <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" 
                                       name="city" 
                                       id="hospCity" 
                                       class="vax-input" 
                                       placeholder="e.g. Chicago" 
                                       value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 4: Full Physical Address & Operating Hours -->
                <div class="vax-form-row">
                    <div class="vax-form-col" style="flex: 1.5;">
                        <div class="vax-form-group">
                            <label for="hospAddress" class="vax-form-label">
                                <span>Physical Clinic Address <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-pin-map"></i></span>
                                <input type="text" 
                                       name="address" 
                                       id="hospAddress" 
                                       class="vax-input" 
                                       placeholder="100 Medical Center Parkway, Suite 400" 
                                       value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospHours" class="vax-form-label">
                                <span>Operating Hours</span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-clock"></i></span>
                                <input type="text" 
                                       name="operating_hours" 
                                       id="hospHours" 
                                       class="vax-input" 
                                       placeholder="08:00 AM - 06:00 PM" 
                                       value="<?= htmlspecialchars($_POST['operating_hours'] ?? '09:00 AM - 05:00 PM') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 5: Password & Confirm Password -->
                <div class="vax-form-row">
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospPassword" class="vax-form-label">
                                <span>Facility Password <span class="req">*</span> (min 6 chars)</span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-lock"></i></span>
                                <input type="password" 
                                       name="password" 
                                       id="hospPassword" 
                                       class="vax-input" 
                                       placeholder="••••••••••••" 
                                       required>
                                <button type="button" 
                                        class="vax-password-toggle" 
                                        data-target="hospPassword"
                                        title="Show / Hide Password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="hospConfirmPassword" class="vax-form-label">
                                <span>Confirm Password <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-shield-check"></i></span>
                                <input type="password" 
                                       name="confirm_password" 
                                       id="hospConfirmPassword" 
                                       class="vax-input" 
                                       placeholder="••••••••••••" 
                                       required>
                                <button type="button" 
                                        class="vax-password-toggle" 
                                        data-target="hospConfirmPassword"
                                        title="Show / Hide Password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="vax-btn-submit mt-2">
                    <span>Submit Facility Accreditation Application</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <!-- Card Footer -->
            <div class="vax-card-footer">
                <p class="vax-footer-text">
                    Already an accredited facility? 
                    <a href="<?= BASE_URL ?>/auth/login.php?role=hospital" class="vax-footer-link">Sign In to Partner Portal</a>
                </p>
                <div class="vax-footer-security">
                    <i class="bi bi-shield-check"></i>
                    <span>Medical Licensing Accreditation Required Before Dose Allotment</span>
                </div>
            </div>

        </div>
    </main>

    <!-- Bootstrap 5.3.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Doctor Motion & Cursor Tracking Engine -->
    <script src="<?= BASE_URL ?>/assets/js/doctor-tracker.js"></script>
</body>
</html>
