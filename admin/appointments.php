<?php
/**
 * VAXIN Admin Panel — Appointment Registry
 * Review, verify and confirm patient vaccination booking requests
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

// Admin Appointment Actions: approve / reject (Strictly Preserved Backend Logic)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $apt_id = (int)($_POST['appointment_id'] ?? 0);
    $admin_note = clean_input($_POST['admin_note'] ?? '');

    if ($apt_id > 0 && in_array($action, ['approve', 'reject'])) {
        // Load appointment + parent user info for notification
        $info = $conn->prepare("
            SELECT a.appointment_code, a.child_id, a.vaccine_id, a.appointment_date, a.appointment_time,
                   c.full_name AS child_name,
                   p.full_name AS parent_name, p.user_id AS parent_user_id,
                   u.email AS parent_email,
                   v.vaccine_name,
                   h.hospital_name
            FROM appointments a
            JOIN children c ON a.child_id = c.id
            JOIN parents p ON c.parent_id = p.id
            JOIN users u ON p.user_id = u.id
            JOIN vaccines v ON a.vaccine_id = v.id
            JOIN hospitals h ON a.hospital_id = h.id
            WHERE a.id = ?
        ");
        $info->bind_param("i", $apt_id);
        $info->execute();
        $apt = $info->get_result()->fetch_assoc();
        $info->close();

        if ($apt) {
            require_once __DIR__ . '/../config/mail.php';
            require_once __DIR__ . '/../includes/mail_templates.php';

            if ($action === 'approve') {
                $upd = $conn->prepare("UPDATE appointments SET status = 'confirmed', admin_note = ? WHERE id = ? AND status = 'pending'");
                $upd->bind_param("si", $admin_note, $apt_id);
                $upd->execute();
                $was_updated = ($upd->affected_rows > 0);
                $upd->close();

                // Notify parent via In-App Notification
                $subject = "Your VAXIN Vaccination Request Has Been Approved!";
                $msg = "Good news! Your child's vaccination request for <strong>{$apt['child_name']}</strong> ({$apt['vaccine_name']}) at <strong>{$apt['hospital_name']}</strong> has been <strong>successfully approved</strong> by VAXIN Central Authority and forwarded to the hospital.";
                if (!empty($admin_note)) $msg .= "<br><em>Admin note: {$admin_note}</em>";
                send_notification($conn, $apt['parent_user_id'], 'appointment_confirmed', $subject, $msg);

                // Send Email Notification with Anti-duplicate Protection
                $email_status_msg = '';
                if ($was_updated || !is_email_already_sent($conn, $apt_id, 'admin_approval')) {
                    $email_payload = [
                        'guardian_name'    => $apt['parent_name'],
                        'child_name'       => $apt['child_name'],
                        'vaccine_name'     => $apt['vaccine_name'],
                        'appointment_date' => $apt['appointment_date'],
                        'appointment_time' => $apt['appointment_time'],
                        'hospital_name'    => $apt['hospital_name'],
                        'appointment_code' => $apt['appointment_code'],
                        'admin_note'       => $admin_note
                    ];
                    $tpl = build_admin_approval_email($email_payload);
                    $mail_res = send_vaxin_email(
                        $conn,
                        $apt['parent_email'],
                        $apt['parent_name'],
                        $tpl['subject'],
                        $tpl['html'],
                        $tpl['text'],
                        $apt_id,
                        'admin_approval'
                    );

                    if ($mail_res['success']) {
                        $email_status_msg = " Confirmation email sent to {$apt['parent_email']}.";
                    } else {
                        $email_status_msg = " (Note: Email dispatch notice: " . htmlspecialchars($mail_res['message']) . ")";
                    }
                }

                set_flash('success', "Appointment #{$apt['appointment_code']} approved and forwarded to hospital.{$email_status_msg}");
            } else {
                // reject
                $upd = $conn->prepare("UPDATE appointments SET status = 'cancelled', admin_note = ? WHERE id = ? AND status = 'pending'");
                $upd->bind_param("si", $admin_note, $apt_id);
                $upd->execute();
                $upd->close();

                $subject = "Appointment Declined — {$apt['appointment_code']}";
                $msg = "We regret to inform you that your vaccination appointment for <strong>{$apt['child_name']}</strong> ({$apt['vaccine_name']}) could not be confirmed at this time.";
                if (!empty($admin_note)) $msg .= "<br><em>Reason: {$admin_note}</em>";
                $msg .= " Please re-book or contact hospital support.";
                send_notification($conn, $apt['parent_user_id'], 'appointment_rejected', $subject, $msg);

                $html_email = "
                <div style='font-family:sans-serif;max-width:600px;margin:auto;border:1px solid #B42323;border-radius:8px;overflow:hidden'>
                  <div style='background:#172238;color:#F87171;padding:20px 24px;font-size:20px;font-weight:bold'>VAXIN — Appointment Update</div>
                  <div style='padding:24px;background:#fff;color:#172238'>
                    <p>Dear <strong>{$apt['parent_name']}</strong>,</p>
                    <p>Unfortunately, your appointment for <strong>{$apt['child_name']}</strong> ({$apt['vaccine_name']}) could not be confirmed at this time.</p>
                    " . (!empty($admin_note) ? "<p><strong>Reason:</strong> {$admin_note}</p>" : "") . "
                    <p>Please log in and book a new appointment at a suitable time.</p>
                    <p style='color:#687589;font-size:12px'>VAXIN — National Immunization Platform</p>
                  </div>
                </div>";
                send_email_notification($apt['parent_email'], $subject, $html_email);

                set_flash('warning', "Appointment #{$apt['appointment_code']} declined and cancelled. Parent notified.");
            }
        }
    }
    redirect('/admin/appointments.php');
}

$filter_status   = clean_input($_GET['status'] ?? '');
$filter_hospital = (int)($_GET['hospital_id'] ?? 0);
$filter_search   = clean_input($_GET['search'] ?? '');

$query = "
    SELECT a.*, c.full_name AS child_name, c.dob,
           p.full_name AS parent_name, p.phone AS parent_phone,
           h.hospital_name, h.city AS hospital_city,
           v.vaccine_name
    FROM appointments a
    JOIN children c ON a.child_id = c.id
    JOIN parents p ON c.parent_id = p.id
    JOIN hospitals h ON a.hospital_id = h.id
    JOIN vaccines v ON a.vaccine_id = v.id
    WHERE 1=1
";
$types  = "";
$params = [];

if (!empty($filter_status)) {
    $query  .= " AND a.status = ?";
    $types  .= "s";
    $params[] = $filter_status;
}
if ($filter_hospital > 0) {
    $query  .= " AND a.hospital_id = ?";
    $types  .= "i";
    $params[] = $filter_hospital;
}
if (!empty($filter_search)) {
    $query .= " AND (a.appointment_code LIKE ? OR c.full_name LIKE ? OR p.full_name LIKE ?)";
    $types .= "sss";
    $st = "%" . $filter_search . "%";
    $params[] = $st;
    $params[] = $st;
    $params[] = $st;
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$appointments = $stmt->get_result();

// Pending count for badge
$pending_count = (int)($conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE status = 'pending'")->fetch_assoc()['cnt'] ?? 0);
$confirmed_count = (int)($conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE status = 'confirmed'")->fetch_assoc()['cnt'] ?? 0);
$completed_count = (int)($conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE status = 'completed'")->fetch_assoc()['cnt'] ?? 0);
$cancelled_count = (int)($conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE status = 'cancelled'")->fetch_assoc()['cnt'] ?? 0);
$total_count = (int)($conn->query("SELECT COUNT(*) AS cnt FROM appointments")->fetch_assoc()['cnt'] ?? 0);

$hospitals_list = $conn->query("SELECT id, hospital_name FROM hospitals ORDER BY hospital_name ASC");

$page_title = 'Appointment Registry — VAXIN Central Admin';
$page_heading = 'Appointment Registry';
require_once __DIR__ . '/header.php';
?>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Bookings</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-calendar-event"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_count) ?></h3>
            <div class="admin-stat-subtext">All time registrations</div>
        </div>
    </div>

    <div class="col-xl col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Pending Review</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-clock-history"></i>
                </div>
            </div>
            <h3 class="admin-stat-value text-warning"><?= number_format($pending_count) ?></h3>
            <div class="admin-stat-subtext <?= $pending_count > 0 ? 'text-warning' : 'text-muted' ?>">
                Awaiting admin confirmation
            </div>
        </div>
    </div>

    <div class="col-xl col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Confirmed</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-calendar-check"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($confirmed_count) ?></h3>
            <div class="admin-stat-subtext teal">Authorized for hospital visit</div>
        </div>
    </div>

    <div class="col-xl col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Administered</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-check2-all"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($completed_count) ?></h3>
            <div class="admin-stat-subtext text-success">Vaccination completed</div>
        </div>
    </div>

    <div class="col-xl col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Cancelled</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-x-circle"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($cancelled_count) ?></h3>
            <div class="admin-stat-subtext text-muted">Declined or retracted</div>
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
                <input type="text" name="search" class="form-control admin-input border-start-0" placeholder="Search reference code, child or parent..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="hospital_id" class="form-select admin-select">
                <option value="0">All Facilities</option>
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
            <select name="status" class="form-select admin-select">
                <option value="">All Statuses</option>
                <option value="pending"   <?= $filter_status === 'pending'    ? 'selected' : '' ?>>Pending Review</option>
                <option value="confirmed" <?= $filter_status === 'confirmed'  ? 'selected' : '' ?>>Confirmed</option>
                <option value="completed" <?= $filter_status === 'completed'  ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled" <?= $filter_status === 'cancelled'  ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-teal w-100">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
        </div>
        <div class="col-md-1">
            <a href="<?= BASE_URL ?>/admin/appointments.php" class="btn btn-outline-teal w-100" title="Reset Filters">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Appointments Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">Booked Appointment Queue</h6>
            <small class="text-muted">Review patient bookings, approve slots, and verify hospital queue status.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $appointments ? $appointments->num_rows : 0 ?> Records Listed</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th>Ref Code</th>
                    <th>Child Patient</th>
                    <th>Guardian & Contact</th>
                    <th>Healthcare Center</th>
                    <th>Vaccine Target</th>
                    <th>Scheduled Date</th>
                    <th>Status</th>
                    <th class="text-end">Administrative Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($appointments && $appointments->num_rows > 0): ?>
                    <?php while ($a = $appointments->fetch_assoc()): ?>
                        <tr <?= $a['status'] === 'pending' ? 'class="table-warning-row"' : '' ?>>
                            <td>
                                <span class="badge badge-dark-neutral font-monospace"><?= htmlspecialchars($a['appointment_code']) ?></span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($a['child_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-calendar3 me-1"></i>DOB: <?= date('d M Y', strtotime($a['dob'])) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($a['parent_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($a['parent_phone']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($a['hospital_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($a['hospital_city']) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-teal"><?= htmlspecialchars($a['vaccine_name']) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= date('d M Y', strtotime($a['appointment_date'])) ?></div>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($a['appointment_time'])) ?></small>
                            </td>
                            <td>
                                <?php
                                $badge = match($a['status']) {
                                    'confirmed' => 'badge-success-soft',
                                    'pending'   => 'badge-warning-soft',
                                    'completed' => 'badge-success-soft',
                                    'cancelled' => 'badge-danger-soft',
                                    default     => 'badge-dark-neutral'
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= ucfirst($a['status']) ?></span>
                                <?php if (!empty($a['admin_note'])): ?>
                                    <div class="small text-muted mt-1" style="max-width: 180px; font-size: 0.75rem;">
                                        <i class="bi bi-chat-left-text me-1 text-teal"></i><?= htmlspecialchars($a['admin_note']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($a['status'] === 'pending'): ?>
                                    <button type="button"
                                        class="btn btn-teal btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#approveModal"
                                        data-aptid="<?= $a['id'] ?>"
                                        data-code="<?= htmlspecialchars($a['appointment_code']) ?>"
                                        data-child="<?= htmlspecialchars($a['child_name']) ?>"
                                        data-vaccine="<?= htmlspecialchars($a['vaccine_name']) ?>">
                                        <i class="bi bi-check-circle me-1"></i> Review
                                    </button>
                                <?php elseif ($a['status'] === 'confirmed'): ?>
                                    <span class="badge badge-success-soft">
                                        <i class="bi bi-check2"></i> Confirmed
                                    </span>
                                <?php elseif ($a['status'] === 'completed'): ?>
                                    <span class="badge badge-success-soft">
                                        <i class="bi bi-check2-all"></i> Completed
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-danger-soft">
                                        <i class="bi bi-x"></i> Cancelled
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-check fs-1 d-block mb-2 text-muted"></i>
                            No appointment records matching the current filters.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Approve/Reject Review Modal (Strictly Preserving Modal IDs and JS Targets) -->
<div class="modal fade admin-modal" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-heading fw-bold" id="approveModalLabel">Clinical Appointment Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="appointment_id" id="modal_apt_id">
                <div class="modal-body">
                    <div class="modal-summary p-3 mb-3">
                        <div class="text-muted small mb-1">Appointment Reference</div>
                        <div class="fw-bold font-monospace fs-5 text-dark" id="modal_code"></div>
                        <div class="small text-secondary mt-1" id="modal_detail"></div>
                    </div>
                    <div class="mb-3">
                        <label class="admin-label">Administrative Note (optional — dispatched to parent)</label>
                        <textarea name="admin_note" class="form-control admin-input" rows="3" placeholder="e.g. Booking confirmed. Please ensure the child's immunization card is brought to the facility."></textarea>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <button type="submit" name="action" value="reject" class="btn btn-outline-danger btn-sm"
                        onclick="return confirm('Decline and cancel this appointment request? Parent will be informed.');">
                        <i class="bi bi-x-circle me-1"></i> Decline Request
                    </button>
                    <button type="submit" name="action" value="approve" class="btn btn-teal btn-sm">
                        <i class="bi bi-check-circle-fill me-1"></i> Approve &amp; Confirm
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('approveModal').addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    document.getElementById('modal_apt_id').value  = btn.dataset.aptid;
    document.getElementById('modal_code').textContent   = btn.dataset.code;
    document.getElementById('modal_detail').textContent = btn.dataset.child + ' — ' + btn.dataset.vaccine;
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
