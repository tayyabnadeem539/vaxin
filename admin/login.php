<?php
/**
 * VAXIN — Central Administrator Sign In
 * Interactive Doctor Character with Cursor Tracking & Floating Microorganism Theme
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already authenticated as administrator
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
    redirect('/admin/index.php');
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both your administrative email and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if ($user['role'] !== 'admin') {
                $error = 'Access restricted: This portal is reserved exclusively for Central Health Administrators.';
            } elseif ($user['status'] !== 'active') {
                $error = 'Administrative access is currently suspended. Please contact platform security.';
            } elseif (password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_name'] = 'Central Administrator';

                set_flash('success', 'Central Administrative authentication verified. Welcome back.');
                redirect('/admin/index.php');
            } else {
                $error = 'Invalid administrative credentials provided.';
            }
        } else {
            $error = 'Invalid administrative credentials provided.';
        }
        $stmt->close();
    }
}

$page_title = 'Central Administrator Sign In — VAXIN';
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
    <!-- Unified Auth Design System -->
    <link href="<?= BASE_URL ?>/assets/css/auth.css" rel="stylesheet">
</head>
<body class="vax-auth-body">

    <!-- Scientific Floating Virus & Microorganism Background -->
    <?php include __DIR__ . '/../includes/auth_background.php'; ?>

    <!-- Main Centered Authentication Container -->
    <main class="vax-auth-center-wrap">

        <!-- Interactive 3D Cartoon Doctor Component -->
        <?php include __DIR__ . '/../includes/doctor_character.php'; ?>

        <!-- Centered Modern Login Card -->
        <div class="vax-auth-card">
            
            <!-- Card Header -->
            <div class="vax-auth-header">
                <a href="<?= BASE_URL ?>/" class="vax-card-brand">
                    <span class="vax-brand-icon-box">
                        <i class="bi bi-shield-plus"></i>
                    </span>
                    <span class="vax-brand-text">VAXIN<span>.</span></span>
                </a>
                
                <div class="d-block mb-2">
                    <span class="vax-role-indicator-badge">
                        <i class="bi bi-shield-lock-fill"></i> Central Health Authority
                    </span>
                </div>
                
                <h1 class="vax-auth-title">Welcome Back, Doctor!</h1>
                <p class="vax-auth-subtitle">Sign in to access national immunization oversight.</p>
            </div>

            <!-- Error Feedback Alert -->
            <?php if (!empty($error)): ?>
                <div class="vax-alert vax-alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <!-- Authentication Form -->
            <form action="<?= BASE_URL ?>/admin/login.php" method="POST" autocomplete="on" id="adminLoginForm">
                <?= csrf_field() ?>

                <!-- Email Address Input -->
                <div class="vax-form-group">
                    <label for="adminEmail" class="vax-form-label">
                        <span>Administrator Email <span class="req">*</span></span>
                    </label>
                    <div class="vax-input-group">
                        <span class="vax-input-icon"><i class="bi bi-envelope"></i></span>
                        <input type="email" 
                               name="email" 
                               id="adminEmail" 
                               class="vax-input" 
                               placeholder="admin@vaxin.org" 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                               required 
                               autocomplete="email"
                               autofocus>
                    </div>
                </div>

                <!-- Password Input -->
                <div class="vax-form-group">
                    <label for="adminPassword" class="vax-form-label">
                        <span>Security Password <span class="req">*</span></span>
                    </label>
                    <div class="vax-input-group">
                        <span class="vax-input-icon"><i class="bi bi-key"></i></span>
                        <input type="password" 
                               name="password" 
                               id="adminPassword" 
                               class="vax-input" 
                               placeholder="••••••••••••" 
                               required 
                               autocomplete="current-password">
                        <button type="button" 
                                class="vax-password-toggle" 
                                data-target="adminPassword"
                                title="Show / Hide Password" 
                                aria-label="Toggle password visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Session Remember & Security -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <label class="vax-checkbox-label">
                        <input type="checkbox" name="remember" class="vax-checkbox" checked>
                        <span>Remember workstation</span>
                    </label>
                    <span class="vax-forgot-link text-muted" style="cursor: default;" title="Contact Central IT Operations for administrative key reset">
                        <i class="bi bi-lock-fill"></i> IT Encrypted
                    </span>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="vax-btn-submit">
                    <span>Authenticate & Access Dashboard</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <!-- Card Footer Navigation -->
            <div class="vax-card-footer">
                <p class="vax-footer-text">
                    Not a central administrator? 
                    <a href="<?= BASE_URL ?>/auth/login.php" class="vax-footer-link">Go to Standard Portal</a>
                </p>
                <div class="vax-footer-security">
                    <i class="bi bi-patch-check-fill"></i>
                    <span>256-Bit TLS End-to-End Clinical Encryption</span>
                </div>
            </div>

        </div>
    </main>

    <!-- Bootstrap 5.3.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Doctor Motion & Cursor Tracking Engine -->
    <script src="<?= BASE_URL ?>/assets/js/doctor-tracker.js"></script>
</body>
</html>
