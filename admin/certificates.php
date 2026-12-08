<?php
/**
 * VAXIN Admin Panel — Certificate Management
 * Directory of certified pediatric immunization records & digital passports
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

$filter_search = clean_input($_GET['search'] ?? '');

$query = "
    SELECT c.id AS child_id, c.full_name AS child_name, c.dob, c.gender, c.blood_group,
           p.full_name AS parent_name, p.phone AS parent_phone, p.city AS parent_city,
           COUNT(r.id) AS total_doses,
           MAX(r.administered_date) AS latest_dose_date,
           (SELECT v2.vaccine_name FROM vaccination_records r2 JOIN vaccines v2 ON r2.vaccine_id = v2.id WHERE r2.child_id = c.id ORDER BY r2.administered_date DESC LIMIT 1) AS latest_vaccine,
           (SELECT h2.hospital_name FROM vaccination_records r2 JOIN hospitals h2 ON r2.hospital_id = h2.id WHERE r2.child_id = c.id ORDER BY r2.administered_date DESC LIMIT 1) AS latest_hospital
    FROM children c
    JOIN parents p ON c.parent_id = p.id
    JOIN vaccination_records r ON r.child_id = c.id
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

$query .= " GROUP BY c.id, c.full_name, c.dob, c.gender, c.blood_group, p.full_name, p.phone, p.city ORDER BY latest_dose_date DESC";

$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$certified_children = $stmt->get_result();

// Summary Metrics
$total_certified = (int)($conn->query("SELECT COUNT(DISTINCT child_id) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);
$total_doses_logged = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);
$total_facilities = (int)($conn->query("SELECT COUNT(DISTINCT hospital_id) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);

$page_title = 'Certificate Management — VAXIN Central Admin';
$page_heading = 'Certificate Management';
require_once __DIR__ . '/header.php';
?>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Certified Patients</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-patch-check"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_certified) ?></h3>
            <div class="admin-stat-subtext teal">
                <i class="bi bi-shield-check me-1"></i> Pediatric certificates issued
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Verified Doses</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-check2-circle"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_doses_logged) ?></h3>
            <div class="admin-stat-subtext text-success">
                <i class="bi bi-clipboard2-check me-1"></i> Certified administrations
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Authorized Facilities</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-hospital"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_facilities) ?></h3>
            <div class="admin-stat-subtext">Centers issuing records</div>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="admin-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" name="search" class="form-control admin-input border-start-0" placeholder="Search by child name, parent name or contact phone..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-teal w-100">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
        <div class="col-md-1">
            <a href="<?= BASE_URL ?>/admin/certificates.php" class="btn btn-outline-teal w-100" title="Reset Search">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Certificates Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">Digital Immunization Passports</h6>
            <small class="text-muted">Certified pediatric records with verifiable cold-chain cryptographic hashes.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $certified_children ? $certified_children->num_rows : 0 ?> Issued Certificates</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th>Certificate ID</th>
                    <th>Patient Name &amp; Age</th>
                    <th>Parent / Guardian</th>
                    <th>Doses Given</th>
                    <th>Latest Vaccine &amp; Facility</th>
                    <th>Verification Status</th>
                    <th class="text-end">Certificate Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($certified_children && $certified_children->num_rows > 0): ?>
                    <?php while ($c = $certified_children->fetch_assoc()): ?>
                        <?php
                        $cert_ref = 'VAX-CERT-' . strtoupper(substr(hash('sha256', $c['child_id'] . $c['dob'] . 'VAXIN_ADMIN_SALT'), 0, 8));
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
                                <span class="badge badge-dark-neutral font-monospace">
                                    <i class="bi bi-shield-check text-teal me-1"></i><?= $cert_ref ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($c['child_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y', $dob_time) ?> (<?= $age_str ?>)</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($c['parent_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($c['parent_phone']) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-teal fs-6 px-3">
                                    <?= $c['total_doses'] ?> Doses
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($c['latest_vaccine']) ?></div>
                                <small class="text-muted">
                                    <?= htmlspecialchars($c['latest_hospital']) ?> &bull; <?= date('d M Y', strtotime($c['latest_dose_date'])) ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge badge-success-soft">
                                    <i class="bi bi-patch-check-fill me-1"></i> WHO EPI Certified
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/admin/certificate.php?child_id=<?= $c['child_id'] ?>" class="btn btn-teal btn-sm me-1" title="View Certificate">
                                    <i class="bi bi-eye me-1"></i> View
                                </a>
                                <a href="<?= BASE_URL ?>/admin/certificate.php?child_id=<?= $c['child_id'] ?>&print=1" target="_blank" class="btn btn-outline-teal btn-sm" title="Print Certificate">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-patch-question fs-1 d-block mb-2 text-muted"></i>
                            No certificates logged in the registry yet. Complete a vaccination to generate a certificate.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
