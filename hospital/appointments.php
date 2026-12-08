<?php
/**
 * VAXIN — Hospital Management Portal: Patient Queue
 * Process confirmed appointments and manage immunization administrations
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('hospital');

$hospital_id = $_SESSION['hospital_id'] ?? 0;

$status_filter = clean_input($_GET['status'] ?? '');
$allowed_statuses = ['confirmed', 'completed'];
if (!in_array($status_filter, $allowed_statuses)) {
    $status_filter = '';
}

$query = "
    SELECT a.*, c.full_name AS child_name, c.dob, c.blood_group, c.allergies,
           p.full_name AS parent_name, p.phone AS parent_phone, v.vaccine_name
    FROM appointments a
    JOIN children c ON a.child_id = c.id
    JOIN parents p ON c.parent_id = p.id
    JOIN vaccines v ON a.vaccine_id = v.id
    WHERE a.hospital_id = ?
    AND a.status IN ('confirmed', 'completed')
";

$types  = "i";
$params = [$hospital_id];

if (!empty($status_filter)) {
    $query  .= " AND a.status = ?";
    $types  .= "s";
    $params[] = $status_filter;
}

$query .= " ORDER BY a.appointment_date ASC, a.appointment_time ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$appointments = $stmt->get_result();

// Counts for filter pills
$confirmed_count = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE hospital_id = ? AND status = 'confirmed'");
$confirmed_count->bind_param("i", $hospital_id);
$confirmed_count->execute();
$confirmed_cnt = $confirmed_count->get_result()->fetch_assoc()['cnt'];

$completed_count = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE hospital_id = ? AND status = 'completed'");
$completed_count->bind_param("i", $hospital_id);
$completed_count->execute();
$completed_cnt = $completed_count->get_result()->fetch_assoc()['cnt'];

$page_title = 'Patient Queue — VAXIN';
require_once __DIR__ . '/header.php';
?>

<!-- Header & Filter Navigation -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Patient Queue &amp; Administrations</h3>
        <p class="text-muted small mb-0">Appointments verified by health administration ready for vaccine administration.</p>
    </div>
    
    <!-- Filter Pills -->
    <div class="d-flex gap-2">
        <a class="btn <?= empty($status_filter) ? 'btn-teal' : 'btn-outline-teal' ?> btn-sm"
           href="<?= BASE_URL ?>/hospital/appointments.php">
           All Queue (<?= (int)($confirmed_cnt + $completed_cnt) ?>)
        </a>
        <a class="btn <?= $status_filter === 'confirmed' ? 'btn-teal' : 'btn-outline-teal' ?> btn-sm"
           href="<?= BASE_URL ?>/hospital/appointments.php?status=confirmed">
           <i class="bi bi-clock me-1"></i> Awaiting Administration (<?= (int)$confirmed_cnt ?>)
        </a>
        <a class="btn <?= $status_filter === 'completed' ? 'btn-teal' : 'btn-outline-teal' ?> btn-sm"
           href="<?= BASE_URL ?>/hospital/appointments.php?status=completed">
           <i class="bi bi-check2-circle me-1"></i> Completed (<?= (int)$completed_cnt ?>)
        </a>
    </div>
</div>

<!-- Workflow Guidance Banner -->
<div class="hosp-card p-3 mb-4 border-start border-4 border-teal" style="border-left-color: var(--hosp-teal) !important;">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-info-circle-fill text-teal fs-5 flex-shrink-0"></i>
        <div class="small text-muted">
            Only <strong class="text-dark">Admin-approved</strong> appointments appear in this queue. When the patient arrives, verify their profile and click <strong class="text-dark">Administer</strong> to record batch lots and decrement facility stock.
        </div>
    </div>
</div>

<!-- Table Card -->
<div class="hosp-card p-0 mb-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table hosp-table">
            <thead>
                <tr>
                    <th>Ref Code</th>
                    <th>Child Patient</th>
                    <th>Target Vaccine</th>
                    <th>Parent / Contact</th>
                    <th>Slot Date &amp; Time</th>
                    <th>Queue Status</th>
                    <th class="text-end">Clinical Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($appointments && $appointments->num_rows > 0): ?>
                    <?php while ($a = $appointments->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="badge badge-dark-neutral font-monospace">
                                    <?= htmlspecialchars($a['appointment_code']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($a['child_name']) ?></div>
                                <small class="text-muted">DOB: <?= date('d M Y', strtotime($a['dob'])) ?> &middot; Blood: <?= htmlspecialchars($a['blood_group'] ?: 'N/A') ?></small>
                                <?php if (!empty($a['allergies'])): ?>
                                    <div class="mt-1">
                                        <span class="badge badge-danger-soft">
                                            <i class="bi bi-exclamation-triangle me-1"></i> Allergy: <?= htmlspecialchars($a['allergies']) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-teal"><?= htmlspecialchars($a['vaccine_name']) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($a['parent_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($a['parent_phone']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= date('d M Y', strtotime($a['appointment_date'])) ?></div>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($a['appointment_time'])) ?></small>
                            </td>
                            <td>
                                <?php
                                $badge = match($a['status']) {
                                    'confirmed' => 'badge-teal',
                                    'completed' => 'badge-emerald',
                                    default     => 'badge-dark-neutral'
                                };
                                ?>
                                <span class="badge <?= $badge ?> text-uppercase">
                                    <?= $a['status'] === 'confirmed' ? 'Awaiting Administration' : 'Vaccinated' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <?php if ($a['status'] === 'confirmed'): ?>
                                    <a href="<?= BASE_URL ?>/hospital/vaccinate.php?appointment_id=<?= $a['id'] ?>" class="btn btn-teal btn-sm">
                                        <i class="bi bi-syringe me-1"></i> Administer
                                    </a>
                                <?php elseif ($a['status'] === 'completed'): ?>
                                    <span class="badge badge-emerald">
                                        <i class="bi bi-check2-circle me-1"></i> Completed
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x fs-2 text-teal d-block mb-2"></i>
                            <div class="fw-bold text-dark mb-1">No Appointments in Queue</div>
                            <p class="small text-muted mb-0">No patient bookings match the selected status filter.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
