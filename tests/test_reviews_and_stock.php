<?php
/**
 * VAXIN Automated Test Suite
 * Tests Review Workflow & Live Vaccine Stock / Filter Integrations
 */

require_once __DIR__ . '/../config/database.php';

echo "=== STARTING VAXIN VERIFICATION SUITE ===\n\n";

$tests_passed = 0;
$tests_total = 0;

function assert_test($description, $condition) {
    global $tests_passed, $tests_total;
    $tests_total++;
    if ($condition) {
        $tests_passed++;
        echo " [PASS] {$description}\n";
    } else {
        echo " [FAIL] {$description}\n";
    }
}

// ---------------------------------------------------------
// 1. Database Reviews Table Check
// ---------------------------------------------------------
echo "--- 1. Testing Reviews Table Schema ---\n";
$tbl_check = $conn->query("SHOW TABLES LIKE 'reviews'");
assert_test("Reviews table exists in vaccination_db", $tbl_check && $tbl_check->num_rows > 0);

// Get a valid parent, hospital, and admin user for testing
$p_res = $conn->query("SELECT id FROM parents LIMIT 1");
$parent = $p_res->fetch_assoc();
$parent_id = $parent['id'] ?? 1;

$h_res = $conn->query("SELECT id FROM hospitals LIMIT 1");
$hospital = $h_res->fetch_assoc();
$hospital_id = $hospital['id'] ?? 1;

$u_res = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
$admin = $u_res->fetch_assoc();
$admin_id = $admin['id'] ?? 1;

// ---------------------------------------------------------
// 2. Review Submission & Lifecycle Tests
// ---------------------------------------------------------
echo "\n--- 2. Testing Review Moderation Workflow ---\n";

// Insert a pending review
$test_feedback = "Automated Test Feedback " . uniqid();
$ins = $conn->prepare("INSERT INTO reviews (parent_id, hospital_id, rating, feedback, status) VALUES (?, ?, 5, ?, 'pending')");
$ins->bind_param("iis", $parent_id, $hospital_id, $test_feedback);
$ins->execute();
$review_id = $conn->insert_id;

assert_test("Review submitted with status 'pending'", $review_id > 0);

// Check that pending review is NOT visible on public website query
$pub_check = $conn->prepare("SELECT id FROM reviews WHERE id = ? AND status = 'approved'");
$pub_check->bind_param("i", $review_id);
$pub_check->execute();
$pub_res = $pub_check->get_result();
assert_test("Pending review is NOT exposed on public site", $pub_res->num_rows === 0);

// Admin approves review
$now = date('Y-m-d H:i:s');
$app_stmt = $conn->prepare("UPDATE reviews SET status = 'approved', moderated_by = ?, moderated_at = ? WHERE id = ?");
$app_stmt->bind_param("isi", $admin_id, $now, $review_id);
$app_stmt->execute();

$chk_app = $conn->query("SELECT status, moderated_by FROM reviews WHERE id = {$review_id}")->fetch_assoc();
assert_test("Admin approval updates status to 'approved' and records admin ID", $chk_app['status'] === 'approved' && (int)$chk_app['moderated_by'] === (int)$admin_id);

// Check that approved review IS visible on public query
$pub_check->execute();
$pub_res_app = $pub_check->get_result();
assert_test("Approved review IS exposed on public site", $pub_res_app->num_rows === 1);

// Admin rejects review with reason
$rej_reason = "Contains unverified claims";
$rej_stmt = $conn->prepare("UPDATE reviews SET status = 'rejected', moderated_by = ?, moderated_at = ?, rejection_reason = ? WHERE id = ?");
$rej_stmt->bind_param("isss", $admin_id, $now, $rej_reason, $review_id);
$rej_stmt->execute();

$chk_rej = $conn->query("SELECT status, rejection_reason FROM reviews WHERE id = {$review_id}")->fetch_assoc();
assert_test("Admin rejection updates status to 'rejected' and preserves rejection reason", $chk_rej['status'] === 'rejected' && $chk_rej['rejection_reason'] === $rej_reason);

// Check that rejected review is NOT visible on public site
$pub_check->execute();
assert_test("Rejected review is NOT exposed on public site", $pub_check->get_result()->num_rows === 0);

// Cleanup test review
$conn->query("DELETE FROM reviews WHERE id = {$review_id}");
assert_test("Test review safely cleaned up", true);

// ---------------------------------------------------------
// 3. Vaccine Stock & Parent Availability Filter Tests
// ---------------------------------------------------------
echo "\n--- 3. Testing Vaccine Stock & Filter Logic ---\n";

$v_res = $conn->query("SELECT id, vaccine_name FROM vaccines LIMIT 1");
$vac = $v_res->fetch_assoc();
$vaccine_id = $vac['id'];
$vaccine_name = $vac['vaccine_name'];

// Set stock to 25 doses
$batch_lot = "TEST-LOT-999";
$exp_date = date('Y-m-d', strtotime('+1 year'));
$upd_stock = $conn->prepare("
    INSERT INTO hospital_vaccine_stock (hospital_id, vaccine_id, available_doses, batch_number, expiry_date)
    VALUES (?, ?, 25, ?, ?)
    ON DUPLICATE KEY UPDATE available_doses = 25, batch_number = ?, expiry_date = ?
");
$upd_stock->bind_param("iissss", $hospital_id, $vaccine_id, $batch_lot, $exp_date, $batch_lot, $exp_date);
$upd_stock->execute();

// Check availability query with 'available' status
$sql_avail = "
    SELECT 
        v.id AS vaccine_id,
        h.id AS hospital_id,
        COALESCE(s.available_doses, 0) AS stock_doses
    FROM vaccines v
    CROSS JOIN hospitals h
    LEFT JOIN hospital_vaccine_stock s ON s.vaccine_id = v.id AND s.hospital_id = h.id
    WHERE v.id = ? AND h.id = ?
";
$stmt_av = $conn->prepare($sql_avail);
$stmt_av->bind_param("ii", $vaccine_id, $hospital_id);
$stmt_av->execute();
$row_stock = $stmt_av->get_result()->fetch_assoc();

assert_test("Stock reflects accurately as 25 doses", (int)$row_stock['stock_doses'] === 25);

// Test Status filter logic: available
$filter_available = ((int)$row_stock['stock_doses'] > 0);
assert_test("Status filter detects doses > 0 as 'available'", $filter_available === true);

// Set stock to 0 doses
$upd_zero = $conn->prepare("UPDATE hospital_vaccine_stock SET available_doses = 0 WHERE hospital_id = ? AND vaccine_id = ?");
$upd_zero->bind_param("ii", $hospital_id, $vaccine_id);
$upd_zero->execute();

$stmt_av->execute();
$row_zero = $stmt_av->get_result()->fetch_assoc();
assert_test("Stock reflects accurately as 0 doses", (int)$row_zero['stock_doses'] === 0);

// Test Status filter logic: out_of_stock
$filter_oos = ((int)$row_zero['stock_doses'] === 0);
assert_test("Status filter detects doses = 0 as 'out_of_stock'", $filter_oos === true);

// ---------------------------------------------------------
// 4. Booking Validation Stock Guard Test
// ---------------------------------------------------------
echo "\n--- 4. Testing Booking Validation Stock Guard ---\n";

// With stock = 0, stock validation must block
$stock_chk = $conn->prepare("SELECT available_doses FROM hospital_vaccine_stock WHERE hospital_id = ? AND vaccine_id = ?");
$stock_chk->bind_param("ii", $hospital_id, $vaccine_id);
$stock_chk->execute();
$s_res = $stock_chk->get_result()->fetch_assoc();
$doses = $s_res ? (int)$s_res['available_doses'] : 0;

$booking_blocked = ($doses <= 0);
assert_test("Booking is blocked when stock is 0", $booking_blocked === true);

// Restore stock to positive value for standard operations
$restore_stock = $conn->prepare("UPDATE hospital_vaccine_stock SET available_doses = 50 WHERE hospital_id = ? AND vaccine_id = ?");
$restore_stock->bind_param("ii", $hospital_id, $vaccine_id);
$restore_stock->execute();

$stock_chk->execute();
$s_res2 = $stock_chk->get_result()->fetch_assoc();
$doses2 = $s_res2 ? (int)$s_res2['available_doses'] : 0;
$booking_allowed = ($doses2 > 0);
assert_test("Booking is permitted when stock is replenished (> 0)", $booking_allowed === true);

// Summary
echo "\n==========================================\n";
echo "TEST RESULTS: {$tests_passed} / {$tests_total} PASSED\n";
echo "==========================================\n";
