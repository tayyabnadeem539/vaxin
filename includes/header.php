<?php
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/functions.php';

$page_title = $page_title ?? (APP_NAME . ' — ' . APP_TAGLINE);
$current_role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- VAXORA Black & Emerald Theme CSS -->
    <link href="<?= BASE_URL ?>/assets/css/custom.css" rel="stylesheet">

    <!-- fonts --> 

    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black&display=swap" rel="stylesheet">
</head>
<body>

<!-- Header Navigation -->
<nav class="navbar navbar-expand-lg vaxora-navbar sticky-top">
    <div class="container-fluid px-lg-5">
        <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>/">
            <div class="d-flex align-items-center justify-content-center me-2" style="width: 34px; height: 34px; border-radius: 8px; background-color: var(--green-bright);">
                <i class="bi bi-shield-plus text-dark fs-5"></i>
            </div>
            <div>
                <span class="fs-4 brand-gradient">VAXIN</span>
                <span class="brand-accent fs-4">.</span>
            </div>
        </a>

        <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <i class="bi bi-list fs-2 text-white"></i>
        </button>

        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <?php if ($current_role === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/admin/index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/admin/hospitals.php">Hospitals</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/admin/vaccines.php">Vaccines</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/admin/appointments.php">Appointments</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/admin/reports.php">Reports</a></li>
                <?php elseif ($current_role === 'hospital'): ?>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/hospital/index.php">Overview</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/hospital/appointments.php">Queue</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/hospital/stock.php">Inventory</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/hospital/profile.php">Facility Profile</a></li>
                <?php elseif ($current_role === 'parent'): ?>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/parent/index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/parent/children.php">My Children</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/parent/book.php">Book Vaccine</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/parent/my_appointments.php">Appointments</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/#platform">Why Vaxin</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/#schedule">Vaccine Matrix</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/#process">How it Works</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/#facilities">Centers</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/#insights">Insights</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-vaxora" href="<?= BASE_URL ?>/#faq">FAQ</a></li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-emerald dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle text-success"></i>
                            <?= htmlspecialchars($_SESSION['user_name'] ?? 'Account') ?>
                            <span class="badge badge-emerald text-uppercase"><?= htmlspecialchars($_SESSION['role'] ?? '') ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow" style="background: #141D17; border: 1px solid var(--border-subtle);">
                            <li><a class="dropdown-item text-white" href="<?= BASE_URL ?>/<?= $_SESSION['role'] ?>/index.php">Open Dashboard</a></li>
                            <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Log Out</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-emerald btn-sm px-3">
                        Sign In
                    </a>
                    <a href="<?= BASE_URL ?>/auth/register_parent.php" class="btn btn-emerald btn-sm px-3">
                        Parent Registration
                    </a>
                    <a href="<?= BASE_URL ?>/auth/register_hospital.php" class="btn btn-emerald-dark btn-sm px-3">
                        Hospital Partner
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid px-lg-5 pt-3">
    <?php display_flash(); ?>
</div>
