<?php
/**
 * VAXIN — Parent & Guardian Registration
 * Interactive Doctor Character with Cursor Tracking & Floating Scientific Microorganism Theme
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    redirect('/' . $_SESSION['role'] . '/index.php');
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $full_name = clean_input($_POST['full_name'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $city = clean_input($_POST['city'] ?? '');
    $address = clean_input($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
        $error = 'Please fill out all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address provided.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'This email address is already registered. Please sign in.';
        } else {
            $stmt->close();
            $conn->begin_transaction();
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'parent';
                $status = 'active';

                $u_stmt = $conn->prepare("INSERT INTO users (email, password_hash, role, status) VALUES (?, ?, ?, ?)");
                $u_stmt->bind_param("ssss", $email, $hash, $role, $status);
                $u_stmt->execute();
                $user_id = $conn->insert_id;
                $u_stmt->close();

                $p_stmt = $conn->prepare("INSERT INTO parents (user_id, full_name, phone, address, city) VALUES (?, ?, ?, ?, ?)");
                $p_stmt->bind_param("issss", $user_id, $full_name, $phone, $address, $city);
                $p_stmt->execute();
                $p_stmt->close();

                $conn->commit();
                set_flash('success', 'Parent account registered successfully. Please sign in to enroll your children.');
                redirect('/auth/login.php?role=parent');
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Registration failed due to a system error. Please try again.';
            }
        }
    }
}

$page_title = 'Register as Parent — VAXIN';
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
    <main class="vax-auth-center-wrap vax-auth-wide">

        <!-- Interactive 3D Cartoon Doctor Component -->
        <?php include __DIR__ . '/../includes/doctor_character.php'; ?>

        <!-- Centered Modern Card -->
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
                        <i class="bi bi-heart-pulse-fill"></i> Parent & Child Health
                    </span>
                </div>
                
                <h1 class="vax-auth-title">Create Parent Account</h1>
                <p class="vax-auth-subtitle">Stay up to date with certified childhood vaccination schedules.</p>
            </div>

            <!-- Error Feedback Alert -->
            <?php if (!empty($error)): ?>
                <div class="vax-alert vax-alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <!-- Registration Form -->
            <form action="<?= BASE_URL ?>/auth/register_parent.php" method="POST" autocomplete="on">
                <?= csrf_field() ?>

                <!-- Row 1: Full Name & Phone -->
                <div class="vax-form-row">
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="regFullName" class="vax-form-label">
                                <span>Full Name <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-person"></i></span>
                                <input type="text" 
                                       name="full_name" 
                                       id="regFullName" 
                                       class="vax-input" 
                                       placeholder="e.g. Sarah Jenkins" 
                                       value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" 
                                       required 
                                       autofocus>
                            </div>
                        </div>
                    </div>
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="regPhone" class="vax-form-label">
                                <span>Phone Number <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-telephone"></i></span>
                                <input type="tel" 
                                       name="phone" 
                                       id="regPhone" 
                                       class="vax-input" 
                                       placeholder="+1 (555) 000-0000" 
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Email & City -->
                <div class="vax-form-row">
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="regEmail" class="vax-form-label">
                                <span>Email Address <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-envelope"></i></span>
                                <input type="email" 
                                       name="email" 
                                       id="regEmail" 
                                       class="vax-input" 
                                       placeholder="parent@example.com" 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="regCity" class="vax-form-label">
                                <span>City / Region</span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" 
                                       name="city" 
                                       id="regCity" 
                                       class="vax-input" 
                                       placeholder="e.g. New York" 
                                       value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Residential Address -->
                <div class="vax-form-group">
                    <label for="regAddress" class="vax-form-label">
                        <span>Residential Address</span>
                    </label>
                    <div class="vax-input-group">
                        <span class="vax-input-icon"><i class="bi bi-house-door"></i></span>
                        <input type="text" 
                               name="address" 
                               id="regAddress" 
                               class="vax-input" 
                               placeholder="Street address, apartment, suite" 
                               value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
                    </div>
                </div>

                <!-- Row 4: Password & Confirm Password -->
                <div class="vax-form-row">
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="regPassword" class="vax-form-label">
                                <span>Password <span class="req">*</span> (min 6 chars)</span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-lock"></i></span>
                                <input type="password" 
                                       name="password" 
                                       id="regPassword" 
                                       class="vax-input" 
                                       placeholder="••••••••••••" 
                                       required>
                                <button type="button" 
                                        class="vax-password-toggle" 
                                        data-target="regPassword"
                                        title="Show / Hide Password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="vax-form-col">
                        <div class="vax-form-group">
                            <label for="regConfirmPassword" class="vax-form-label">
                                <span>Confirm Password <span class="req">*</span></span>
                            </label>
                            <div class="vax-input-group">
                                <span class="vax-input-icon"><i class="bi bi-shield-check"></i></span>
                                <input type="password" 
                                       name="confirm_password" 
                                       id="regConfirmPassword" 
                                       class="vax-input" 
                                       placeholder="••••••••••••" 
                                       required>
                                <button type="button" 
                                        class="vax-password-toggle" 
                                        data-target="regConfirmPassword"
                                        title="Show / Hide Password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="vax-btn-submit mt-2">
                    <span>Create Parent Profile & Continue</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <!-- Card Footer -->
            <div class="vax-card-footer">
                <p class="vax-footer-text">
                    Already registered? 
                    <a href="<?= BASE_URL ?>/auth/login.php?role=parent" class="vax-footer-link">Sign In to Your Account</a>
                </p>
                <div class="vax-footer-security">
                    <i class="bi bi-shield-check"></i>
                    <span>Official Immunization Health Data Privacy Standards Applied</span>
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
