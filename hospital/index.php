<?php
/**
 * VAXIN — Hospital Management Portal Dashboard
 * Operational overview of patient queues, vaccine stock, and daily administrations
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('hospital');

$hospital_id = $_SESSION['hospital_id'] ?? 0;

$h_info = $conn->prepare("SELECT * FROM hospitals WHERE id = ?");
$h_info->bind_param("i", $hospital_id);
$h_info->execute();
$hospital = $h_info->get_result()->fetch_assoc();

$pending_bookings = 0;
$p_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM appointments WHERE hospital_id = ? AND status = 'pending'");
$p_stmt->bind_param("i", $hospital_id);
$p_stmt->execute();
$pending_bookings = $p_stmt->get_result()->fetch_assoc()['c'] ?? 0;
$p_stmt->close();

$confirmed_bookings = 0;
$c_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM appointments WHERE hospital_id = ? AND status = 'confirmed'");
$c_stmt->bind_param("i", $hospital_id);
$c_stmt->execute();
$confirmed_bookings = $c_stmt->get_result()->fetch_assoc()['c'] ?? 0;
$c_stmt->close();

$completed_vaccines = 0;
$v_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM vaccination_records WHERE hospital_id = ?");
$v_stmt->bind_param("i", $hospital_id);
$v_stmt->execute();
$completed_vaccines = $v_stmt->get_result()->fetch_assoc()['c'] ?? 0;
$v_stmt->close();

$total_stock = 0;
$s_stmt = $conn->prepare("SELECT COALESCE(SUM(available_doses), 0) AS s FROM hospital_vaccine_stock WHERE hospital_id = ?");
$s_stmt->bind_param("i", $hospital_id);
$s_stmt->execute();
$total_stock = $s_stmt->get_result()->fetch_assoc()['s'] ?? 0;
$s_stmt->close();

// Low stock count
$ls_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM hospital_vaccine_stock WHERE hospital_id = ? AND available_doses <= 10");
$ls_stmt->bind_param("i", $hospital_id);
$ls_stmt->execute();
$low_stock_count = $ls_stmt->get_result()->fetch_assoc()['c'] ?? 0;
$ls_stmt->close();

$today = date('Y-m-d');
$today_stmt = $conn->prepare("
    SELECT a.*, c.full_name AS child_name, c.dob, p.full_name AS parent_name, p.phone AS parent_phone, v.vaccine_name
    FROM appointments a
    JOIN children c ON a.child_id = c.id
    JOIN parents p ON c.parent_id = p.id
    JOIN vaccines v ON a.vaccine_id = v.id
    WHERE a.hospital_id = ? AND a.appointment_date = ?
    ORDER BY a.appointment_time ASC
");
$today_stmt->bind_param("is", $hospital_id, $today);
$today_stmt->execute();
$today_appointments = $today_stmt->get_result();

$page_title = 'Hospital Dashboard — VAXIN';
require_once __DIR__ . '/header.php';
?>

<!-- Hospital Operations Welcome Hero -->
<section class="hosp-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="hosp-hero-badge">
                <i class="bi bi-shield-check"></i> Verified Clinical Center &middot; License: <?= htmlspecialchars($hospital['license_number'] ?? 'MED-ACT') ?>
            </div>
            <h2><?= htmlspecialchars($hospital['hospital_name'] ?? 'Healthcare Facility') ?></h2>
            <p>
                <i class="bi bi-geo-alt text-teal me-1"></i><?= htmlspecialchars($hospital['address'] ?? '') ?>, <?= htmlspecialchars($hospital['city'] ?? '') ?>
                <span class="mx-2">&middot;</span>
                <i class="bi bi-clock text-teal me-1"></i>Hours: <?= htmlspecialchars($hospital['operating_hours'] ?? '09:00 AM - 05:00 PM') ?>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/hospital/stock.php" class="btn btn-outline-teal">
                <i class="bi bi-boxes me-1"></i> Vaccine Stock
            </a>
            <a href="<?= BASE_URL ?>/hospital/appointments.php" class="btn btn-teal">
                <i class="bi bi-calendar-check me-1"></i> Patient Queue
            </a>
        </div>
    </div>
</section>

<!-- Operations Metrics -->
<div class="row g-3 mb-4">
    <!-- Confirmed Queue -->
    <div class="col-sm-6 col-xl-3">
        <div class="hosp-stat">
            <div class="hosp-stat-header">
                <span class="hosp-stat-label">Confirmed Queue</span>
                <div class="hosp-ico"><i class="bi bi-calendar-check"></i></div>
            </div>
            <h3 data-count="<?= (int)$confirmed_bookings ?>"><?= (int)$confirmed_bookings ?></h3>
            <span class="hosp-stat-sub text-teal">Ready for clinical administration</span>
        </div>
    </div>

    <!-- Administered Shots -->
    <div class="col-sm-6 col-xl-3">
        <div class="hosp-stat">
            <div class="hosp-stat-header">
                <span class="hosp-stat-label">Total Administered</span>
                <div class="hosp-ico"><i class="bi bi-patch-check-fill"></i></div>
            </div>
            <h3 data-count="<?= (int)$completed_vaccines ?>"><?= (int)$completed_vaccines ?></h3>
            <span class="hosp-stat-sub text-success">Certified doses delivered</span>
        </div>
    </div>

    <!-- Vaccine Inventory -->
    <div class="col-sm-6 col-xl-3">
        <div class="hosp-stat">
            <div class="hosp-stat-header">
                <span class="hosp-stat-label">Inventory On-Hand</span>
                <div class="hosp-ico"><i class="bi bi-boxes"></i></div>
            </div>
            <h3 data-count="<?= (int)$total_stock ?>"><?= (int)$total_stock ?></h3>
            <span class="hosp-stat-sub <?= $low_stock_count > 0 ? 'text-warning' : 'text-muted' ?>">
                <?= $low_stock_count > 0 ? "{$low_stock_count} low-stock alerts" : 'Available doses in stock' ?>
            </span>
        </div>
    </div>

    <!-- Pending Review -->
    <div class="col-sm-6 col-xl-3">
        <div class="hosp-stat">
            <div class="hosp-stat-header">
                <span class="hosp-stat-label">Pending Approval</span>
                <div class="hosp-ico"><i class="bi bi-hourglass-split"></i></div>
            </div>
            <h3 data-count="<?= (int)$pending_bookings ?>"><?= (int)$pending_bookings ?></h3>
            <span class="hosp-stat-sub text-muted">Awaiting central admin review</span>
        </div>
    </div>
</div>

<!-- Today's Queue Section -->
<div class="hosp-card p-0 mb-4 overflow-hidden">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
        <div class="d-flex align-items-center gap-2">
            <div class="hosp-ico" style="width:32px;height:32px;font-size:1rem;"><i class="bi bi-clock-history"></i></div>
            <h6 class="fw-bold text-dark mb-0">Today's Appointment Queue &middot; <?= date('l, d F Y') ?></h6>
        </div>
        <a href="<?= BASE_URL ?>/hospital/appointments.php" class="btn btn-outline-teal btn-sm">
            <span>View All Queue</span>
            <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table hosp-table">
            <thead>
                <tr>
                    <th>Time Slot</th>
                    <th>Reference</th>
                    <th>Child Patient</th>
                    <th>Target Vaccine</th>
                    <th>Parent Contact</th>
                    <th>Queue Status</th>
                    <th class="text-end">Clinical Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($today_appointments && $today_appointments->num_rows > 0): ?>
                    <?php while ($apt = $today_appointments->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="fw-bold text-teal">
                                    <i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($apt['appointment_time'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-dark-neutral font-monospace">
                                    <?= htmlspecialchars($apt['appointment_code']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($apt['child_name']) ?></div>
                                <small class="text-muted">DOB: <?= date('d M Y', strtotime($apt['dob'])) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-teal"><?= htmlspecialchars($apt['vaccine_name']) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($apt['parent_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($apt['parent_phone']) ?></small>
                            </td>
                            <td>
                                <?php
                                $badge = match($apt['status']) {
                                    'confirmed' => 'badge-teal',
                                    'pending'   => 'badge-warning-soft',
                                    'completed' => 'badge-emerald',
                                    'cancelled' => 'badge-danger-soft',
                                    default     => 'badge-dark-neutral'
                                };
                                ?>
                                <span class="badge <?= $badge ?> text-uppercase"><?= ucfirst($apt['status']) ?></span>
                            </td>
                            <td class="text-end">
                                <?php if ($apt['status'] === 'confirmed'): ?>
                                    <a href="<?= BASE_URL ?>/hospital/vaccinate.php?appointment_id=<?= $apt['id'] ?>" class="btn btn-teal btn-sm">
                                        <i class="bi bi-syringe me-1"></i> Administer
                                    </a>
                                <?php elseif ($apt['status'] === 'pending'): ?>
                                    <span class="badge badge-warning-soft">Admin Review</span>
                                <?php elseif ($apt['status'] === 'completed'): ?>
                                    <span class="badge badge-emerald"><i class="bi bi-check2-circle me-1"></i>Done</span>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-check fs-2 text-teal d-block mb-2"></i>
                            <div class="fw-bold text-dark mb-1">No Appointments Scheduled For Today</div>
                            <p class="small text-muted mb-0">Check upcoming patient bookings in the queue.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
