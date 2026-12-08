<?php
/**
 * VAXIN — Hospital Management Portal Header & Navigation
 * Scoped layout for accredited hospital facilities and clinics
 */
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/../includes/functions.php';

$page_title      = $page_title ?? ('Hospital Portal — VAXIN');
$hosp_user_id    = $_SESSION['user_id'] ?? 0;
$hosp_id         = $_SESSION['hospital_id'] ?? 0;
$hosp_name       = $_SESSION['user_name'] ?? 'Healthcare Facility';
$hosp_initial    = strtoupper(substr(trim($hosp_name) ?: 'H', 0, 1));

// Unread alerts count
$unread_count    = $unread_count ?? get_unread_count($conn, $hosp_user_id);

// Confirmed queue count for badge
$cq_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM appointments WHERE hospital_id = ? AND status = 'confirmed'");
$cq_stmt->bind_param("i", $hosp_id);
$cq_stmt->execute();
$queue_count = $cq_stmt->get_result()->fetch_assoc()['c'] ?? 0;
$cq_stmt->close();

$hosp_current = basename($_SERVER['PHP_SELF']);
if ($hosp_current === 'vaccinate.php') { $hosp_current = 'appointments.php'; }

$hosp_nav = [
    'index.php'         => ['bi-grid-1x2-fill',    'Dashboard',         0],
    'appointments.php'  => ['bi-calendar-check',   'Patient Queue',     $queue_count],
    'stock.php'         => ['bi-boxes',            'Vaccine Inventory', 0],
    'records.php'       => ['bi-patch-check-fill', 'Clinical Records',  0],
    'notifications.php' => ['bi-bell-fill',        'Notifications',     $unread_count],
    'profile.php'       => ['bi-building',         'Facility Profile',  0],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Hospital Panel Design System -->
    <link href="<?= BASE_URL ?>/assets/css/hospital.css" rel="stylesheet">
</head>
<body class="hosp-body">

<div class="hosp-overlay" id="hospOverlay"></div>

<!-- Sidebar Navigation -->
<aside class="hosp-sidebar" id="hospSidebar">
    <!-- Brand Header -->
    <a class="hosp-brand" href="<?= BASE_URL ?>/hospital/index.php">
        <span class="hosp-brand-mark"><i class="bi bi-hospital"></i></span>
        <div class="hosp-brand-info">
            <span class="hosp-brand-title">VAXIN<span>.</span></span>
            <span class="hosp-brand-sub">Clinical Provider</span>
        </div>
    </a>

    <!-- Navigation Menu -->
    <div class="hosp-nav-label">Facility Operations</div>
    <nav class="hosp-nav">
        <?php foreach ($hosp_nav as $file => [$icon, $label, $badge_count]): ?>
            <a href="<?= BASE_URL ?>/hospital/<?= $file ?>" class="hosp-nav-item<?= $hosp_current === $file ? ' active' : '' ?>">
                <i class="bi <?= $icon ?>"></i>
                <span><?= $label ?></span>
                <?php if ($badge_count > 0): ?>
                    <span class="hosp-nav-badge"><?= (int)$badge_count ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Sidebar Footer -->
    <div class="hosp-sidebar-foot">
        <div class="hosp-side-card">
            <div class="hosp-side-card-icon"><i class="bi bi-shield-check"></i></div>
            <div class="hosp-side-card-text">
                <strong>Cold-Chain Verified</strong>
                <small>National immunization network compliance active.</small>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="hosp-nav-item hosp-logout">
            <i class="bi bi-box-arrow-right"></i>
            <span>Log Out</span>
        </a>
    </div>
</aside>

<!-- Main Shell -->
<div class="hosp-shell">
    <!-- Topbar Navigation -->
    <header class="hosp-topbar">
        <button class="hosp-icon-btn d-lg-none" id="hospMenuBtn" type="button" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>

        <div class="hosp-topbar-title-block">
            <h1 class="hosp-topbar-title"><?= htmlspecialchars(explode(' — ', $page_title)[0]) ?></h1>
            <span class="hosp-topbar-sub"><?= htmlspecialchars($hosp_name) ?> &middot; Accredited Vaccination Center</span>
        </div>

        <div class="hosp-topbar-actions">
            <!-- Queue Quick Status Pill -->
            <a href="<?= BASE_URL ?>/hospital/appointments.php" class="badge badge-teal text-decoration-none d-none d-sm-inline-flex align-items-center gap-1 py-2 px-3">
                <i class="bi bi-calendar-check"></i>
                <span>Queue: <strong><?= (int)$queue_count ?></strong> Awaiting</span>
            </a>

            <!-- Notifications Icon -->
            <a href="<?= BASE_URL ?>/hospital/notifications.php" class="hosp-icon-btn" aria-label="Notifications" title="Notifications">
                <i class="bi bi-bell"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="hosp-dot"><?= (int)$unread_count ?></span>
                <?php endif; ?>
            </a>

            <!-- User Dropdown -->
            <div class="dropdown">
                <button class="hosp-user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="hosp-avatar"><?= htmlspecialchars($hosp_initial) ?></span>
                    <div class="hosp-user-details d-none d-md-flex">
                        <span class="hosp-user-name"><?= htmlspecialchars($hosp_name) ?></span>
                        <span class="hosp-user-role">Accredited Facility</span>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end hosp-dropdown">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-bold text-dark small"><?= htmlspecialchars($hosp_name) ?></div>
                        <div class="text-muted" style="font-size: 11px;">Hospital Account</div>
                    </li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/hospital/index.php"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/hospital/appointments.php"><i class="bi bi-calendar-check"></i> Patient Queue</a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/hospital/stock.php"><i class="bi bi-boxes"></i> Vaccine Inventory</a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/hospital/profile.php"><i class="bi bi-building"></i> Facility Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
                </ul>
            </div>
        </div>
    </header>

    <main class="hosp-main">
        <?php display_flash(); ?>
