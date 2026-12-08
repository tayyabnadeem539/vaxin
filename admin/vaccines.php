<?php
/**
 * VAXIN Admin Panel — Vaccine Schedule Master
 * Standard EPI schedule, age milestones and antigen administration protocols
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

$error = '';

// Handle Vaccine CRUD Actions (Strictly Preserved Backend Logic)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = clean_input($_POST['vaccine_name'] ?? '');
        $disease = clean_input($_POST['target_disease'] ?? '');
        $days = (int)($_POST['recommended_age_days'] ?? 0);
        $dose_no = (int)($_POST['dose_number'] ?? 1);
        $total_doses = (int)($_POST['total_doses'] ?? 1);
        $desc = clean_input($_POST['description'] ?? '');

        if (!empty($name) && !empty($disease)) {
            $stmt = $conn->prepare("INSERT INTO vaccines (vaccine_name, target_disease, recommended_age_days, dose_number, total_doses, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiiis", $name, $disease, $days, $dose_no, $total_doses, $desc);
            $stmt->execute();
            set_flash('success', 'Vaccine added to master immunization schedule.');
            redirect('/admin/vaccines.php');
        } else {
            $error = 'Vaccine name and target disease are required.';
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = clean_input($_POST['vaccine_name'] ?? '');
        $disease = clean_input($_POST['target_disease'] ?? '');
        $days = (int)($_POST['recommended_age_days'] ?? 0);
        $dose_no = (int)($_POST['dose_number'] ?? 1);
        $total_doses = (int)($_POST['total_doses'] ?? 1);
        $desc = clean_input($_POST['description'] ?? '');

        if ($id > 0 && !empty($name) && !empty($disease)) {
            $stmt = $conn->prepare("UPDATE vaccines SET vaccine_name = ?, target_disease = ?, recommended_age_days = ?, dose_number = ?, total_doses = ?, description = ? WHERE id = ?");
            $stmt->bind_param("ssiiisi", $name, $disease, $days, $dose_no, $total_doses, $desc, $id);
            $stmt->execute();
            set_flash('success', 'Vaccine details updated in master protocol.');
            redirect('/admin/vaccines.php');
        } else {
            $error = 'Invalid vaccine update parameters provided.';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM vaccines WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            set_flash('danger', 'Vaccine removed from master schedule.');
            redirect('/admin/vaccines.php');
        }
    } elseif ($action === 'update_stock') {
        $hospital_id = (int)($_POST['hospital_id'] ?? 0);
        $vaccine_id  = (int)($_POST['vaccine_id'] ?? 0);
        $doses       = (int)($_POST['available_doses'] ?? 0);
        $batch       = clean_input($_POST['batch_number'] ?? 'BATCH-001');
        $expiry      = clean_input($_POST['expiry_date'] ?? null);
        if (empty($expiry)) $expiry = null;

        if ($hospital_id > 0 && $vaccine_id > 0 && $doses >= 0) {
            $stmt = $conn->prepare("
                INSERT INTO hospital_vaccine_stock (hospital_id, vaccine_id, available_doses, batch_number, expiry_date)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    available_doses = VALUES(available_doses),
                    batch_number = VALUES(batch_number),
                    expiry_date = VALUES(expiry_date)
            ");
            $stmt->bind_param("iiiss", $hospital_id, $vaccine_id, $doses, $batch, $expiry);
            if ($stmt->execute()) {
                set_flash('success', "Hospital vaccine stock updated successfully ({$doses} doses recorded).");
            } else {
                set_flash('danger', 'Failed to update stock: ' . $conn->error);
            }
            $stmt->close();
            redirect('/admin/vaccines.php#stockSection');
        } else {
            $error = 'Valid hospital, vaccine, and non-negative dose quantity are required.';
        }
    }
}

// Master Vaccines List
$vaccines = $conn->query("SELECT * FROM vaccines ORDER BY recommended_age_days ASC, dose_number ASC");
$all_vaccines_array = [];
if ($vaccines && $vaccines->num_rows > 0) {
    while ($row = $vaccines->fetch_assoc()) {
        $all_vaccines_array[] = $row;
    }
    $vaccines->data_seek(0);
}

// Active Hospitals List for Stock Allocation
$hospitals_res = $conn->query("
    SELECT h.id, h.hospital_name, h.city 
    FROM hospitals h 
    JOIN users u ON h.user_id = u.id 
    WHERE u.status = 'active' 
    ORDER BY h.hospital_name ASC
");
$all_hospitals = [];
if ($hospitals_res) {
    while ($hr = $hospitals_res->fetch_assoc()) {
        $all_hospitals[] = $hr;
    }
}

// Existing Hospital Stock Allocations
$stock_allocations = $conn->query("
    SELECT s.*, h.hospital_name, h.city AS hospital_city, v.vaccine_name, v.target_disease
    FROM hospital_vaccine_stock s
    JOIN hospitals h ON s.hospital_id = h.id
    JOIN vaccines v ON s.vaccine_id = v.id
    ORDER BY s.updated_at DESC, h.hospital_name ASC
");

// Schedule Metrics
$v_total = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccines")->fetch_assoc()['c'] ?? 0);
$v_birth = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccines WHERE recommended_age_days = 0")->fetch_assoc()['c'] ?? 0);
$v_infant = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccines WHERE recommended_age_days > 0 AND recommended_age_days <= 98")->fetch_assoc()['c'] ?? 0);
$v_later = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccines WHERE recommended_age_days > 98")->fetch_assoc()['c'] ?? 0);

$page_title = 'Vaccine Schedule — VAXIN Central Admin';
$page_heading = 'Vaccine Schedule';
require_once __DIR__ . '/header.php';
?>

<!-- Header Action Bar -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-muted small mb-0">Define childhood antigens, administration milestones and manage real-time cold-chain hospital inventory.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-teal btn-sm" data-bs-toggle="modal" data-bs-target="#updateStockModal">
            <i class="bi bi-box-seam me-1"></i> Update Hospital Stock
        </button>
        <button class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#addVaccineModal">
            <i class="bi bi-plus-lg me-1"></i> Add Vaccine
        </button>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Antigens</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-capsule"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($v_total) ?></h3>
            <div class="admin-stat-subtext">Active immunization entries</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Birth Milestones</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-shield-plus"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($v_birth) ?></h3>
            <div class="admin-stat-subtext teal">Administered within 24 hours</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Infancy (6 - 14 wks)</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-calendar3"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($v_infant) ?></h3>
            <div class="admin-stat-subtext">Primary immunization series</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Toddler & Boosters</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-arrow-repeat"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($v_later) ?></h3>
            <div class="admin-stat-subtext">9 months and subsequent doses</div>
        </div>
    </div>
</div>

<!-- Vaccines Schedule Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">National EPI Master Schedule</h6>
            <small class="text-muted">Ordered by chronological administration milestone.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $v_total ?> Standard Antigens</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Vaccine Name</th>
                    <th>Target Disease</th>
                    <th>Recommended Milestone</th>
                    <th>Dosage Series</th>
                    <th>Clinical Notes</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($vaccines && $vaccines->num_rows > 0): ?>
                    <?php while ($v = $vaccines->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="badge badge-dark-neutral font-monospace"><?= $v['id'] ?></span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($v['vaccine_name']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-dark-neutral"><?= htmlspecialchars($v['target_disease']) ?></span>
                            </td>
                            <td>
                                <span class="badge badge-teal">
                                    <?php
                                    if ($v['recommended_age_days'] === 0) echo 'At Birth';
                                    elseif ($v['recommended_age_days'] < 30) echo $v['recommended_age_days'] . ' Days';
                                    elseif ($v['recommended_age_days'] < 365) echo round($v['recommended_age_days'] / 7) . ' Weeks';
                                    else echo round($v['recommended_age_days'] / 365, 1) . ' Years';
                                    ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-dark-neutral">Dose <?= $v['dose_number'] ?> of <?= $v['total_doses'] ?></span>
                            </td>
                            <td class="small text-secondary" style="max-width: 280px; line-height: 1.35;">
                                <?= htmlspecialchars($v['description'] ?? 'Standard administration protocol.') ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-outline-teal btn-sm me-1" data-bs-toggle="modal" data-bs-target="#stockModal<?= $v['id'] ?>" title="Allocate Hospital Stock">
                                    <i class="bi bi-box-seam me-1"></i> Stock
                                </button>
                                <button class="btn btn-outline-teal btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $v['id'] ?>" title="Edit Details">
                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Permanently remove this vaccine from the master schedule?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $v['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Vaccine">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>

                                <!-- Allocate Stock Modal for this Vaccine -->
                                <div class="modal fade admin-modal text-start" id="stockModal<?= $v['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST" action="">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_stock">
                                                <input type="hidden" name="vaccine_id" value="<?= $v['id'] ?>">
                                                <div class="modal-header">
                                                    <h5 class="modal-title font-heading fw-bold">
                                                        <i class="bi bi-box-seam me-1 text-teal"></i> Update Stock: <?= htmlspecialchars($v['vaccine_name']) ?>
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="admin-label">Select Accredited Hospital *</label>
                                                        <select name="hospital_id" class="form-select admin-input" required>
                                                            <option value="">-- Choose Healthcare Facility --</option>
                                                            <?php foreach ($all_hospitals as $h): ?>
                                                                <option value="<?= $h['id'] ?>">
                                                                    <?= htmlspecialchars($h['hospital_name']) ?> &middot; <?= htmlspecialchars($h['city']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="row g-3 mb-3">
                                                        <div class="col-6">
                                                            <label class="admin-label">Available Doses (Units) *</label>
                                                            <input type="number" name="available_doses" class="form-control admin-input" required min="0" value="50">
                                                            <small class="text-muted">Set to 0 to mark Out of Stock</small>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="admin-label">Batch / Lot Number *</label>
                                                            <input type="text" name="batch_number" class="form-control admin-input" required value="LOT-<?= date('Ymd') ?>">
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="admin-label">Expiry Date (Optional)</label>
                                                        <input type="date" name="expiry_date" class="form-control admin-input" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-teal btn-sm">Save Stock Allocation</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Edit Vaccine Modal -->
                                <div class="modal fade admin-modal text-start" id="editModal<?= $v['id'] ?>" tabindex="-1" aria-labelledby="editLabel<?= $v['id'] ?>" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST" action="">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="id" value="<?= $v['id'] ?>">
                                                <div class="modal-header">
                                                    <h5 class="modal-title font-heading fw-bold" id="editLabel<?= $v['id'] ?>">
                                                        Edit Vaccine: <?= htmlspecialchars($v['vaccine_name']) ?>
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="admin-label">Vaccine Name *</label>
                                                        <input type="text" name="vaccine_name" class="form-control admin-input" required value="<?= htmlspecialchars($v['vaccine_name']) ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="admin-label">Target Disease *</label>
                                                        <input type="text" name="target_disease" class="form-control admin-input" required value="<?= htmlspecialchars($v['target_disease']) ?>">
                                                    </div>
                                                    <div class="row g-3 mb-3">
                                                        <div class="col-6">
                                                            <label class="admin-label">Due Days Post-Birth *</label>
                                                            <input type="number" name="recommended_age_days" class="form-control admin-input" required min="0" value="<?= $v['recommended_age_days'] ?>">
                                                            <small class="text-muted">0 = birth, 42 = 6 wks, 70 = 10 wks</small>
                                                        </div>
                                                        <div class="col-3">
                                                            <label class="admin-label">Dose #</label>
                                                            <input type="number" name="dose_number" class="form-control admin-input" value="<?= $v['dose_number'] ?>" min="1">
                                                        </div>
                                                        <div class="col-3">
                                                            <label class="admin-label">Total Doses</label>
                                                            <input type="number" name="total_doses" class="form-control admin-input" value="<?= $v['total_doses'] ?>" min="1">
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="admin-label">Description / Clinical Instructions</label>
                                                        <textarea name="description" class="form-control admin-input" rows="3"><?= htmlspecialchars($v['description'] ?? '') ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-teal btn-sm">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-capsule fs-1 d-block mb-2 text-muted"></i>
                            No vaccines configured in the master schedule yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Hospital Cold-Chain Stock Distribution Card -->
<div class="admin-card mt-4" id="stockSection">
    <div class="admin-card-header d-flex justify-content-between align-items-center">
        <div>
            <h6 class="admin-card-title">Hospital Cold-Chain Inventory &amp; Stock Allocations</h6>
            <small class="text-muted">Live dose balances across accredited medical centers. Changes immediately update Parent Portal availability.</small>
        </div>
        <button class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#updateStockModal">
            <i class="bi bi-plus-lg me-1"></i> Allocate / Update Stock
        </button>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Facility Name</th>
                    <th>Vaccine Target</th>
                    <th>Available Stock</th>
                    <th>Active Batch #</th>
                    <th>Expiry Date</th>
                    <th>Last Synchronized</th>
                    <th class="text-end">Manage</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($stock_allocations && $stock_allocations->num_rows > 0): ?>
                    <?php while ($st = $stock_allocations->fetch_assoc()): ?>
                        <?php
                        $doses = (int)$st['available_doses'];
                        $is_out = ($doses <= 0);
                        $is_low = ($doses > 0 && $doses <= 10);
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><i class="bi bi-hospital me-1 text-teal"></i><?= htmlspecialchars($st['hospital_name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($st['hospital_city']) ?></small>
                            </td>
                            <td>
                                <div class="fw-bold text-teal"><?= htmlspecialchars($st['vaccine_name']) ?></div>
                                <small class="badge badge-dark-neutral"><?= htmlspecialchars($st['target_disease']) ?></small>
                            </td>
                            <td>
                                <?php if ($is_out): ?>
                                    <span class="badge bg-danger text-white">Out of Stock (0)</span>
                                <?php elseif ($is_low): ?>
                                    <span class="badge bg-warning text-dark">Low Stock (<?= $doses ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-success text-white">In Stock (<?= $doses ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <code class="font-monospace small"><?= htmlspecialchars($st['batch_number'] ?: 'N/A') ?></code>
                            </td>
                            <td>
                                <small class="text-dark"><?= $st['expiry_date'] ? date('M Y', strtotime($st['expiry_date'])) : 'Valid' ?></small>
                            </td>
                            <td>
                                <small class="text-muted"><?= date('d M Y, h:i A', strtotime($st['updated_at'])) ?></small>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-outline-teal btn-sm py-1 px-2" data-bs-toggle="modal" data-bs-target="#editStockItem<?= $st['id'] ?>">
                                    <i class="bi bi-pencil me-1"></i> Edit Stock
                                </button>

                                <!-- Edit Stock Item Modal -->
                                <div class="modal fade admin-modal text-start" id="editStockItem<?= $st['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST" action="">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_stock">
                                                <input type="hidden" name="hospital_id" value="<?= $st['hospital_id'] ?>">
                                                <input type="hidden" name="vaccine_id" value="<?= $st['vaccine_id'] ?>">
                                                <div class="modal-header">
                                                    <h5 class="modal-title font-heading fw-bold">
                                                        Edit Stock: <?= htmlspecialchars($st['vaccine_name']) ?> @ <?= htmlspecialchars($st['hospital_name']) ?>
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="admin-label">Available Doses (Set to 0 to mark Out of Stock) *</label>
                                                        <input type="number" name="available_doses" class="form-control admin-input" required min="0" value="<?= $doses ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="admin-label">Batch / Lot Number *</label>
                                                        <input type="text" name="batch_number" class="form-control admin-input" required value="<?= htmlspecialchars($st['batch_number']) ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="admin-label">Expiry Date</label>
                                                        <input type="date" name="expiry_date" class="form-control admin-input" value="<?= htmlspecialchars($st['expiry_date'] ?? '') ?>">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-teal btn-sm">Update Quantity</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-box-seam fs-2 d-block mb-1 text-muted"></i>
                            No hospital stock allocations recorded yet. Click "Allocate / Update Stock" to assign inventory.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal to Add Vaccine -->
<div class="modal fade admin-modal" id="addVaccineModal" tabindex="-1" aria-labelledby="addVaccineModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title font-heading fw-bold" id="addVaccineModalLabel">Add Vaccine to Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="admin-label">Vaccine Name *</label>
                        <input type="text" name="vaccine_name" class="form-control admin-input" required placeholder="e.g. MMR-1 or Pentavalent-1">
                    </div>
                    <div class="mb-3">
                        <label class="admin-label">Target Disease *</label>
                        <input type="text" name="target_disease" class="form-control admin-input" required placeholder="e.g. Measles, Mumps, Rubella">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="admin-label">Due Days Post-Birth *</label>
                            <input type="number" name="recommended_age_days" class="form-control admin-input" required min="0" value="0">
                            <small class="text-muted">0 = At birth, 42 = 6 weeks, 270 = 9 months</small>
                        </div>
                        <div class="col-3">
                            <label class="admin-label">Dose #</label>
                            <input type="number" name="dose_number" class="form-control admin-input" value="1" min="1">
                        </div>
                        <div class="col-3">
                            <label class="admin-label">Total Doses</label>
                            <input type="number" name="total_doses" class="form-control admin-input" value="1" min="1">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="admin-label">Description / Administration Notes</label>
                        <textarea name="description" class="form-control admin-input" rows="3" placeholder="Clinical administration guidelines, route, site..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal btn-sm">Save Vaccine</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal to Allocate / Update Hospital Stock (Global) -->
<div class="modal fade admin-modal" id="updateStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_stock">
                <div class="modal-header">
                    <h5 class="modal-title font-heading fw-bold">
                        <i class="bi bi-box-seam me-1 text-teal"></i> Allocate / Update Hospital Stock
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="admin-label">Healthcare Facility *</label>
                        <select name="hospital_id" class="form-select admin-input" required>
                            <option value="">-- Choose Hospital / Clinic Center --</option>
                            <?php foreach ($all_hospitals as $h): ?>
                                <option value="<?= $h['id'] ?>">
                                    <?= htmlspecialchars($h['hospital_name']) ?> &middot; <?= htmlspecialchars($h['city']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="admin-label">Vaccine Antigen *</label>
                        <select name="vaccine_id" class="form-select admin-input" required>
                            <option value="">-- Choose Vaccine from Master Schedule --</option>
                            <?php foreach ($all_vaccines_array as $va): ?>
                                <option value="<?= $va['id'] ?>">
                                    <?= htmlspecialchars($va['vaccine_name']) ?> (<?= htmlspecialchars($va['target_disease']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="admin-label">Available Doses (Units) *</label>
                            <input type="number" name="available_doses" class="form-control admin-input" required min="0" value="50">
                            <small class="text-muted">Enter 0 for Out of Stock</small>
                        </div>
                        <div class="col-6">
                            <label class="admin-label">Batch / Lot Code *</label>
                            <input type="text" name="batch_number" class="form-control admin-input" required value="LOT-<?= date('Ymd') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="admin-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control admin-input" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal btn-sm">Save Stock Allocation</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
