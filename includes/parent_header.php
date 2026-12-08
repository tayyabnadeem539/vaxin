<?php
// Parent Panel layout (header + sidebar + topbar). Parent pages only.
// Admin / Hospital panels keep using their own headers untouched.
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/functions.php';

$page_title   = $page_title ?? (APP_NAME . ' — Parent Portal');
$vx_user_id   = $_SESSION['user_id'] ?? 0;
$vx_name      = $_SESSION['user_name'] ?? 'Parent';
$vx_initial   = strtoupper(substr(trim($vx_name) ?: 'P', 0, 1));
$unread_count = $unread_count ?? get_unread_count($conn, $vx_user_id);

$vx_current = basename($_SERVER['PHP_SELF']);
if (in_array($vx_current, ['schedule.php', 'journey.php', 'milestones.php', 'qr_card.php', 'emergency_card.php'])) {
    $vx_current = 'children.php';
}
if (in_array($vx_current, ['track.php', 'reschedule.php'])) {
    $vx_current = 'my_appointments.php';
}

$vx_nav = [
    'index.php'           => ['bi-grid-1x2-fill',  'Dashboard'],
    'children.php'        => ['bi-person-heart',   'My Children'],
    'nearby.php'          => ['bi-geo-alt-fill',   'Nearby Hospitals'],
    'book.php'            => ['bi-calendar2-plus', 'Book Vaccine'],
    'availability.php'    => ['bi-search-heart',   'Vaccine Stock'],
    'my_appointments.php' => ['bi-clock-history',  'Appointments'],
    'reviews.php'         => ['bi-star-half',      'Feedback & Reviews'],
    'assistant.php'       => ['bi-robot',          'AI Assistant'],
    'downloads.php'       => ['bi-download',       'Download Center'],
    'family_sharing.php'  => ['bi-people',         'Family Sharing'],
    'notifications.php'   => ['bi-bell-fill',      'Notifications'],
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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Parent Portal Design System -->
    <link href="<?= BASE_URL ?>/assets/css/parent.css" rel="stylesheet">
</head>
<body class="vx-parent">

<div class="vx-overlay" id="vxOverlay"></div>

<!-- Sidebar Navigation -->
<aside class="vx-sidebar" id="vxSidebar">
    <!-- Brand Header -->
    <a class="vx-brand" href="<?= BASE_URL ?>../index.php">
        <span class="vx-brand-mark"><i class="bi bi-shield-plus"></i></span>
        <div class="vx-brand-info">
            <span class="vx-brand-title">VAXIN<span>.</span></span>
            <span class="vx-brand-sub">Parent Care Portal</span>
        </div>
    </a>

    <!-- Navigation Menu -->
    <div class="vx-nav-label">Navigation</div>
    <nav class="vx-nav">
        <?php foreach ($vx_nav as $file => [$icon, $label]): ?>
            <a href="<?= BASE_URL ?>/parent/<?= $file ?>" class="vx-nav-item<?= $vx_current === $file ? ' active' : '' ?>">
                <i class="bi <?= $icon ?>"></i>
                <span><?= $label ?></span>
                <?php if ($file === 'notifications.php' && $unread_count > 0): ?>
                    <span class="vx-nav-badge"><?= (int)$unread_count ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Sidebar Footer -->
    <div class="vx-sidebar-foot">
        <div class="vx-side-card">
            <div class="vx-side-card-icon"><i class="bi bi-patch-check-fill"></i></div>
            <div class="vx-side-card-text">
                <strong>Certified Records</strong>
                <small>WHO-EPI compliant vaccination schedule tracking.</small>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="vx-nav-item vx-logout">
            <i class="bi bi-box-arrow-right"></i>
            <span>Log Out</span>
        </a>
    </div>
</aside>

<!-- Main Shell -->
<div class="vx-shell">
    <!-- Topbar Navigation -->
    <header class="vx-topbar">
        <button class="vx-icon-btn d-lg-none" id="vxMenuBtn" type="button" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>

        <div class="vx-topbar-title-block">
            <h1 class="vx-topbar-title"><?= htmlspecialchars(explode(' — ', $page_title)[0]) ?></h1>
            <span class="vx-topbar-sub">Childhood Immunization Oversight</span>
        </div>

        <div class="vx-topbar-actions">
            <!-- Notifications Icon -->
            <a href="<?= BASE_URL ?>/parent/notifications.php" class="vx-icon-btn" aria-label="Notifications" title="Notifications">
                <i class="bi bi-bell"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="vx-dot"><?= (int)$unread_count ?></span>
                <?php endif; ?>
            </a>

            <!-- User Dropdown -->
            <div class="dropdown">
                <button class="vx-user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="vx-avatar"><?= htmlspecialchars($vx_initial) ?></span>
                    <div class="vx-user-details d-none d-md-flex">
                        <span class="vx-user-name"><?= htmlspecialchars($vx_name) ?></span>
                        <span class="vx-user-role">Parent / Guardian</span>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end vx-dropdown">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-bold text-dark small"><?= htmlspecialchars($vx_name) ?></div>
                        <div class="text-muted" style="font-size: 11px;">Parent Account</div>
                    </li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/parent/index.php"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/parent/children.php"><i class="bi bi-person-heart"></i> My Children</a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/parent/availability.php"><i class="bi bi-search-heart"></i> Vaccine Stock</a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/parent/my_appointments.php"><i class="bi bi-calendar-check"></i> Appointments</a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/parent/downloads.php"><i class="bi bi-download"></i> Download Center</a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/parent/family_sharing.php"><i class="bi bi-people"></i> Family Sharing</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
                </ul>
            </div>
        </div>
    </header>

    <main class="vx-main">
        <?php display_flash(); ?>
