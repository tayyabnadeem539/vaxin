<?php
/**
 * VAXIN — Automated Email Notification System
 * SMTP Configuration, PHPMailer Integration, Template Engine & Security Verification
 */

if (!defined('BASE_URL')) {
    require_once __DIR__ . '/database.php';
}

// Load Composer Autoloader for PHPMailer
$composer_autoloader = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composer_autoloader)) {
    require_once $composer_autoloader;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Mail Configuration Settings
 * Credentials can be supplied via Environment Variables, or adjusted here.
 * NEVER commit sensitive production passwords to public version control.
 */
function get_mail_config() {
    $defaults = [
        // Driver: 'smtp' (recommended) or 'mail' (PHP native mail fallback)
        'driver'      => getenv('MAIL_DRIVER') ?: 'smtp',
        
        // SMTP Server Host
        'host'        => getenv('SMTP_HOST') ?: '127.0.0.1',
        
        // SMTP Port (587 for TLS, 465 for SSL, 1025 for Mailpit/MailHog, 25 for local sendmail)
        'port'        => (int)(getenv('SMTP_PORT') ?: 1025),
        
        // Encryption: 'tls', 'ssl', or '' (empty for unencrypted local dev)
        'encryption'  => getenv('SMTP_ENCRYPTION') ?: '',
        
        // Authentication credentials
        'auth'        => filter_var(getenv('SMTP_AUTH') ?: false, FILTER_VALIDATE_BOOLEAN),
        'username'    => getenv('SMTP_USERNAME') ?: '',
        'password'    => getenv('SMTP_PASSWORD') ?: '',
        
        // Sender Details
        'from_email'  => getenv('MAIL_FROM_ADDRESS') ?: 'notifications@vaxin.health',
        'from_name'   => getenv('MAIL_FROM_NAME') ?: 'VAXIN Health Authority',
        
        // App Base URL for email action links
        'app_url'     => getenv('APP_URL') ?: auto_detect_app_url(),
        
        // Secret Salt for cryptographic certificate tokens
        'secret_key'  => getenv('VAXIN_SECRET_KEY') ?: 'VAXIN_SECURE_TOKEN_SALT_2026_CHILD_CARE',
        
        // Timeout in seconds
        'timeout'     => 10
    ];

    // Optional local overrides file (never committed to public version control)
    $local_file = __DIR__ . '/mail_local.php';
    if (file_exists($local_file)) {
        $local = include $local_file;
        if (is_array($local)) {
            $defaults = array_merge($defaults, $local);
        }
    }

    return $defaults;
}

/**
 * Automatically determine the absolute base URL of the application
 */
function auto_detect_app_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . BASE_URL;
}

/**
 * Build an absolute URL for email links
 */
function get_absolute_url($relative_path = '') {
    $config = get_mail_config();
    $base = rtrim($config['app_url'], '/');
    $path = ltrim($relative_path, '/');
    return $base . '/' . $path;
}

/**
 * Generate a cryptographically signed certificate authorization token
 * Allows secure, authenticated download from email without exposing credentials
 */
function generate_cert_token($child_id, $parent_id) {
    $config = get_mail_config();
    $payload = "vaxin_cert:child:{$child_id}:parent:{$parent_id}";
    return hash_hmac('sha256', $payload, $config['secret_key']);
}

/**
 * Verify a cryptographically signed certificate authorization token
 */
function verify_cert_token($child_id, $parent_id, $provided_token) {
    if (empty($provided_token) || empty($child_id) || empty($parent_id)) {
        return false;
    }
    $expected = generate_cert_token($child_id, $parent_id);
    return hash_equals($expected, $provided_token);
}

/**
 * Check if an email has already been successfully sent for a given appointment and notification type
 * Rock-solid anti-duplicate guarantee
 */
function is_email_already_sent($conn, $appointment_id, $notification_type) {
    $stmt = $conn->prepare("
        SELECT id FROM email_logs 
        WHERE appointment_id = ? AND notification_type = ? AND status = 'sent' 
        LIMIT 1
    ");
    if (!$stmt) return false;
    $stmt->bind_param("is", $appointment_id, $notification_type);
    $stmt->execute();
    $res = $stmt->get_result();
    $already_sent = ($res && $res->num_rows > 0);
    $stmt->close();
    return $already_sent;
}

/**
 * Log an email attempt into the database
 */
function log_email_attempt($conn, $appointment_id, $recipient_email, $recipient_name, $notification_type, $subject, $status, $error_message = null) {
    $stmt = $conn->prepare("
        INSERT INTO email_logs (appointment_id, recipient_email, recipient_name, notification_type, subject, status, error_message, sent_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    if (!$stmt) return false;
    $stmt->bind_param("issssss", $appointment_id, $recipient_email, $recipient_name, $notification_type, $subject, $status, $error_message);
    $stmt->execute();
    $insert_id = $stmt->insert_id;
    $stmt->close();
    return $insert_id;
}

/**
 * Send an Email via PHPMailer with comprehensive error handling & logging
 * 
 * @param mysqli $conn
 * @param string $to_email
 * @param string $to_name
 * @param string $subject
 * @param string $html_body
 * @param string $plain_text
 * @param int|null $appointment_id
 * @param string $notification_type ('admin_approval' | 'vaccination_completed')
 * @return array ['success' => bool, 'message' => string]
 */
function send_vaxin_email($conn, $to_email, $to_name, $subject, $html_body, $plain_text = '', $appointment_id = null, $notification_type = 'admin_approval') {
    // Validate recipient email address
    $clean_email = filter_var(trim($to_email), FILTER_VALIDATE_EMAIL);
    if (!$clean_email) {
        $err = "Invalid recipient email address: '{$to_email}'";
        if ($conn) {
            log_email_attempt($conn, $appointment_id, $to_email, $to_name, $notification_type, $subject, 'failed', $err);
        }
        return ['success' => false, 'message' => $err];
    }

    // Anti-duplicate protection: check if already sent for this appointment
    if ($conn && $appointment_id && is_email_already_sent($conn, $appointment_id, $notification_type)) {
        return [
            'success' => true, 
            'message' => 'Email notification was already successfully sent previously. Duplicate prevented.'
        ];
    }

    $config = get_mail_config();
    $mail = new PHPMailer(true);

    try {
        // Character set
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = $config['timeout'];

        // Driver selection
        if ($config['driver'] === 'smtp') {
            $mail->isSMTP();
            $mail->Host       = $config['host'];
            $mail->Port       = $config['port'];
            $mail->SMTPAuth   = $config['auth'];
            
            if ($config['auth']) {
                $mail->Username   = $config['username'];
                $mail->Password   = $config['password'];
            }
            
            if (!empty($config['encryption'])) {
                $mail->SMTPSecure = $config['encryption'];
            } else {
                $mail->SMTPSecure = false;
                $mail->SMTPAutoTLS = false;
            }
        } else {
            $mail->isMail();
        }

        // Sender & Recipient
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($clean_email, $to_name ?: $clean_email);
        $mail->addReplyTo($config['from_email'], $config['from_name']);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_body;
        $mail->AltBody = !empty($plain_text) ? $plain_text : strip_tags(str_replace(['<br>', '<br/>', '</p>', '</tr>'], "\n", $html_body));

        // Attempt delivery
        $mail->send();

        // Log successful transmission
        if ($conn) {
            log_email_attempt($conn, $appointment_id, $clean_email, $to_name, $notification_type, $subject, 'sent', null);
        }

        return ['success' => true, 'message' => 'Email dispatched successfully.'];
    } catch (Exception $e) {
        $error_msg = $mail->ErrorInfo ?: $e->getMessage();
        
        // Log failure safely so it can be monitored or retried
        if ($conn) {
            log_email_attempt($conn, $appointment_id, $clean_email, $to_name, $notification_type, $subject, 'failed', $error_msg);
        }

        return ['success' => false, 'message' => $error_msg];
    }
}
