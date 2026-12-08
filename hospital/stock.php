<?php
/**
 * VAXIN — Hospital Management Portal: Vaccine Stock & Inventory
 * Cold-chain inventory monitoring, batch tracking, and stock lot allocation
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('hospital');

$hospital_id = $_SESSION['hospital_id'] ?? 0;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_stock') {
        $vaccine_id = (int)($_POST['vaccine_id'] ?? 0);
        $doses = (int)($_POST['available_doses'] ?? 0);
        $batch = clean_input($_POST['batch_number'] ?? 'LOT-001');
        $expiry = clean_input($_POST['expiry_date'] ?? null);
        if (empty($expiry)) $expiry = null;

        if ($vaccine_id > 0 && $doses >= 0) {
            $stmt = $conn->prepare("
                INSERT INTO hospital_vaccine_stock (hospital_id, vaccine_id, available_doses, batch_number, expiry_date)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    available_doses = VALUES(available_doses),
                    batch_number = VALUES(batch_number),
                    expiry_date = VALUES(expiry_date)
            ");
            $stmt->bind_param("iiiss", $hospital_id, $vaccine_id, $doses, $batch, $expiry);
            $stmt->execute();
            set_flash('success', 'Vaccine stock inventory updated successfully.');
            redirect('/hospital/stock.php');
        } else {
            $error = 'Valid dose quantity required.';
        }
    }
}

$stock_query = $conn->prepare("
    SELECT v.id AS vaccine_id, v.vaccine_name, v.target_disease, v.recommended_age_days,
           COALESCE(s.available_doses, 0) AS available_doses,
           s.batch_number, s.expiry_date, s.updated_at
    FROM vaccines v
    LEFT JOIN hospital_vaccine_stock s ON v.id = s.vaccine_id AND s.hospital_id = ?
    ORDER BY v.recommended_age_days ASC
");
$stock_query->bind_param("i", $hospital_id);
$stock_query->execute();
$inventory = $stock_query->get_result();

$page_title = 'Vaccine Stock Inventory — VAXIN';
require_once __DIR__ . '/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Vaccine Stock &amp; Inventory</h3>
        <p class="text-muted small mb-0">Manage on-hand dose counts, batch lots, and expiration schedules for your facility.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small mb-4">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Inventory Table Card -->
<div class="hosp-card p-0 mb-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table hosp-table">
            <thead>
                <tr>
                    <th>Vaccine Name</th>
                    <th>Target Disease</th>
                    <th>Recommended Timing</th>
                    <th>Available Quantity</th>
                    <th>Active Batch / Lot #</th>
                    <th>Expiry Date</th>
                    <th class="text-end">Manage</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $inventory->fetch_assoc()): ?>
                    <?php
                    $is_low = ($row['available_doses'] > 0 && $row['available_doses'] < 10);
                    $is_out = ($row['available_doses'] == 0);
                    ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['vaccine_name']) ?></div>
                        </td>
                        <td>
                            <span class="badge badge-dark-neutral"><?= htmlspecialchars($row['target_disease']) ?></span>
                        </td>
                        <td>
                            <span class="text-muted small">
                                <?php
                                if ($row['recommended_age_days'] === 0) echo 'At Birth';
                                elseif ($row['recommended_age_days'] < 30) echo $row['recommended_age_days'] . ' Days';
                                elseif ($row['recommended_age_days'] < 365) echo round($row['recommended_age_days'] / 7) . ' Weeks';
                                else echo round($row['recommended_age_days'] / 365, 1) . ' Years';
                                ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($is_out): ?>
                                <span class="badge badge-danger-soft">
                                    <i class="bi bi-x-circle me-1"></i> 0 Doses (Depleted)
                                </span>
                            <?php elseif ($is_low): ?>
                                <span class="badge badge-warning-soft">
                                    <i class="bi bi-exclamation-triangle me-1"></i> <?= $row['available_doses'] ?> Doses (Low Stock)
                                </span>
                            <?php else: ?>
                                <span class="badge badge-teal">
                                    <i class="bi bi-check-circle me-1"></i> <?= $row['available_doses'] ?> Doses
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="font-monospace text-dark fw-bold small">
                                <?= htmlspecialchars($row['batch_number'] ?? 'Unassigned') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($row['expiry_date'])): ?>
                                <?php
                                $is_expired = strtotime($row['expiry_date']) < time();
                                ?>
                                <span class="<?= $is_expired ? 'text-danger fw-bold' : 'text-dark' ?> small">
                                    <?= date('d M Y', strtotime($row['expiry_date'])) ?>
                                    <?php if ($is_expired): ?><span class="badge badge-danger-soft ms-1">Expired</span><?php endif; ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted small">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-outline-teal btn-sm" data-bs-toggle="modal" data-bs-target="#stockModal<?= $row['vaccine_id'] ?>">
                                <i class="bi bi-pencil-square me-1"></i> Update Stock
                            </button>

                            <!-- Stock Update Modal -->
                            <div class="modal fade text-start" id="stockModal<?= $row['vaccine_id'] ?>" tabindex="-1" aria-labelledby="stockModalLabel<?= $row['vaccine_id'] ?>" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST" action="">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_stock">
                                            <input type="hidden" name="vaccine_id" value="<?= $row['vaccine_id'] ?>">
                                            
                                            <div class="modal-header">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="hosp-ico" style="width:34px;height:34px;font-size:1.1rem;"><i class="bi bi-boxes"></i></div>
                                                    <h6 class="modal-title" id="stockModalLabel<?= $row['vaccine_id'] ?>">
                                                        Update Stock: <?= htmlspecialchars($row['vaccine_name']) ?>
                                                    </h6>
                                                </div>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="hosp-label">Available Doses <span class="text-danger">*</span></label>
                                                    <input type="number" name="available_doses" class="hosp-input" required min="0" value="<?= $row['available_doses'] ?>">
                                                    <small class="text-muted">Enter the total count of viable vials on hand.</small>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="hosp-label">Active Batch / Lot # <span class="text-danger">*</span></label>
                                                    <input type="text" name="batch_number" class="hosp-input font-monospace" required value="<?= htmlspecialchars($row['batch_number'] ?? 'LOT-' . date('Ym')) ?>">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="hosp-label">Expiration Date</label>
                                                    <input type="date" name="expiry_date" class="hosp-input" value="<?= htmlspecialchars($row['expiry_date'] ?? '') ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-teal btn-sm">
                                                    <i class="bi bi-check2 me-1"></i> Save Changes
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
