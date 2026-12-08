<?php
/**
 * VAXIN — Automated Test Suite: Email Notification & Certificate System
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../includes/mail_templates.php';

echo "========================================================\n";
echo "   VAXIN Automated Email & Certificate Test Suite       \n";
echo "========================================================\n\n";

$tests_passed = 0;
$total_tests = 0;

function assert_test($description, $condition) {
    global $tests_passed, $total_tests;
    $total_tests++;
    if ($condition) {
        echo " [PASS] {$description}\n";
        $tests_passed++;
    } else {
        echo " [FAIL] {$description}\n";
    }
}

// -----------------------------------------------------------
// TEST 1: Admin Approval Email Template Generation
// -----------------------------------------------------------
echo "--- 1. Testing Admin Approval Email Template ---\n";
$approval_data = [
    'guardian_name'    => 'Sarah Jenkins',
    'child_name'       => 'Liam Jenkins',
    'vaccine_name'     => 'Pentavalent-1',
    'appointment_date' => '2026-12-01',
    'appointment_time' => '10:30:00',
    'hospital_name'    => 'St. Jude Children Hospital',
    'appointment_code' => 'APT-TEST-9921',
    'admin_note'       => 'Please bring the child health card.'
];
$approval_tpl = build_admin_approval_email($approval_data);

assert_test("Subject is 'Your VAXIN Vaccination Request Has Been Approved!'", $approval_tpl['subject'] === "Your VAXIN Vaccination Request Has Been Approved!");
assert_test("HTML body contains guardian name", strpos($approval_tpl['html'], 'Sarah Jenkins') !== false);
assert_test("HTML body contains child name", strpos($approval_tpl['html'], 'Liam Jenkins') !== false);
assert_test("HTML body contains vaccine name", strpos($approval_tpl['html'], 'Pentavalent-1') !== false);
assert_test("HTML body contains hospital name", strpos($approval_tpl['html'], 'St. Jude Children Hospital') !== false);
assert_test("HTML body contains reference code", strpos($approval_tpl['html'], 'APT-TEST-9921') !== false);
assert_test("HTML body contains admin note", strpos($approval_tpl['html'], 'Please bring the child health card.') !== false);
assert_test("Plain text fallback is populated", !empty($approval_tpl['text']) && strpos($approval_tpl['text'], 'Liam Jenkins') !== false);

// -----------------------------------------------------------
// TEST 2: Vaccination Completed Email & Certificate Token
// -----------------------------------------------------------
echo "\n--- 2. Testing Vaccination Completed Email Template ---\n";
$completion_data = [
    'guardian_name'     => 'Sarah Jenkins',
    'child_name'        => 'Liam Jenkins',
    'vaccine_name'      => 'Pentavalent-1',
    'dose_number'       => 1,
    'target_disease'    => 'DTP, Hep B, Hib',
    'administered_date' => '2026-12-01',
    'hospital_name'     => 'St. Jude Children Hospital',
    'doctor_name'       => 'Dr. Emily Watson, MD',
    'batch_number'      => 'LOT-20261201-PENTA',
    'appointment_code'  => 'APT-TEST-9921',
    'child_id'          => 42,
    'parent_id'         => 7
];
$completion_tpl = build_vaccination_completed_email($completion_data);

assert_test("Subject contains child name and 'Vaccination Successfully Completed'", strpos($completion_tpl['subject'], 'Liam Jenkins') !== false && strpos($completion_tpl['subject'], 'Vaccination Successfully Completed') !== false);
assert_test("HTML body contains doctor name", strpos($completion_tpl['html'], 'Dr. Emily Watson, MD') !== false);
assert_test("HTML body contains batch lot code", strpos($completion_tpl['html'], 'LOT-20261201-PENTA') !== false);
assert_test("HTML body contains Download Vaccination Certificate button", strpos($completion_tpl['html'], 'Download Vaccination Certificate') !== false);
assert_test("Download button includes auth_token parameter", strpos($completion_tpl['html'], 'auth_token=') !== false);

// -----------------------------------------------------------
// TEST 3: Cryptographic Token Security
// -----------------------------------------------------------
echo "\n--- 3. Testing Cryptographic Token Verification ---\n";
$token = generate_cert_token(42, 7);
assert_test("Token is generated and non-empty", !empty($token) && strlen($token) === 64);
assert_test("Token matches for authentic child & parent", verify_cert_token(42, 7, $token) === true);
assert_test("Tampered child_id (e.g. 43) fails verification", verify_cert_token(43, 7, $token) === false);
assert_test("Tampered parent_id (e.g. 8) fails verification", verify_cert_token(42, 8, $token) === false);
assert_test("Corrupted token fails verification", verify_cert_token(42, 7, $token . 'bad') === false);
assert_test("Empty token fails verification", verify_cert_token(42, 7, '') === false);

// -----------------------------------------------------------
// TEST 4: Anti-Duplicate Email Safeguard
// -----------------------------------------------------------
echo "\n--- 4. Testing Anti-Duplicate Protection & Database Logging ---\n";
$test_apt_id = 999999; // Mock appointment ID
// Clean up any test log
$conn->query("DELETE FROM email_logs WHERE appointment_id = {$test_apt_id}");

assert_test("is_email_already_sent returns false initially", is_email_already_sent($conn, $test_apt_id, 'admin_approval') === false);

// Log a sent email
log_email_attempt($conn, $test_apt_id, 'guardian.test@example.com', 'Test Guardian', 'admin_approval', 'Test Subject', 'sent', null);

assert_test("is_email_already_sent returns true after logging sent", is_email_already_sent($conn, $test_apt_id, 'admin_approval') === true);
assert_test("is_email_already_sent returns false for different notification type", is_email_already_sent($conn, $test_apt_id, 'vaccination_completed') === false);

// Attempt to re-send to test duplicate rejection
$res = send_vaxin_email($conn, 'guardian.test@example.com', 'Test Guardian', 'Test Subject', '<p>Test</p>', 'Test', $test_apt_id, 'admin_approval');
assert_test("send_vaxin_email detects duplicate and prevents second dispatch", strpos($res['message'], 'Duplicate prevented') !== false);

// Clean up test entry
$conn->query("DELETE FROM email_logs WHERE appointment_id = {$test_apt_id}");

// -----------------------------------------------------------
// TEST 5: Recipient Email Address Validation
// -----------------------------------------------------------
echo "\n--- 5. Testing Recipient Email Validation ---\n";
$bad_email_res = send_vaxin_email($conn, 'not-an-email-address', 'Bad User', 'Subject', '<p>Body</p>', 'Body', null, 'admin_approval');
assert_test("Invalid email address is caught and rejected safely", $bad_email_res['success'] === false && strpos($bad_email_res['message'], 'Invalid recipient email') !== false);

// -----------------------------------------------------------
// FINAL SUMMARY
// -----------------------------------------------------------
echo "\n========================================================\n";
echo "   Test Results: {$tests_passed} / {$total_tests} Tests Passed\n";
echo "========================================================\n";

if ($tests_passed === $total_tests) {
    echo " ALL TESTS PASSED SUCCESSFULLY!\n";
    exit(0);
} else {
    echo " SOME TESTS FAILED.\n";
    exit(1);
}
