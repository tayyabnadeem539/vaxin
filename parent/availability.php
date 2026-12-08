<?php
/**
 * VAXIN — Parent Portal: Live Vaccine Availability & Cold-Chain Inventory
 * Connected in real time to Admin & Hospital database records.
 * Full multi-filter support with genuine stock deduction & booking integration.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;

// Filters from GET Request
$filter_search      = clean_input($_GET['q'] ?? '');
$filter_vaccine_id  = (int)($_GET['vaccine_id'] ?? 0);
$filter_hospital_id = (int)($_GET['hospital_id'] ?? 0);
$filter_disease     = clean_input($_GET['disease'] ?? '');
$filter_age_group   = clean_input($_GET['age_group'] ?? 'all');
$filter_status      = clean_input($_GET['status'] ?? 'all');
$filter_city        = clean_input($_GET['city'] ?? '');

// Filter Dropdown Options from Real Database Records
$all_vaccines = $conn->query("SELECT id, vaccine_name, target_disease FROM vaccines ORDER BY recommended_age_days ASC, dose_number ASC")->fetch_all(MYSQLI_ASSOC);

$all_hospitals = $conn->query("
    SELECT h.id, h.hospital_name, h.city 
    FROM hospitals h 
    JOIN users u ON h.user_id = u.id 
    WHERE u.status = 'active' 
    ORDER BY h.hospital_name ASC
")->fetch_all(MYSQLI_ASSOC);

$all_diseases_res = $conn->query("SELECT DISTINCT target_disease FROM vaccines WHERE target_disease IS NOT NULL ORDER BY target_disease ASC");
$all_diseases = [];
while ($dr = $all_diseases_res->fetch_assoc()) {
    $all_diseases[] = $dr['target_disease'];
}

$all_cities_res = $conn->query("SELECT DISTINCT city FROM hospitals WHERE city IS NOT NULL AND city != '' ORDER BY city ASC");
$all_cities = [];
while ($cr = $all_cities_res->fetch_assoc()) {
    $all_cities[] = $cr['city'];
}

// Build Dynamic SQL Query with Prepared Statements
// Every hospital/vaccine pair is connected to actual database inventory
$where_clauses = ["u.status = 'active'"];
$params = [];
$types = "";

if ($filter_vaccine_id > 0) {
    $where_clauses[] = "v.id = ?";
    $params[] = $filter_vaccine_id;
    $types .= "i";
}

if ($filter_hospital_id > 0) {
    $where_clauses[] = "h.id = ?";
    $params[] = $filter_hospital_id;
    $types .= "i";
}

if (!empty($filter_disease)) {
    $where_clauses[] = "v.target_disease = ?";
    $params[] = $filter_disease;
    $types .= "s";
}

if (!empty($filter_city)) {
    $where_clauses[] = "h.city = ?";
    $params[] = $filter_city;
    $types .= "s";
}

if ($filter_age_group === 'birth') {
    $where_clauses[] = "v.recommended_age_days = 0";
} elseif ($filter_age_group === 'infancy') {
    $where_clauses[] = "v.recommended_age_days > 0 AND v.recommended_age_days <= 98";
} elseif ($filter_age_group === 'toddler') {
    $where_clauses[] = "v.recommended_age_days > 98";
}

if ($filter_status === 'available') {
    $where_clauses[] = "COALESCE(s.available_doses, 0) > 0";
} elseif ($filter_status === 'out_of_stock') {
    $where_clauses[] = "COALESCE(s.available_doses, 0) <= 0";
}

if (!empty($filter_search)) {
    $where_clauses[] = "(v.vaccine_name LIKE ? OR v.target_disease LIKE ? OR v.description LIKE ? OR h.hospital_name LIKE ? OR h.city LIKE ?)";
    $sp = "%" . $filter_search . "%";
    $params[] = $sp;
    $params[] = $sp;
    $params[] = $sp;
    $params[] = $sp;
    $params[] = $sp;
    $types .= "sssss";
}

$where_sql = implode(" AND ", $where_clauses);

$query_sql = "
    SELECT 
        v.id AS vaccine_id,
        v.vaccine_name,
        v.target_disease,
        v.recommended_age_days,
        v.dose_number,
        v.total_doses,
        v.description AS vaccine_description,
        h.id AS hospital_id,
        h.hospital_name,
        h.city AS hospital_city,
        h.address AS hospital_address,
        h.phone AS hospital_phone,
        h.operating_hours,
        COALESCE(s.available_doses, 0) AS available_doses,
        s.batch_number,
        s.expiry_date,
        s.updated_at AS stock_updated_at
    FROM vaccines v
    CROSS JOIN hospitals h
    JOIN users u ON h.user_id = u.id
    LEFT JOIN hospital_vaccine_stock s ON v.id = s.vaccine_id AND h.id = s.hospital_id
    WHERE {$where_sql}
    ORDER BY 
        CASE WHEN COALESCE(s.available_doses, 0) > 0 THEN 0 ELSE 1 END,
        COALESCE(s.available_doses, 0) DESC,
        v.recommended_age_days ASC,
        h.hospital_name ASC
";

$stmt = $conn->prepare($query_sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$results = $stmt->get_result();
$total_matching = $results->num_rows;

// High Level Cold-Chain Statistics from Database
$total_vax_catalog = (int)($conn->query("SELECT COUNT(*) FROM vaccines")->fetch_row()[0] ?? 0);
$total_accredited_hospitals = count($all_hospitals);
$total_live_doses = (int)($conn->query("SELECT COALESCE(SUM(available_doses), 0) FROM hospital_vaccine_stock")->fetch_row()[0] ?? 0);
$total_available_allocations = (int)($conn->query("SELECT COUNT(*) FROM hospital_vaccine_stock WHERE available_doses > 0")->fetch_row()[0] ?? 0);

$has_active_filters = (
    !empty($filter_search) ||
    $filter_vaccine_id > 0 ||
    $filter_hospital_id > 0 ||
    !empty($filter_disease) ||
    $filter_age_group !== 'all' ||
    $filter_status !== 'all' ||
    !empty($filter_city)
);

$page_title = 'Live Vaccine Stock & Availability — VAXIN';
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge badge-teal px-2 py-1"><i class="bi bi-broadcast me-1"></i> Live Cold-Chain Sync</span>
            <span class="badge badge-outline-teal px-2 py-1"><i class="bi bi-shield-check me-1"></i> Admin &amp; Hospital Connected</span>
        </div>
        <h3 class="fw-bold mb-1 mt-2">Vaccine Stock &amp; Availability Checker</h3>
        <p class="text-muted small mb-0">Real-time inventory from registered medical centers. Doses update dynamically as batches are allocated or administered.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/parent/book.php" class="btn btn-teal btn-sm">
            <i class="bi bi-calendar2-plus me-1"></i> Book Appointment
        </a>
    </div>
</div>

<!-- High Level Live Metrics -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="vx-stat">
            <div class="vx-stat-header">
                <span class="vx-stat-label">Master Antigens</span>
                <div class="vx-ico"><i class="bi bi-capsule"></i></div>
            </div>
            <h3><?= number_format($total_vax_catalog) ?></h3>
            <span class="vx-stat-sub text-teal">National EPI catalog vaccines</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="vx-stat">
            <div class="vx-stat-header">
                <span class="vx-stat-label">Verified Facilities</span>
                <div class="vx-ico"><i class="bi bi-hospital"></i></div>
            </div>
            <h3><?= number_format($total_accredited_hospitals) ?></h3>
            <span class="vx-stat-sub text-muted">Accredited vaccination centers</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="vx-stat">
            <div class="vx-stat-header">
                <span class="vx-stat-label">Available Doses</span>
                <div class="vx-ico"><i class="bi bi-shield-check"></i></div>
            </div>
            <h3 class="text-success"><?= number_format($total_live_doses) ?></h3>
            <span class="vx-stat-sub text-success">Total certified on-hand stock</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="vx-stat">
            <div class="vx-stat-header">
                <span class="vx-stat-label">Active Allocations</span>
                <div class="vx-ico"><i class="bi bi-box-seam"></i></div>
            </div>
            <h3><?= number_format($total_available_allocations) ?></h3>
            <span class="vx-stat-sub text-teal">Hospital &times; Vaccine batches in stock</span>
        </div>
    </div>
</div>

<!-- Advanced Multi-Filter Form -->
<div class="vx-card p-3 p-md-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="fw-bold text-dark"><i class="bi bi-funnel-fill text-teal me-2"></i>Filter &amp; Search Real-Time Inventory</div>
        <?php if ($has_active_filters): ?>
            <a href="availability.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Clear All Filters
            </a>
        <?php endif; ?>
    </div>

    <form method="GET" action="" class="row g-3 align-items-end">
        <!-- 1. Search Query -->
        <div class="col-md-6 col-lg-4">
            <label class="vx-label">Search Vaccine or Facility</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="vx-input border-start-0 ps-0" placeholder="e.g. BCG, Polio, City Clinic..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>
        </div>

        <!-- 2. Target Vaccine -->
        <div class="col-md-6 col-lg-4">
            <label class="vx-label">Target Vaccine</label>
            <select name="vaccine_id" class="vx-select">
                <option value="0">All Vaccines (<?= count($all_vaccines) ?>)</option>
                <?php foreach ($all_vaccines as $v): ?>
                    <option value="<?= $v['id'] ?>" <?= $filter_vaccine_id === (int)$v['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($v['vaccine_name']) ?> (<?= htmlspecialchars($v['target_disease']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- 3. Hospital / Center -->
        <div class="col-md-6 col-lg-4">
            <label class="vx-label">Healthcare Facility</label>
            <select name="hospital_id" class="vx-select">
                <option value="0">All Facilities (<?= count($all_hospitals) ?>)</option>
                <?php foreach ($all_hospitals as $h): ?>
                    <option value="<?= $h['id'] ?>" <?= $filter_hospital_id === (int)$h['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($h['hospital_name']) ?> &middot; <?= htmlspecialchars($h['city']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- 4. Disease / Category -->
        <div class="col-md-6 col-lg-3">
            <label class="vx-label">Disease Protection</label>
            <select name="disease" class="vx-select">
                <option value="">All Diseases</option>
                <?php foreach ($all_diseases as $dis): ?>
                    <option value="<?= htmlspecialchars($dis) ?>" <?= $filter_disease === $dis ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dis) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- 5. Age Group Milestone -->
        <div class="col-md-6 col-lg-3">
            <label class="vx-label">Eligible Age Milestone</label>
            <select name="age_group" class="vx-select">
                <option value="all" <?= $filter_age_group === 'all' ? 'selected' : '' ?>>All Age Milestones</option>
                <option value="birth" <?= $filter_age_group === 'birth' ? 'selected' : '' ?>>At Birth (0-24 Hours)</option>
                <option value="infancy" <?= $filter_age_group === 'infancy' ? 'selected' : '' ?>>Infancy (6 - 14 Weeks)</option>
                <option value="toddler" <?= $filter_age_group === 'toddler' ? 'selected' : '' ?>>Toddler (9+ Months)</option>
            </select>
        </div>

        <!-- 6. Availability Status -->
        <div class="col-md-6 col-lg-3">
            <label class="vx-label">Availability Status</label>
            <select name="status" class="vx-select">
                <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Inventory Levels</option>
                <option value="available" <?= $filter_status === 'available' ? 'selected' : '' ?>>In Stock (Available &gt; 0)</option>
                <option value="out_of_stock" <?= $filter_status === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock (0 Doses)</option>
            </select>
        </div>

        <!-- 7. City / Region & Submit -->
        <div class="col-md-6 col-lg-3 d-flex gap-2">
            <div class="flex-grow-1">
                <label class="vx-label">City</label>
                <select name="city" class="vx-select">
                    <option value="">All Cities</option>
                    <?php foreach ($all_cities as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $filter_city === $c ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="min-width: 90px;">
                <label class="vx-label">&nbsp;</label>
                <button type="submit" class="btn btn-teal w-100">
                    <i class="bi bi-funnel"></i> Apply
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Results Status Bar -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="small text-muted">
        Showing <strong><?= number_format($total_matching) ?></strong> verified vaccine &amp; hospital records
        <?php if ($has_active_filters): ?>
            matching your combined filters
        <?php endif; ?>.
    </div>
    <?php if ($has_active_filters): ?>
        <a href="availability.php" class="small text-teal text-decoration-none fw-semibold">
            <i class="bi bi-x-circle me-1"></i> Reset Filters
        </a>
    <?php endif; ?>
</div>

<!-- Inventory Cards Grid -->
<div class="row g-3">
    <?php if ($results && $total_matching > 0): ?>
        <?php while ($item = $results->fetch_assoc()): ?>
            <?php
            $doses = (int)$item['available_doses'];
            $is_available = ($doses > 0);
            $is_expired = (!empty($item['expiry_date']) && strtotime($item['expiry_date']) < time());
            $is_usable = ($is_available && !$is_expired);

            // Age Milestone String
            $days = (int)$item['recommended_age_days'];
            if ($days === 0) {
                $milestone_str = 'At Birth (0-24 Hours)';
            } elseif ($days < 30) {
                $milestone_str = "{$days} Days Post-Birth";
            } elseif ($days < 365) {
                $weeks = round($days / 7);
                $milestone_str = "{$weeks} Weeks Post-Birth";
            } else {
                $years = round($days / 365, 1);
                $milestone_str = "{$years} Years Old";
            }
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between border-top border-4 <?= $is_usable ? 'border-teal' : 'border-danger' ?>">
                    <div>
                        <!-- Header with Hospital Name & City -->
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="fw-bold text-dark mb-1 lh-sm"><?= htmlspecialchars($item['hospital_name']) ?></h6>
                                <span class="badge badge-dark-neutral small">
                                    <i class="bi bi-geo-alt me-1"></i> <?= htmlspecialchars($item['hospital_city']) ?>
                                </span>
                            </div>

                            <!-- Real Stock Status Badge -->
                            <div>
                                <?php if ($is_expired): ?>
                                    <span class="badge bg-danger text-white">Batch Expired</span>
                                <?php elseif ($is_available): ?>
                                    <span class="badge bg-success text-white">
                                        <i class="bi bi-check-circle-fill me-1"></i> In Stock (<?= $doses ?>)
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger text-white">
                                        <i class="bi bi-x-circle-fill me-1"></i> Out of Stock (0)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Vaccine Details Box -->
                        <div class="p-3 rounded-3 my-3" style="background:#f7f9fb; border:1px solid #e5eaf0;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="vx-ico" style="width:28px;height:28px;font-size:0.85rem;background:#eaf5f6;color:#147d8a;">
                                        <i class="bi bi-shield-plus"></i>
                                    </div>
                                    <span class="fw-bold text-teal"><?= htmlspecialchars($item['vaccine_name']) ?></span>
                                </div>
                                <span class="badge badge-teal small">Dose <?= $item['dose_number'] ?> of <?= $item['total_doses'] ?></span>
                            </div>

                            <div class="small text-muted mb-2">
                                <strong>Target Disease:</strong> <?= htmlspecialchars($item['target_disease']) ?>
                            </div>

                            <div class="small text-muted mb-2">
                                <strong>Recommended Milestone:</strong> <span class="text-dark fw-semibold"><?= $milestone_str ?></span>
                            </div>

                            <?php if (!empty($item['vaccine_description'])): ?>
                                <p class="small text-muted mb-2" style="font-size:0.8rem; line-height:1.4;">
                                    <?= htmlspecialchars($item['vaccine_description']) ?>
                                </p>
                            <?php endif; ?>

                            <div class="row g-2 small text-muted border-top pt-2" style="font-size:0.8rem;">
                                <div class="col-6">
                                    <strong>Batch / Lot:</strong> <span class="font-monospace text-dark"><?= htmlspecialchars($item['batch_number'] ?: 'Unassigned') ?></span>
                                </div>
                                <div class="col-6 text-end">
                                    <strong>Expiry:</strong> 
                                    <span class="<?= $is_expired ? 'text-danger fw-bold' : 'text-dark' ?>">
                                        <?= $item['expiry_date'] ? date('M Y', strtotime($item['expiry_date'])) : 'Standard' ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Facility Operational Details -->
                        <div class="small text-muted mb-3">
                            <div class="mb-1 text-truncate" title="<?= htmlspecialchars($item['hospital_address']) ?>">
                                <i class="bi bi-pin-map me-1 text-teal"></i> <?= htmlspecialchars($item['hospital_address']) ?>
                            </div>
                            <div>
                                <i class="bi bi-clock me-1 text-teal"></i> <?= htmlspecialchars($item['operating_hours'] ?: '09:00 AM - 05:00 PM') ?>
                            </div>
                        </div>
                    </div>

                    <!-- Action Footer: Only genuine available vaccines can be booked -->
                    <div class="border-top pt-3 d-flex gap-2">
                        <?php if ($is_usable): ?>
                            <a href="<?= BASE_URL ?>/parent/book.php?hospital_id=<?= $item['hospital_id'] ?>&vaccine_id=<?= $item['vaccine_id'] ?>" 
                               class="btn btn-teal btn-sm flex-grow-1">
                                <i class="bi bi-calendar2-plus me-1"></i> Book at this Center
                            </a>
                        <?php else: ?>
                            <button class="btn btn-outline-secondary btn-sm flex-grow-1" disabled title="No doses available in inventory">
                                <i class="bi bi-x-circle me-1"></i> Currently Unavailable
                            </button>
                        <?php endif; ?>

                        <?php if (!empty($item['hospital_phone'])): ?>
                            <a href="tel:<?= htmlspecialchars($item['hospital_phone']) ?>" class="btn btn-outline-secondary btn-sm" title="Call Hospital Center">
                                <i class="bi bi-telephone"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="vx-card p-5 text-center text-muted">
                <i class="bi bi-search fs-1 text-teal d-block mb-3"></i>
                <h5 class="fw-bold text-dark">No Matching Vaccine Stock Records Found</h5>
                <p class="small text-muted mb-4">No registered healthcare facilities match your combined search and filter criteria.</p>
                <a href="availability.php" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset All Filters
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
