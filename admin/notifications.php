<?php
/**
 * VAXIN Admin Panel — System Notifications Center
 * View platform dispatch logs, parent notifications and clinical alerts
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

// Handle Mark All Read
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all_read') {
        $conn->query("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
        set_flash('success', 'All system notifications marked as acknowledged.');
        redirect('/admin/notifications.php');
    }
}

$filter_type = clean_input($_GET['type'] ?? '');

$query = "
    SELECT n.*, u.email AS recipient_email, u.role AS recipient_role
    FROM notifications n
    LEFT JOIN users u ON n.user_id = u.id
    WHERE 1=1
";
$types = "";
$params = [];

if (!empty($filter_type)) {
    $query .= " AND n.type = ?";
    $types .= "s";
    $params[] = $filter_type;
}

$query .= " ORDER BY n.created_at DESC LIMIT 60";

$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$notifications = $stmt->get_result();

// Summary Metrics
$total_notifs = (int)($conn->query("SELECT COUNT(*) AS c FROM notifications")->fetch_assoc()['c'] ?? 0);
$unread_notifs = (int)($conn->query("SELECT COUNT(*) AS c FROM notifications WHERE is_read = 0")->fetch_assoc()['c'] ?? 0);
$done_notifs   = (int)($conn->query("SELECT COUNT(*) AS c FROM notifications WHERE type = 'vaccination_done'")->fetch_assoc()['c'] ?? 0);

$page_title = 'System Notifications — VAXIN Central Admin';
$page_heading = 'System Notifications';
require_once __DIR__ . '/header.php';
?>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Notifications</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-bell"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_notifs) ?></h3>
            <div class="admin-stat-subtext">Cumulative system dispatches</div>
        </div>
    </div>

    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Unread Alerts</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-bell-fill"></i>
                </div>
            </div>
            <h3 class="admin-stat-value <?= $unread_notifs > 0 ? 'text-warning' : '' ?>"><?= number_format($unread_notifs) ?></h3>
            <div class="admin-stat-subtext">Awaiting acknowledgement</div>
        </div>
    </div>

    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Clinical Completions</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-patch-check"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($done_notifs) ?></h3>
            <div class="admin-stat-subtext text-success">Vaccination verified alerts</div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="admin-card p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/admin/notifications.php" class="btn btn-sm <?= empty($filter_type) ? 'btn-teal' : 'btn-outline-teal' ?>">
                All Dispatches
            </a>
            <a href="<?= BASE_URL ?>/admin/notifications.php?type=appointment_confirmed" class="btn btn-sm <?= $filter_type === 'appointment_confirmed' ? 'btn-teal' : 'btn-outline-teal' ?>">
                Confirmed
            </a>
            <a href="<?= BASE_URL ?>/admin/notifications.php?type=vaccination_done" class="btn btn-sm <?= $filter_type === 'vaccination_done' ? 'btn-teal' : 'btn-outline-teal' ?>">
                Vaccinations
            </a>
            <a href="<?= BASE_URL ?>/admin/notifications.php?type=appointment_rejected" class="btn btn-sm <?= $filter_type === 'appointment_rejected' ? 'btn-teal' : 'btn-outline-teal' ?>">
                Declined
            </a>
        </div>

        <?php if ($unread_notifs > 0): ?>
            <form method="POST" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" name="action" value="mark_all_read" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-check2-all me-1"></i> Mark All as Acknowledged
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Notifications List Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">Notification Dispatch Log</h6>
            <small class="text-muted">In-app notifications and email dispatch records.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $notifications ? $notifications->num_rows : 0 ?> Recent Events</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th style="width: 50px;">Type</th>
                    <th>Subject &amp; Message</th>
                    <th>Recipient</th>
                    <th>Status</th>
                    <th class="text-end">Date &amp; Time</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($notifications && $notifications->num_rows > 0): ?>
                    <?php while ($n = $notifications->fetch_assoc()): ?>
                        <tr <?= $n['is_read'] == 0 ? 'class="table-warning-row"' : '' ?>>
                            <td class="text-center">
                                <?php if ($n['type'] === 'vaccination_done'): ?>
                                    <div class="admin-stat-icon-box" style="width: 34px; height: 34px; font-size: 1rem; background-color: var(--adm-success-bg) !important; color: var(--adm-success-text) !important;">
                                        <i class="bi bi-check2-circle"></i>
                                    </div>
                                <?php elseif ($n['type'] === 'appointment_confirmed'): ?>
                                    <div class="admin-stat-icon-box" style="width: 34px; height: 34px; font-size: 1rem;">
                                        <i class="bi bi-calendar-check"></i>
                                    </div>
                                <?php elseif ($n['type'] === 'appointment_rejected'): ?>
                                    <div class="admin-stat-icon-box" style="width: 34px; height: 34px; font-size: 1rem; background-color: var(--adm-danger-bg) !important; color: var(--adm-danger-text) !important;">
                                        <i class="bi bi-x-circle"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="admin-stat-icon-box" style="width: 34px; height: 34px; font-size: 1rem;">
                                        <i class="bi bi-info-circle"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($n['subject']) ?></div>
                                <div class="small text-secondary mt-1" style="max-width: 520px; line-height: 1.4;">
                                    <?= strip_tags($n['message'], '<strong><em><br>') ?>
                                </div>
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark"><?= htmlspecialchars($n['recipient_email'] ?? 'User #' . $n['user_id']) ?></div>
                                <span class="badge badge-dark-neutral text-uppercase" style="font-size: 0.65rem;">
                                    <?= htmlspecialchars($n['recipient_role'] ?? 'System') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($n['is_read'] == 0): ?>
                                    <span class="badge badge-warning-soft">Unread</span>
                                <?php else: ?>
                                    <span class="badge badge-dark-neutral">Acknowledged</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="small fw-semibold text-dark"><?= date('d M Y', strtotime($n['created_at'])) ?></div>
                                <small class="text-muted"><?= date('h:i A', strtotime($n['created_at'])) ?></small>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-bell-slash fs-1 d-block mb-2 text-muted"></i>
                            No notifications logged in this view.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
