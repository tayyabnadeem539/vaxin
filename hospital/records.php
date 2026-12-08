<?php
/**
 * VAXIN — Hospital Management Portal: Clinical Vaccination Records
 * Comprehensive ledger of all completed doses administered by this facility
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('hospital');

$hospital_id = $_SESSION['hospital_id'] ?? 0;
$search = clean_input($_GET['search'] ?? '');

$query = "
    SELECT r.*, c.full_name AS child_name, c.dob, c.gender, c.blood_group,
           p.full_name AS parent_name, p.phone AS parent_phone,
           v.vaccine_name, v.target_disease,
           a.appointment_code
    FROM vaccination_records r
    JOIN children c ON r.child_id = c.id
    JOIN parents p ON c.parent_id = p.id
    JOIN vaccines v ON r.vaccine_id = v.id
    LEFT JOIN appointments a ON r.appointment_id = a.id
    WHERE r.hospital_id = ?
";

$types = "i";
$params = [$hospital_id];

if (!empty($search)) {
    $query .= " AND (c.full_name LIKE ? OR p.full_name LIKE ? OR v.vaccine_name LIKE ? OR r.batch_number LIKE ?)";
    $types .= "ssss";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$query .= " ORDER BY r.administered_date DESC, r.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$records = $stmt->get_result();

$page_title = 'Clinical Records — VAXIN';
require_once __DIR__ . '/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Clinical Vaccination Records</h3>
        <p class="text-muted small mb-0">Certified ledger of all completed childhood immunization doses administered by your staff.</p>
    </div>

    <!-- Search Form -->
    <form method="GET" action="" class="d-flex gap-2">
        <div class="input-group">
            <span class="input-group-text bg-white border-end-0 text-muted">
                <i class="bi bi-search"></i>
            </span>
            <input type="text" 
                   name="search" 
                   class="hosp-input border-start-0" 
                   style="height: 40px; font-size: 0.85rem;" 
                   placeholder="Search child, parent, lot..." 
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <button type="submit" class="btn btn-teal btn-sm px-3">Filter</button>
        <?php if (!empty($search)): ?>
            <a href="<?= BASE_URL ?>/hospital/records.php" class="btn btn-outline-teal btn-sm">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- Records Ledger Table Card -->
<div class="hosp-card p-0 mb-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table hosp-table">
            <thead>
                <tr>
                    <th>Ref / Record ID</th>
                    <th>Child Patient</th>
                    <th>Vaccine &amp; Dose</th>
                    <th>Date Administered</th>
                    <th>Batch Lot Code</th>
                    <th>Administering Clinician</th>
                    <th>Parent Contact</th>
                    <th class="text-end">Certificate</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($records && $records->num_rows > 0): ?>
                    <?php while ($r = $records->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="badge badge-dark-neutral font-monospace">
                                    <?= htmlspecialchars($r['appointment_code'] ?? 'REC-' . $r['id']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($r['child_name']) ?></div>
                                <small class="text-muted">DOB: <?= date('d M Y', strtotime($r['dob'])) ?> &middot; <?= htmlspecialchars($r['blood_group'] ?: 'N/A') ?></small>
                            </td>
                            <td>
                                <span class="badge badge-teal"><?= htmlspecialchars($r['vaccine_name']) ?></span>
                                <small class="text-muted d-block mt-1">Dose <?= $r['dose_number'] ?> &middot; <?= htmlspecialchars($r['target_disease']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= date('d M Y', strtotime($r['administered_date'])) ?></div>
                                <small class="text-muted"><?= date('h:i A', strtotime($r['created_at'])) ?></small>
                            </td>
                            <td>
                                <span class="font-monospace text-dark fw-bold small">
                                    <?= htmlspecialchars($r['batch_number']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark"><?= htmlspecialchars($r['administered_by'] ?: 'Attending Staff') ?></div>
                                <?php if (!empty($r['notes'])): ?>
                                    <small class="text-muted text-truncate d-block" style="max-width: 180px;" title="<?= htmlspecialchars($r['notes']) ?>">
                                        <?= htmlspecialchars($r['notes']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark"><?= htmlspecialchars($r['parent_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($r['parent_phone']) ?></small>
                            </td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/parent/certificate.php?child_id=<?= $r['child_id'] ?>" 
                                   class="btn btn-outline-teal btn-sm" 
                                   target="_blank" 
                                   title="View Certified Immunization Passport">
                                    <i class="bi bi-patch-check me-1"></i> Certificate
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-patch-check fs-2 text-teal d-block mb-2"></i>
                            <div class="fw-bold text-dark mb-1">No Clinical Records Found</div>
                            <p class="small text-muted mb-0">Completed vaccinations will appear here after being administered in the queue.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
