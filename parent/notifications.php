<?php
/**
 * VAXIN — Parent Portal: Notifications Center
 * Review appointment updates, clinical approvals, and vaccination alerts
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$user_id = $_SESSION['user_id'] ?? 0;

// Mark all as read on page visit
$mar = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$mar->bind_param("i", $user_id);
$mar->execute();

$notif_stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$notif_stmt->bind_param("i", $user_id);
$notif_stmt->execute();
$notifications = $notif_stmt->get_result();

$page_title = 'Notifications — VAXIN';
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Notifications &amp; Alerts</h3>
        <p class="text-muted small mb-0">Updates on your scheduled visits, administrative approvals, and certified records.</p>
    </div>
</div>

<div class="vx-card vx-static p-0 overflow-hidden">
    <?php if ($notifications && $notifications->num_rows > 0): ?>
        <?php while ($n = $notifications->fetch_assoc()): ?>
            <div class="vx-notif align-items-start">
                <div class="vx-ico flex-shrink-0" style="width: 44px; height: 44px;">
                    <?php if ($n['type'] === 'vaccination_done'): ?>
                        <i class="bi bi-patch-check-fill text-success fs-4"></i>
                    <?php elseif ($n['type'] === 'appointment_confirmed'): ?>
                        <i class="bi bi-calendar-check-fill text-teal fs-4"></i>
                    <?php elseif ($n['type'] === 'appointment_rejected'): ?>
                        <i class="bi bi-x-circle-fill text-danger fs-4"></i>
                    <?php else: ?>
                        <i class="bi bi-bell-fill text-teal fs-4"></i>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($n['subject']) ?></h6>
                        <span class="text-muted small">
                            <i class="bi bi-clock me-1"></i><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?>
                        </span>
                    </div>
                    <div class="text-muted small mt-1"><?= $n['message'] ?></div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-bell-slash fs-1 text-teal d-block mb-3"></i>
            <h5 class="fw-bold text-dark">No Notifications</h5>
            <p class="small text-muted mb-0">You're all caught up! New appointment updates and clinical notes will appear here.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
