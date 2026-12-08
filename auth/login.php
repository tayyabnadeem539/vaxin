<?php
/**
 * VAXIN — Unified Portal Sign In
 * Interactive Doctor Character with Cursor Tracking & Floating Scientific Microorganism Theme
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    redirect('/' . $_SESSION['role'] . '/index.php');
}

$error = '';
$redirect_to = clean_input($_GET['redirect_to'] ?? $_POST['redirect_to'] ?? '');
if (!empty($redirect_to) && (!str_starts_with($redirect_to, '/') || str_starts_with($redirect_to, '//'))) {
    $redirect_to = '';
}

$selected_role = clean_input($_GET['role'] ?? 'parent');
if (!in_array($selected_role, ['parent', 'hospital', 'admin'])) {
    $selected_role = 'parent';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both your email address and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if ($user['status'] === 'pending_approval') {
                $error = 'Your healthcare facility registration is currently awaiting Administrator accreditation.';
            } elseif ($user['status'] === 'suspended') {
                $error = 'Your portal account access has been suspended. Please contact platform administration.';
            } elseif (password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'parent') {
                    $p_stmt = $conn->prepare("SELECT id, full_name FROM parents WHERE user_id = ?");
                    $p_stmt->bind_param("i", $user['id']);
                    $p_stmt->execute();
                    $parent = $p_stmt->get_result()->fetch_assoc();
                    $_SESSION['parent_id'] = $parent['id'] ?? null;
                    $_SESSION['user_name'] = $parent['full_name'] ?? 'Parent';
                } elseif ($user['role'] === 'hospital') {
                    $h_stmt = $conn->prepare("SELECT id, hospital_name FROM hospitals WHERE user_id = ?");
                    $h_stmt->bind_param("i", $user['id']);
                    $h_stmt->execute();
                    $hospital = $h_stmt->get_result()->fetch_assoc();
                    $_SESSION['hospital_id'] = $hospital['id'] ?? null;
                    $_SESSION['user_name'] = $hospital['hospital_name'] ?? 'Hospital';
                } else {
                    $_SESSION['user_name'] = 'Administrator';
                }

                set_flash('success', 'Authentication verified. Welcome back to VAXIN, ' . $_SESSION['user_name'] . '.');
                if (!empty($redirect_to)) {
                    $target = $redirect_to;
                    if (str_starts_with($target, BASE_URL)) {
                        $target = substr($target, strlen(BASE_URL));
                    }
                    redirect($target);
                } else {
                    redirect('/' . $user['role'] . '/index.php');
                }
            } else {
                $error = 'Invalid email address or password provided.';
            }
        } else {
            $error = 'Invalid email address or password provided.';
        }
        $stmt->close();
    }
}

$page_title = 'Sign In to Portal — VAXIN';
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
                    <span>back to home</span>
                    <span class="vax-brand-icon-box">
                        <i class="bi bi-shield-plus"></i>
                    </span>
                    
                    <span class="vax-brand-text">VAXIN<span>.</span></span>
                </a>

                <!-- Role Selector Tabs -->
                <div class="vax-role-pills" role="tablist">
                    <a href="?role=parent" class="vax-role-pill-btn <?= $selected_role === 'parent' ? 'active' : '' ?>">
                        <i class="bi bi-people-fill"></i> Parent
                    </a>
                    <a href="?role=hospital" class="vax-role-pill-btn <?= $selected_role === 'hospital' ? 'active' : '' ?>">
                        <i class="bi bi-hospital"></i> Hospital
                    </a>
                    <a href="?role=admin" class="vax-role-pill-btn <?= $selected_role === 'admin' ? 'active' : '' ?>">
                        <i class="bi bi-shield-lock-fill"></i> Admin
                    </a>
                </div>
                
                <?php if ($selected_role === 'parent'): ?>
                    <h1 class="vax-auth-title">Welcome Back, Guardian!</h1>
                    <p class="vax-auth-subtitle">Monitor and schedule your child's immunization timeline.</p>
                <?php elseif ($selected_role === 'hospital'): ?>
                    <h1 class="vax-auth-title">Healthcare Partner Portal</h1>
                    <p class="vax-auth-subtitle">Access your clinical dashboard, slots, and vaccine inventory.</p>
                <?php else: ?>
                    <h1 class="vax-auth-title">Welcome Back, Doctor!</h1>
                    <p class="vax-auth-subtitle">Central administrator and immunization network oversight.</p>
                <?php endif; ?>
            </div>

            <!-- Error Feedback Alert -->
            <?php if (!empty($error)): ?>
                <div class="vax-alert vax-alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <!-- Flash Success Message if Any -->
            <?php display_flash(); ?>

            <!-- Authentication Form -->
            <form action="<?= BASE_URL ?>/auth/login.php<?= $selected_role ? '?role=' . urlencode($selected_role) : '' ?>" method="POST" autocomplete="on" id="userLoginForm">
                <?= csrf_field() ?>
                <?php if (!empty($redirect_to)): ?>
                    <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($redirect_to) ?>">
                <?php endif; ?>

                <!-- Email Input -->
                <div class="vax-form-group">
                    <label for="loginEmail" class="vax-form-label">
                        <span>Email Address <span class="req">*</span></span>
                    </label>
                    <div class="vax-input-group">
                        <span class="vax-input-icon"><i class="bi bi-envelope"></i></span>
                        <input type="email" 
                               name="email" 
                               id="loginEmail" 
                               class="vax-input" 
                               placeholder="<?= $selected_role === 'hospital' ? 'clinic@health.org' : 'name@example.com' ?>" 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                               required 
                               autocomplete="email"
                               autofocus>
                    </div>
                </div>

                <!-- Password Input -->
                <div class="vax-form-group">
                    <label for="loginPassword" class="vax-form-label">
                        <span>Password <span class="req">*</span></span>
                    </label>
                    <div class="vax-input-group">
                        <span class="vax-input-icon"><i class="bi bi-key"></i></span>
                        <input type="password" 
                               name="password" 
                               id="loginPassword" 
                               class="vax-input" 
                               placeholder="••••••••••••" 
                               required 
                               autocomplete="current-password">
                        <button type="button" 
                                class="vax-password-toggle" 
                                data-target="loginPassword"
                                title="Show / Hide Password" 
                                aria-label="Toggle password visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <label class="vax-checkbox-label">
                        <input type="checkbox" name="remember" class="vax-checkbox" checked>
                        <span>Remember me</span>
                    </label>
                    <span class="vax-forgot-link" style="cursor: pointer;" title="Self-service reset is enabled for registered users">
                        Forgot password?
                    </span>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="vax-btn-submit">
                    <span>Sign In to Portal</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <!-- Card Footer -->
            <div class="vax-card-footer">
                <?php if ($selected_role === 'parent'): ?>
                    <p class="vax-footer-text">
                        Don't have a parent account? 
                        <a href="<?= BASE_URL ?>/auth/register_parent.php" class="vax-footer-link">Register as Parent</a>
                    </p>
                <?php elseif ($selected_role === 'hospital'): ?>
                    <p class="vax-footer-text">
                        Want to enroll your facility? 
                        <a href="<?= BASE_URL ?>/auth/register_hospital.php" class="vax-footer-link">Register Hospital</a>
                    </p>
                <?php else: ?>
                    <p class="vax-footer-text">
                        Central Administrator access portal. 
                        <a href="<?= BASE_URL ?>/admin/login.php" class="vax-footer-link">Dedicated Admin Portal</a>
                    </p>
                <?php endif; ?>

                <div class="vax-footer-security">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span>Certified WHO-EPI Immunization Record Protection</span>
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
