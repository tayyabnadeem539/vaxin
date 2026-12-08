<?php
/**
 * VAXIN Admin Panel — Manage Children
 * National pediatric immunization directory
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

$filter_search = clean_input($_GET['search'] ?? '');
$filter_gender = clean_input($_GET['gender'] ?? '');

$query = "
    SELECT c.*, p.full_name AS parent_name, p.phone AS parent_phone, p.city AS parent_city,
           (SELECT COUNT(*) FROM vaccination_records vr WHERE vr.child_id = c.id) AS doses_count,
           (SELECT COUNT(*) FROM appointments a WHERE a.child_id = c.id) AS appointments_count
    FROM children c
    JOIN parents p ON c.parent_id = p.id
    WHERE 1=1
";
$types = "";
$params = [];

if (!empty($filter_search)) {
    $query .= " AND (c.full_name LIKE ? OR p.full_name LIKE ? OR p.phone LIKE ?)";
    $types .= "sss";
    $st = "%" . $filter_search . "%";
    $params[] = $st;
    $params[] = $st;
    $params[] = $st;
}

if (!empty($filter_gender)) {
    $query .= " AND c.gender = ?";
    $types .= "s";
    $params[] = $filter_gender;
}

$query .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$children = $stmt->get_result();

// Summary Metrics
$total_c = (int)($conn->query("SELECT COUNT(*) AS c FROM children")->fetch_assoc()['c'] ?? 0);
$male_c = (int)($conn->query("SELECT COUNT(*) AS c FROM children WHERE gender = 'male'")->fetch_assoc()['c'] ?? 0);
$female_c = (int)($conn->query("SELECT COUNT(*) AS c FROM children WHERE gender = 'female'")->fetch_assoc()['c'] ?? 0);
$doses_total = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);

$page_title = 'Manage Children — VAXIN Central Admin';
$page_heading = 'Manage Children';
require_once __DIR__ . '/header.php';
?>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Children</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-person-heart"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_c) ?></h3>
            <div class="admin-stat-subtext">Active pediatric profiles</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Male Patients</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-gender-male"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($male_c) ?></h3>
            <div class="admin-stat-subtext teal">Registered boys</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Female Patients</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-gender-female"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($female_c) ?></h3>
            <div class="admin-stat-subtext teal">Registered girls</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Doses Administered</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-check2-circle"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($doses_total) ?></h3>
            <div class="admin-stat-subtext text-success">Total vaccines given</div>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="admin-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-7">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" name="search" class="form-control admin-input border-start-0" placeholder="Search child name, parent name or contact phone..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>
        </div>
        <div class="col-md-2">
            <select name="gender" class="form-select admin-select">
                <option value="">All Genders</option>
                <option value="male" <?= $filter_gender === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= $filter_gender === 'female' ? 'selected' : '' ?>>Female</option>
                <option value="other" <?= $filter_gender === 'other' ? 'selected' : '' ?>>Other</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-teal w-100">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
        </div>
        <div class="col-md-1">
            <a href="<?= BASE_URL ?>/admin/children.php" class="btn btn-outline-teal w-100" title="Reset Filters">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Children Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">Pediatric Directory</h6>
            <small class="text-muted">Clinical records, age milestones and guardian linkage.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $children ? $children->num_rows : 0 ?> Patients Listed</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th>Patient Name & ID</th>
                    <th>Date of Birth & Age</th>
                    <th>Gender</th>
                    <th>Blood Group</th>
                    <th>Known Allergies</th>
                    <th>Parent / Guardian</th>
                    <th class="text-end">Immunizations</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($children && $children->num_rows > 0): ?>
                    <?php while ($c = $children->fetch_assoc()): ?>
                        <?php
                        $dob_time = strtotime($c['dob']);
                        $age_days = (time() - $dob_time) / (60 * 60 * 24);
                        if ($age_days < 30) {
                            $age_str = round($age_days) . " days";
                        } elseif ($age_days < 365) {
                            $age_str = round($age_days / 30) . " months";
                        } else {
                            $age_str = round($age_days / 365, 1) . " years";
                        }
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($c['full_name']) ?></div>
                                <small class="text-muted font-monospace">PID: #<?= $c['id'] ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= date('d M Y', $dob_time) ?></div>
                                <small class="text-muted"><i class="bi bi-hourglass-split me-1"></i>Age: <?= $age_str ?></small>
                            </td>
                            <td>
                                <?php if ($c['gender'] === 'male'): ?>
                                    <span class="badge badge-dark-neutral"><i class="bi bi-gender-male text-teal me-1"></i> Male</span>
                                <?php elseif ($c['gender'] === 'female'): ?>
                                    <span class="badge badge-dark-neutral"><i class="bi bi-gender-female text-teal me-1"></i> Female</span>
                                <?php else: ?>
                                    <span class="badge badge-dark-neutral"><?= ucfirst($c['gender']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($c['blood_group'])): ?>
                                    <span class="badge badge-teal"><?= htmlspecialchars($c['blood_group']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($c['allergies'])): ?>
                                    <span class="badge badge-warning-soft" title="<?= htmlspecialchars($c['allergies']) ?>">
                                        <i class="bi bi-exclamation-triangle me-1"></i> <?= htmlspecialchars(substr($c['allergies'], 0, 25)) . (strlen($c['allergies']) > 25 ? '...' : '') ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">None logged</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($c['parent_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($c['parent_phone']) ?></small>
                            </td>
                            <td class="text-end">
                                <span class="badge badge-success-soft fs-6 px-3">
                                    <i class="bi bi-check2-circle me-1"></i> <?= $c['doses_count'] ?> Doses
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-person-heart fs-1 d-block mb-2 text-muted"></i>
                            No children profiles found matching your query.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
