<?php
// Core Helper & Security Functions

// Input Sanitization
function clean_input($data) {
    if (is_array($data)) {
        return array_map('clean_input', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

// Generate CSRF Token
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// CSRF Field Input
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// Verify CSRF Token
function verify_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            die('Invalid CSRF Token. Request rejected for security.');
        }
    }
}

// Set Flash Alert
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

// Display Flash Alert
function display_flash() {
    if (isset($_SESSION['flash'])) {
        $type = htmlspecialchars($_SESSION['flash']['type'], ENT_QUOTES, 'UTF-8');
        $msg = htmlspecialchars($_SESSION['flash']['message'], ENT_QUOTES, 'UTF-8');
        unset($_SESSION['flash']);
        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$msg}
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
    }
}

// Redirect Helper
function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit;
}

// Generate Unique Booking Code
function generate_booking_code($prefix = 'APT') {
    return $prefix . '-' . strtoupper(substr(uniqid(), -6)) . rand(10, 99);
}

// Send In-App Notification (stores in DB; also attempts mail)
function send_notification($conn, $user_id, $type, $subject, $message) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $type, $subject, $message);
    $stmt->execute();
    $stmt->close();
}

// Send Email Notification (uses robust PHPMailer / SMTP engine with mail() fallback)
function send_email_notification($to_email, $subject, $html_body, $conn = null, $appointment_id = null, $type = 'general') {
    require_once __DIR__ . '/../config/mail.php';
    if (!$conn && isset($GLOBALS['conn'])) {
        $conn = $GLOBALS['conn'];
    }
    return send_vaxin_email($conn, $to_email, '', $subject, $html_body, '', $appointment_id, $type);
}

// Get unread notification count for a user
function get_unread_count($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return (int)($row['cnt'] ?? 0);
}
