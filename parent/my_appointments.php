<?php
/**
 * VAXIN — Parent Portal: My Appointments, Live Tracker & Rescheduling
 * Track scheduled appointments, live multi-stage progress, and clinical visit statuses
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;

// Mark notification as read
if (isset($_GET['read_notif']) && (int)$_GET['read_notif'] > 0) {
    $nid = (int)$_GET['read_notif'];
    $rn = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $rn->bind_param("ii", $nid, $user_id);
    $rn->execute();
    redirect('/parent/my_appointments.php');
}

// Mark all read
if (isset($_POST['mark_all_read'])) {
    verify_csrf();
    $mar = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $mar->bind_param("i", $user_id);
    $mar->execute();
    redirect('/parent/my_appointments.php');
}

// Reschedule appointment — allowed for 'pending' or 'confirmed'
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reschedule_id'])) {
    verify_csrf();
    $apt_id = (int)$_POST['reschedule_id'];
    $new_date = clean_input($_POST['new_date'] ?? '');
    $new_time = clean_input($_POST['new_time'] ?? '');

    if (empty($new_date) || empty($new_time)) {
        set_flash('danger', 'Please choose a valid new appointment date and time slot.');
    } elseif (strtotime($new_date) < strtotime(date('Y-m-d'))) {
        set_flash('danger', 'Rescheduled date cannot be in the past.');
    } else {
        $resch_stmt = $conn->prepare("
            UPDATE appointments a
            JOIN children c ON a.child_id = c.id
            SET a.appointment_date = ?, a.appointment_time = ?, a.status = 'pending'
            WHERE a.id = ? AND c.parent_id = ? AND a.status IN ('pending', 'confirmed')
        ");
        $resch_stmt->bind_param("ssii", $new_date, $new_time, $apt_id, $parent_id);
        $resch_stmt->execute();

        if ($resch_stmt->affected_rows > 0) {
            set_flash('success', 'Appointment successfully rescheduled to ' . date('d M Y', strtotime($new_date)) . ' at ' . date('h:i A', strtotime($new_time)) . '. Awaiting confirmation.');
        } else {
            set_flash('danger', 'Unable to reschedule appointment. It may have already been completed or cancelled.');
        }
    }
    redirect('/parent/my_appointments.php');
}

// Cancel appointment — only allowed if status is 'pending'
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    verify_csrf();
    $apt_id = (int)$_POST['cancel_id'];

    $can_stmt = $conn->prepare("
        UPDATE appointments a
        JOIN children c ON a.child_id = c.id
        SET a.status = 'cancelled'
        WHERE a.id = ? AND c.parent_id = ? AND a.status = 'pending'
    ");
    $can_stmt->bind_param("ii", $apt_id, $parent_id);
    $can_stmt->execute();

    if ($can_stmt->affected_rows > 0) {
        set_flash('info', 'Appointment cancelled successfully.');
    } else {
        set_flash('danger', 'Cannot cancel — appointment may have already been confirmed or administered.');
    }
    redirect('/parent/my_appointments.php');
}

// Fetch appointments
$stmt = $conn->prepare("
    SELECT a.*, c.full_name AS child_name, c.dob,
           h.hospital_name, h.phone AS hospital_phone, h.city AS hospital_city, h.address AS hospital_address,
           v.vaccine_name
    FROM appointments a
    JOIN children c ON a.child_id = c.id
    JOIN hospitals h ON a.hospital_id = h.id
    JOIN vaccines v ON a.vaccine_id = v.id
    WHERE c.parent_id = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param("i", $parent_id);
$stmt->execute();
$appointments = $stmt->get_result();

$appointments_list = [];
while ($row = $appointments->fetch_assoc()) {
    $appointments_list[] = $row;
}

// Fetch notifications
$notif_stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$notif_stmt->bind_param("i", $user_id);
$notif_stmt->execute();
$notifications = $notif_stmt->get_result();
$unread_count  = get_unread_count($conn, $user_id);

$page_title = 'My Appointments & Live Tracker — VAXIN';
require_once __DIR__ . '/../includes/parent_header.php';
?>

<!-- Workflow Journey Banner -->
<div class="vx-card vx-static p-4 mb-4 border-start border-4 border-teal" style="border-left-color: var(--vx-teal) !important;">
    <div class="row g-3 text-center align-items-center">
        <div class="col-6 col-md-3">
            <div class="d-flex flex-column align-items-center">
                <div class="vx-ico mb-2" style="width:38px;height:38px;font-size:1.1rem;"><i class="bi bi-calendar2-plus"></i></div>
                <strong class="text-dark small">1. Book Visit</strong>
                <small class="text-muted" style="font-size: 11px;">Select child &amp; time slot</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="d-flex flex-column align-items-center">
                <div class="vx-ico mb-2" style="width:38px;height:38px;font-size:1.1rem;background-color:#FFF4DD;color:#8A5A00;"><i class="bi bi-shield-check"></i></div>
                <strong class="text-dark small">2. Admin Review</strong>
                <small class="text-muted" style="font-size: 11px;">Central authority verifies</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="d-flex flex-column align-items-center">
                <div class="vx-ico mb-2" style="width:38px;height:38px;font-size:1.1rem;background-color:#EAF5F6;color:#147D8A;"><i class="bi bi-hospital"></i></div>
                <strong class="text-dark small">3. Hospital Visit</strong>
                <small class="text-muted" style="font-size: 11px;">Vaccine administered</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="d-flex flex-column align-items-center">
                <div class="vx-ico mb-2" style="width:38px;height:38px;font-size:1.1rem;background-color:#E7F6EF;color:#0F7A4D;"><i class="bi bi-patch-check-fill"></i></div>
                <strong class="text-dark small">4. Certificate</strong>
                <small class="text-muted" style="font-size: 11px;">Digital record issued</small>
            </div>
        </div>
    </div>
</div>

<!-- Header & Actions -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Appointment History &amp; Live Tracker</h3>
        <p class="text-muted small mb-0">Track real-time progress, live multi-stage approval states, and reschedule when needed.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/parent/availability.php" class="btn btn-outline-teal btn-sm">
            <i class="bi bi-search-heart me-1"></i> Check Vaccine Stock
        </a>
        <a href="<?= BASE_URL ?>/parent/book.php" class="btn btn-teal btn-sm">
            <i class="bi bi-calendar2-plus me-1"></i> Book New Appointment
        </a>
    </div>
</div>

<!-- Appointments Table Card -->
<div class="vx-card p-0 mb-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table vx-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Child Profile</th>
                    <th>Vaccine</th>
                    <th>Hospital Center</th>
                    <th>Scheduled Date</th>
                    <th>Live Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($appointments_list)): ?>
                    <?php foreach ($appointments_list as $a): ?>
                        <tr>
                            <td>
                                <span class="badge badge-dark-neutral font-monospace">
                                    <?= htmlspecialchars($a['appointment_code']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($a['child_name']) ?></div>
                                <small class="text-muted">DOB: <?= date('d M Y', strtotime($a['dob'])) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-teal"><?= htmlspecialchars($a['vaccine_name']) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($a['hospital_name']) ?></div>
                                <small class="text-muted d-block"><?= htmlspecialchars($a['hospital_city']) ?></small>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($a['hospital_phone']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= date('d M Y', strtotime($a['appointment_date'])) ?></div>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($a['appointment_time'])) ?></small>
                            </td>
                            <td>
                                <?php
                                $badge = match($a['status']) {
                                    'confirmed' => 'badge-teal',
                                    'pending'   => 'badge-warning-soft',
                                    'completed' => 'badge-emerald',
                                    'cancelled' => 'badge-danger-soft',
                                    default     => 'badge-dark-neutral'
                                };
                                $status_labels = [
                                    'pending'   => 'Under Review',
                                    'confirmed' => 'Approved / Ready',
                                    'completed' => 'Vaccinated',
                                    'cancelled' => 'Cancelled',
                                ];
                                ?>
                                <span class="badge <?= $badge ?>">
                                    <?= $status_labels[$a['status']] ?? ucfirst($a['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <!-- Live Tracker Button -->
                                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-toggle="modal" data-bs-target="#trackModal<?= $a['id'] ?>" title="Live Tracker">
                                        <i class="bi bi-geo-alt"></i> Track
                                    </button>

                                    <!-- Reschedule Button (if pending or confirmed) -->
                                    <?php if (in_array($a['status'], ['pending', 'confirmed'])): ?>
                                        <button type="button" class="btn btn-outline-teal btn-sm" data-bs-toggle="modal" data-bs-target="#rescheduleModal<?= $a['id'] ?>" title="Reschedule Visit">
                                            <i class="bi bi-calendar-range"></i> Reschedule
                                        </button>
                                    <?php endif; ?>

                                    <!-- Cancel Button (if pending) -->
                                    <?php if ($a['status'] === 'pending'): ?>
                                        <form method="POST" onsubmit="return confirm('Cancel this appointment request?');" class="d-inline m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="cancel_id" value="<?= $a['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Cancel Appointment">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    <?php elseif ($a['status'] === 'completed'): ?>
                                        <a href="<?= BASE_URL ?>/parent/certificate.php?child_id=<?= $a['child_id'] ?>"
                                           class="btn btn-teal btn-sm" target="_blank" title="Download Certificate">
                                            <i class="bi bi-patch-check"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/parent/reviews.php?appointment_id=<?= $a['id'] ?>&hospital_id=<?= $a['hospital_id'] ?>"
                                           class="btn btn-outline-teal btn-sm" title="Rate & Review Experience">
                                            <i class="bi bi-star"></i> Review
                                        </a>
                                    <?php endif; ?>
                                </div>

                                <!-- ================= LIVE TRACKER MODAL ================= -->
                                <div class="modal fade text-start" id="trackModal<?= $a['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="vx-ico" style="width:34px;height:34px;font-size:1.1rem;"><i class="bi bi-geo-alt-fill"></i></div>
                                                    <h6 class="modal-title">Live Appointment Tracker: <?= htmlspecialchars($a['appointment_code']) ?></h6>
                                                </div>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="p-3 bg-light rounded-3 border mb-4">
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <small class="text-muted d-block" style="font-size:10px;">CHILD PATIENT</small>
                                                            <strong class="text-dark"><?= htmlspecialchars($a['child_name']) ?></strong>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted d-block" style="font-size:10px;">VACCINE DOSE</small>
                                                            <strong class="text-teal"><?= htmlspecialchars($a['vaccine_name']) ?></strong>
                                                        </div>
                                                        <div class="col-12 mt-2 pt-2 border-top">
                                                            <small class="text-muted d-block" style="font-size:10px;">HOSPITAL FACILITY</small>
                                                            <span class="text-dark fw-semibold"><?= htmlspecialchars($a['hospital_name']) ?></span> &middot; <?= htmlspecialchars($a['hospital_city']) ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- 4-Stage Stepper -->
                                                <div class="stepper-wrapper">
                                                    <!-- Stage 1: Submitted -->
                                                    <div class="d-flex gap-3 mb-3">
                                                        <div class="text-center">
                                                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width:28px;height:28px;font-size:12px;">
                                                                <i class="bi bi-check-lg"></i>
                                                            </div>
                                                            <div style="width:2px;height:30px;background:#10B981;margin:4px auto;"></div>
                                                        </div>
                                                        <div>
                                                            <strong class="text-dark small d-block">1. Booking Submitted</strong>
                                                            <small class="text-muted">Received on <?= date('d M Y, h:i A', strtotime($a['created_at'])) ?></small>
                                                        </div>
                                                    </div>

                                                    <!-- Stage 2: Under Review -->
                                                    <?php 
                                                    $is_stage2_done = in_array($a['status'], ['confirmed', 'completed']);
                                                    $is_stage2_active = ($a['status'] === 'pending');
                                                    ?>
                                                    <div class="d-flex gap-3 mb-3">
                                                        <div class="text-center">
                                                            <div class="rounded-circle <?= $is_stage2_done ? 'bg-success text-white' : ($is_stage2_active ? 'bg-warning text-dark' : 'bg-light text-muted border') ?> d-flex align-items-center justify-content-center" style="width:28px;height:28px;font-size:12px;">
                                                                <i class="bi <?= $is_stage2_done ? 'bi-check-lg' : ($is_stage2_active ? 'bi-hourglass-split' : 'bi-circle') ?>"></i>
                                                            </div>
                                                            <div style="width:2px;height:30px;background:<?= $is_stage2_done ? '#10B981' : '#CBD5E1' ?>;margin:4px auto;"></div>
                                                        </div>
                                                        <div>
                                                            <strong class="text-dark small d-block">2. Administrative Review</strong>
                                                            <?php if ($is_stage2_done): ?>
                                                                <small class="text-success">Verified and approved by Central Health Authority</small>
                                                            <?php elseif ($is_stage2_active): ?>
                                                                <small class="text-warning fw-semibold">Currently under review by clinical administrators</small>
                                                            <?php else: ?>
                                                                <small class="text-muted">Awaiting stage completion</small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>

                                                    <!-- Stage 3: Hospital Visit Ready -->
                                                    <?php 
                                                    $is_stage3_done = ($a['status'] === 'completed');
                                                    $is_stage3_active = ($a['status'] === 'confirmed');
                                                    ?>
                                                    <div class="d-flex gap-3 mb-3">
                                                        <div class="text-center">
                                                            <div class="rounded-circle <?= $is_stage3_done ? 'bg-success text-white' : ($is_stage3_active ? 'bg-primary text-white' : 'bg-light text-muted border') ?> d-flex align-items-center justify-content-center" style="width:28px;height:28px;font-size:12px;background-color: <?= $is_stage3_active ? 'var(--vx-teal) !important;' : '' ?>">
                                                                <i class="bi <?= $is_stage3_done ? 'bi-check-lg' : ($is_stage3_active ? 'bi-hospital' : 'bi-circle') ?>"></i>
                                                            </div>
                                                            <div style="width:2px;height:30px;background:<?= $is_stage3_done ? '#10B981' : '#CBD5E1' ?>;margin:4px auto;"></div>
                                                        </div>
                                                        <div>
                                                            <strong class="text-dark small d-block">3. Hospital Clinic Visit</strong>
                                                            <?php if ($is_stage3_done): ?>
                                                                <small class="text-success">Patient presented and clinical intake verified</small>
                                                            <?php elseif ($is_stage3_active): ?>
                                                                <small class="text-teal fw-semibold">Slot secured for <?= date('d M Y', strtotime($a['appointment_date'])) ?> at <?= date('h:i A', strtotime($a['appointment_time'])) ?></small>
                                                            <?php else: ?>
                                                                <small class="text-muted">Awaiting confirmation before clinic visit</small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>

                                                    <!-- Stage 4: Administered & Certified -->
                                                    <?php $is_stage4_done = ($a['status'] === 'completed'); ?>
                                                    <div class="d-flex gap-3">
                                                        <div class="text-center">
                                                            <div class="rounded-circle <?= $is_stage4_done ? 'bg-success text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center" style="width:28px;height:28px;font-size:12px;">
                                                                <i class="bi <?= $is_stage4_done ? 'bi-patch-check-fill' : 'bi-circle' ?>"></i>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <strong class="text-dark small d-block">4. Vaccination Administered &amp; Certified</strong>
                                                            <?php if ($is_stage4_done): ?>
                                                                <small class="text-success fw-bold">Dose administered! Digital certificate is issued.</small>
                                                            <?php elseif ($a['status'] === 'cancelled'): ?>
                                                                <small class="text-danger">Appointment was cancelled.</small>
                                                            <?php else: ?>
                                                                <small class="text-muted">Pending administration at the hospital.</small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- ================= RESCHEDULE MODAL ================= -->
                                <?php if (in_array($a['status'], ['pending', 'confirmed'])): ?>
                                <div class="modal fade text-start" id="rescheduleModal<?= $a['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST" action="">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="reschedule_id" value="<?= $a['id'] ?>">
                                                
                                                <div class="modal-header">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="vx-ico" style="width:34px;height:34px;font-size:1.1rem;"><i class="bi bi-calendar-range"></i></div>
                                                        <h6 class="modal-title">Reschedule Appointment</h6>
                                                    </div>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                
                                                <div class="modal-body">
                                                    <p class="small text-muted mb-3">
                                                        Reschedule <strong><?= htmlspecialchars($a['vaccine_name']) ?></strong> for <strong><?= htmlspecialchars($a['child_name']) ?></strong> at <strong><?= htmlspecialchars($a['hospital_name']) ?></strong>.
                                                    </p>

                                                    <div class="mb-3">
                                                        <label class="vx-label">New Appointment Date <span class="text-danger">*</span></label>
                                                        <input type="date" name="new_date" class="vx-input" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="vx-label">Preferred Time Slot <span class="text-danger">*</span></label>
                                                        <select name="new_time" class="vx-select" required>
                                                            <option value="09:00:00" <?= $a['appointment_time'] === '09:00:00' ? 'selected' : '' ?>>09:00 AM - 10:00 AM</option>
                                                            <option value="10:00:00" <?= $a['appointment_time'] === '10:00:00' ? 'selected' : '' ?>>10:00 AM - 11:00 AM</option>
                                                            <option value="11:00:00" <?= $a['appointment_time'] === '11:00:00' ? 'selected' : '' ?>>11:00 AM - 12:00 PM</option>
                                                            <option value="12:00:00" <?= $a['appointment_time'] === '12:00:00' ? 'selected' : '' ?>>12:00 PM - 01:00 PM</option>
                                                            <option value="14:00:00" <?= $a['appointment_time'] === '14:00:00' ? 'selected' : '' ?>>02:00 PM - 03:00 PM</option>
                                                            <option value="15:00:00" <?= $a['appointment_time'] === '15:00:00' ? 'selected' : '' ?>>03:00 PM - 04:00 PM</option>
                                                            <option value="16:00:00" <?= $a['appointment_time'] === '16:00:00' ? 'selected' : '' ?>>04:00 PM - 05:00 PM</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-teal btn-sm">
                                                        <i class="bi bi-check2 me-1"></i> Confirm Reschedule
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>

                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x fs-2 text-teal d-block mb-2"></i>
                            <div class="fw-bold text-dark mb-1">No Appointments Scheduled</div>
                            <p class="small text-muted mb-3">You haven't booked any immunization visits yet.</p>
                            <a href="<?= BASE_URL ?>/parent/book.php" class="btn btn-teal btn-sm">
                                <i class="bi bi-calendar2-plus me-1"></i> Book Your First Appointment
                            </a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Notifications Feed -->
<?php if ($notifications && $notifications->num_rows > 0): ?>
<div class="vx-card vx-static p-0 mb-4">
    <div class="d-flex justify-content-between align-items-center p-3 border-bottom bg-light">
        <div class="d-flex align-items-center gap-2">
            <div class="vx-ico" style="width:32px;height:32px;font-size:1rem;"><i class="bi bi-bell"></i></div>
            <span class="fw-bold text-dark">Recent Notifications</span>
            <?php if ($unread_count > 0): ?>
                <span class="badge bg-danger text-white"><?= $unread_count ?> unread</span>
            <?php endif; ?>
        </div>
        <?php if ($unread_count > 0): ?>
        <form method="POST" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" name="mark_all_read" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-check2-all me-1"></i> Mark all read
            </button>
        </form>
        <?php endif; ?>
    </div>
    <div style="max-height: 280px; overflow-y: auto;">
        <?php while ($n = $notifications->fetch_assoc()): ?>
        <div class="vx-notif align-items-start <?= !$n['is_read'] ? 'notif-unread' : '' ?>">
            <div class="mt-1">
                <?php if ($n['type'] === 'vaccination_done'): ?>
                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                <?php elseif ($n['type'] === 'appointment_confirmed'): ?>
                    <i class="bi bi-calendar-check-fill text-teal fs-5"></i>
                <?php elseif ($n['type'] === 'appointment_rejected'): ?>
                    <i class="bi bi-x-circle-fill text-danger fs-5"></i>
                <?php else: ?>
                    <i class="bi bi-info-circle-fill text-teal fs-5"></i>
                <?php endif; ?>
            </div>
            <div class="flex-grow-1">
                <div class="fw-bold text-dark small"><?= htmlspecialchars($n['subject']) ?></div>
                <div class="text-muted small mt-1"><?= $n['message'] ?></div>
                <div class="text-muted" style="font-size: 11px; margin-top: 4px;">
                    <i class="bi bi-clock me-1"></i><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?>
                </div>
            </div>
            <?php if (!$n['is_read']): ?>
            <div>
                <a href="?read_notif=<?= $n['id'] ?>" class="btn btn-sm btn-outline-teal py-0 px-2" style="font-size: 11px;" title="Mark as read">
                    <i class="bi bi-check"></i>
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
