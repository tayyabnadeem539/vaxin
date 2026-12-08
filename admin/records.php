<?php
/**
 * VAXIN Admin Panel — Vaccination Records
 * Centralized national registry of certified dose administrations
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

$filter_search = clean_input($_GET['search'] ?? '');
$filter_hospital = (int)($_GET['hospital_id'] ?? 0);
$filter_vaccine = (int)($_GET['vaccine_id'] ?? 0);

$query = "
    SELECT r.*, c.full_name AS child_name, c.dob,
           p.full_name AS parent_name, p.phone AS parent_phone,
           h.hospital_name, h.city AS hospital_city,
           v.vaccine_name, v.target_disease
    FROM vaccination_records r
    JOIN children c ON r.child_id = c.id
    JOIN parents p ON c.parent_id = p.id
    JOIN hospitals h ON r.hospital_id = h.id
    JOIN vaccines v ON r.vaccine_id = v.id
    WHERE 1=1
";
$types = "";
$params = [];

if ($filter_hospital > 0) {
    $query .= " AND r.hospital_id = ?";
    $types .= "i";
    $params[] = $filter_hospital;
}

if ($filter_vaccine > 0) {
    $query .= " AND r.vaccine_id = ?";
    $types .= "i";
    $params[] = $filter_vaccine;
}

if (!empty($filter_search)) {
    $query .= " AND (c.full_name LIKE ? OR r.batch_number LIKE ? OR r.administered_by LIKE ? OR p.full_name LIKE ?)";
    $types .= "ssss";
    $st = "%" . $filter_search . "%";
    $params[] = $st;
    $params[] = $st;
    $params[] = $st;
    $params[] = $st;
}

$query .= " ORDER BY r.administered_date DESC, r.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$records = $stmt->get_result();

// Summary Metrics
$total_rec = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);
$unique_children = (int)($conn->query("SELECT COUNT(DISTINCT child_id) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);
$active_facilities = (int)($conn->query("SELECT COUNT(DISTINCT hospital_id) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);

$hospitals_list = $conn->query("SELECT id, hospital_name FROM hospitals ORDER BY hospital_name ASC");
$vaccines_list = $conn->query("SELECT id, vaccine_name FROM vaccines ORDER BY vaccine_name ASC");

$page_title = 'Vaccination Records — VAXIN Central Admin';
$page_heading = 'Vaccination Records';
require_once __DIR__ . '/header.php';
?>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Certified Doses</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-clipboard2-pulse"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_rec) ?></h3>
            <div class="admin-stat-subtext teal">
                <i class="bi bi-patch-check-fill me-1"></i> Recorded immunization events
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Vaccinated Children</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-person-check"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($unique_children) ?></h3>
            <div class="admin-stat-subtext">Unique pediatric recipients</div>
        </div>
    </div>

    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Administering Hubs</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-hospital"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($active_facilities) ?></h3>
            <div class="admin-stat-subtext text-success">Centers with logged inoculations</div>
        </div>
    </div>
</div>

<!-- Filters Bar -->
<div class="admin-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" name="search" class="form-control admin-input border-start-0" placeholder="Search child name, batch number or physician..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="hospital_id" class="form-select admin-select">
                <option value="0">All Healthcare Centers</option>
                <?php if ($hospitals_list && $hospitals_list->num_rows > 0): ?>
                    <?php while ($h = $hospitals_list->fetch_assoc()): ?>
                        <option value="<?= $h['id'] ?>" <?= $filter_hospital === (int)$h['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($h['hospital_name']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="vaccine_id" class="form-select admin-select">
                <option value="0">All Vaccines</option>
                <?php if ($vaccines_list && $vaccines_list->num_rows > 0): ?>
                    <?php while ($vl = $vaccines_list->fetch_assoc()): ?>
                        <option value="<?= $vl['id'] ?>" <?= $filter_vaccine === (int)$vl['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($vl['vaccine_name']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-teal w-100">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
        </div>
        <div class="col-md-1">
            <a href="<?= BASE_URL ?>/admin/records.php" class="btn btn-outline-teal w-100" title="Reset Filters">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Records Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">Central Immunization Registry</h6>
            <small class="text-muted">Clinical records with verified cold-chain and batch integrity.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $records ? $records->num_rows : 0 ?> Certified Doses</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th>Date Given</th>
                    <th>Child Patient</th>
                    <th>Vaccine & Dose</th>
                    <th>Healthcare Center</th>
                    <th>Batch Number</th>
                    <th>Administered By</th>
                    <th class="text-end">Certificate</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($records && $records->num_rows > 0): ?>
                    <?php while ($r = $records->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= date('d M Y', strtotime($r['administered_date'])) ?></div>
                                <small class="text-muted font-monospace">RID: #<?= $r['id'] ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($r['child_name']) ?></div>
                                <small class="text-muted">Parent: <?= htmlspecialchars($r['parent_name']) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-teal"><?= htmlspecialchars($r['vaccine_name']) ?></span>
                                <span class="badge badge-dark-neutral ms-1">Dose <?= $r['dose_number'] ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($r['hospital_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($r['hospital_city']) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-dark-neutral font-monospace">
                                    <?= htmlspecialchars($r['batch_number']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= htmlspecialchars($r['administered_by'] ?? 'Certified Staff') ?></div>
                                <?php if (!empty($r['notes'])): ?>
                                    <small class="text-muted d-block" style="max-width: 180px;"><?= htmlspecialchars($r['notes']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/admin/certificate.php?child_id=<?= $r['child_id'] ?>" target="_blank" class="btn btn-outline-teal btn-sm" title="View Patient Certificate">
                                    <i class="bi bi-file-earmark-check me-1"></i> Certificate
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-clipboard2-x fs-1 d-block mb-2 text-muted"></i>
                            No immunization records found matching the specified filters.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
