<?php
/**
 * VAXIN Admin Panel — Master Layout Header
 * Clinical-grade administrative dashboard layout
 */
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

// Ensure user is authenticated as administrator
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    redirect('/admin/login.php');
}
check_role('admin');

$page_title = $page_title ?? 'Admin Dashboard — VAXIN';
$current_script = basename($_SERVER['PHP_SELF']);

// Sidebar dynamic notification & pending counters
$sidebar_pending_hospitals = 0;
$sidebar_pending_appointments = 0;
$sidebar_unread_notifs = 0;
$sidebar_pending_reviews = 0;

try {
    $res_h = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'hospital' AND status = 'pending_approval'");
    if ($res_h) { $sidebar_pending_hospitals = (int)($res_h->fetch_assoc()['c'] ?? 0); }
    
    $res_a = $conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status = 'pending'");
    if ($res_a) { $sidebar_pending_appointments = (int)($res_a->fetch_assoc()['c'] ?? 0); }
    
    $res_n = $conn->query("SELECT COUNT(*) AS c FROM notifications WHERE is_read = 0");
    if ($res_n) { $sidebar_unread_notifs = (int)($res_n->fetch_assoc()['c'] ?? 0); }

    $res_r = $conn->query("SELECT COUNT(*) AS c FROM reviews WHERE status = 'pending'");
    if ($res_r) { $sidebar_pending_reviews = (int)($res_r->fetch_assoc()['c'] ?? 0); }
} catch (Exception $e) {
    // Graceful fallback if database query encounters an issue
}

// Breadcrumb and page label mappings
$page_metadata = [
    'index.php'         => ['Dashboard', 'System Overview', 'bi-speedometer2'],
    'hospitals.php'     => ['Hospitals', 'Hospital Management', 'bi-hospital'],
    'vaccines.php'      => ['Vaccines', 'Vaccine Schedule', 'bi-capsule'],
    'appointments.php'  => ['Appointments', 'Appointment Registry', 'bi-calendar-check'],
    'parents.php'       => ['Parents & Users', 'Parent Accounts', 'bi-people'],
    'accounts.php'      => ['Account Management', 'Account Management', 'bi-person-plus'],
    'children.php'      => ['Children', 'Pediatric Directory', 'bi-person-heart'],
    'records.php'       => ['Vaccination Records', 'Immunization Registry', 'bi-clipboard2-pulse'],
    'certificates.php'  => ['Certificates', 'Certificate Management', 'bi-patch-check'],
    'certificate.php'   => ['Certificates', 'Vaccination Certificate', 'bi-file-earmark-check'],
    'reports.php'       => ['Reports', 'Reports & Analytics', 'bi-file-earmark-bar-graph'],
    'notifications.php' => ['Notifications', 'System Notifications', 'bi-bell'],
    'reviews.php'       => ['Reviews', 'Review Moderation', 'bi-chat-heart'],
];

$breadcrumb_category = $page_metadata[$current_script][0] ?? 'Admin';
$current_heading = $page_heading ?? ($page_metadata[$current_script][1] ?? 'Admin Panel');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom Scoped Stylesheet -->
    <link href="<?= BASE_URL ?>/assets/css/custom.css" rel="stylesheet">
    <!-- Admin Healthcare Design System -->
    <link href="<?= BASE_URL ?>/admin/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<div class="admin-shell">
    <!-- Mobile Backdrop -->
    <div class="admin-backdrop" id="adminBackdrop"></div>

    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar" id="adminSidebar">
        <!-- Brand Header -->
        <div class="admin-brand-section">
            <a href="<?= BASE_URL ?>/admin/index.php" class="admin-brand-link">
                <span class="admin-brand-icon">
                    <i class="bi bi-shield-plus"></i>
                </span>
                <div class="admin-brand-titles">
                    <span class="admin-brand-name">VAXIN<span class="admin-brand-dot">.</span></span>
                    <span class="admin-brand-tag">Central Health Authority</span>
                </div>
            </a>
        </div>

        <!-- Sidebar Navigation List -->
        <div class="admin-sidebar-scroll">
            <div class="admin-nav-group-title">MAIN MENU</div>
            <nav class="admin-nav">
                <a href="<?= BASE_URL ?>/admin/index.php" class="admin-nav-item <?= $current_script === 'index.php' ? 'active' : '' ?>">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/hospitals.php" class="admin-nav-item <?= $current_script === 'hospitals.php' ? 'active' : '' ?>">
                    <i class="bi bi-hospital"></i>
                    <span>Manage Hospitals</span>
                    <?php if ($sidebar_pending_hospitals > 0): ?>
                        <span class="admin-nav-badge warning"><?= $sidebar_pending_hospitals ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/admin/vaccines.php" class="admin-nav-item <?= $current_script === 'vaccines.php' ? 'active' : '' ?>">
                    <i class="bi bi-capsule"></i>
                    <span>Manage Vaccines</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/appointments.php" class="admin-nav-item <?= $current_script === 'appointments.php' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i>
                    <span>Manage Appointments</span>
                    <?php if ($sidebar_pending_appointments > 0): ?>
                        <span class="admin-nav-badge warning"><?= $sidebar_pending_appointments ?></span>
                    <?php endif; ?>
                </a>
            </nav>

            <div class="admin-nav-group-title">REGISTRY & RECORDS</div>
            <nav class="admin-nav">
                <a href="<?= BASE_URL ?>/admin/parents.php" class="admin-nav-item <?= $current_script === 'parents.php' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i>
                    <span>Parents & Users</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/accounts.php" class="admin-nav-item <?= $current_script === 'accounts.php' ? 'active' : '' ?>">
                    <i class="bi bi-person-plus"></i>
                    <span>Account Management</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/children.php" class="admin-nav-item <?= $current_script === 'children.php' ? 'active' : '' ?>">
                    <i class="bi bi-person-heart"></i>
                    <span>Manage Children</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/records.php" class="admin-nav-item <?= $current_script === 'records.php' ? 'active' : '' ?>">
                    <i class="bi bi-clipboard2-pulse"></i>
                    <span>Vaccination Records</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/certificates.php" class="admin-nav-item <?= in_array($current_script, ['certificates.php', 'certificate.php']) ? 'active' : '' ?>">
                    <i class="bi bi-patch-check"></i>
                    <span>Certificates</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/reports.php" class="admin-nav-item <?= $current_script === 'reports.php' ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span>Reports & Analytics</span>
                </a>
            </nav>

            <div class="admin-nav-group-title">COMMUNICATION</div>
            <nav class="admin-nav">
                <a href="<?= BASE_URL ?>/admin/reviews.php" class="admin-nav-item <?= $current_script === 'reviews.php' ? 'active' : '' ?>">
                    <i class="bi bi-chat-heart"></i>
                    <span>Review Moderation</span>
                    <?php if ($sidebar_pending_reviews > 0): ?>
                        <span class="admin-nav-badge warning"><?= $sidebar_pending_reviews ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/admin/notifications.php" class="admin-nav-item <?= $current_script === 'notifications.php' ? 'active' : '' ?>">
                    <i class="bi bi-bell"></i>
                    <span>Notifications</span>
                    <?php if ($sidebar_unread_notifs > 0): ?>
                        <span class="admin-nav-badge teal"><?= $sidebar_unread_notifs ?></span>
                    <?php endif; ?>
                </a>
            </nav>
        </div>

        <!-- Sidebar Footer -->
        <div class="admin-sidebar-footer">
            <div class="admin-sidebar-status-card">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="admin-live-dot"></span>
                    <span class="admin-status-text">EPI Infrastructure</span>
                </div>
                <small class="admin-system-label">WHO Protocol Standard</small>
            </div>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="admin-sidebar-logout" onclick="return confirm('Sign out of Central Admin?');">
                <i class="bi bi-box-arrow-right"></i>
                <span>Sign Out</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="admin-wrapper">
        <!-- Top Navigation Bar -->
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="admin-mobile-toggle d-lg-none" id="adminSidebarToggle" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div class="admin-breadcrumbs">
                    <div class="admin-crumb-trail">
                        <span>Admin</span>
                        <i class="bi bi-chevron-right admin-crumb-sep"></i>
                        <span class="admin-crumb-current"><?= htmlspecialchars($breadcrumb_category) ?></span>
                    </div>
                    <h1 class="admin-topbar-page-title"><?= htmlspecialchars($current_heading) ?></h1>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <!-- System Operational Status -->
                <div class="admin-status-pill d-none d-md-flex align-items-center">
                    <span class="admin-pulse-indicator"></span>
                    <span>System Online</span>
                </div>

                <!-- Notifications Button -->
                <a href="<?= BASE_URL ?>/admin/notifications.php" class="admin-icon-btn position-relative" title="System Notifications">
                    <i class="bi bi-bell"></i>
                    <?php if ($sidebar_unread_notifs > 0): ?>
                        <span class="admin-icon-badge"><?= $sidebar_unread_notifs ?></span>
                    <?php endif; ?>
                </a>

                <!-- User Dropdown -->
                <div class="dropdown">
                    <button class="admin-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="admin-avatar">AD</div>
                        <div class="admin-profile-meta d-none d-sm-block text-start">
                            <span class="admin-user-title"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin Authority') ?></span>
                            <span class="admin-role-badge">SUPER ADMIN</span>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end admin-dropdown shadow-sm">
                        <li class="admin-dropdown-header">
                            <div class="fw-bold text-dark">Central Administrator</div>
                            <small class="text-muted text-truncate d-block"><?= htmlspecialchars($_SESSION['user_email'] ?? 'admin@vaccine.com') ?></small>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item admin-dropdown-item" href="<?= BASE_URL ?>/admin/index.php">
                                <i class="bi bi-speedometer2 me-2 text-teal"></i> Dashboard
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item admin-dropdown-item" href="<?= BASE_URL ?>/admin/reports.php">
                                <i class="bi bi-graph-up me-2 text-teal"></i> Analytics
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item admin-dropdown-item" href="<?= BASE_URL ?>/admin/notifications.php">
                                <i class="bi bi-bell me-2 text-teal"></i> Notifications
                                <?php if ($sidebar_unread_notifs > 0): ?>
                                    <span class="badge badge-teal ms-auto"><?= $sidebar_unread_notifs ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item admin-dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php" onclick="return confirm('Sign out of Admin Panel?');">
                                <i class="bi bi-box-arrow-right me-2"></i> Sign Out
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Main Body Area -->
        <main class="admin-content">
            <?php display_flash(); ?>
