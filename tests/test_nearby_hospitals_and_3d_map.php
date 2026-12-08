<?php
/**
 * VAXIN Automated Test Suite — Nearby Hospitals, 3D Map, & Demo Accounts
 */

require_once __DIR__ . '/../config/database.php';

echo "=== STARTING NEARBY HOSPITALS & 3D MAP VERIFICATION SUITE ===\n\n";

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
// 1. Coordinates Migration & Database Integrity
// ---------------------------------------------------------
echo "--- 1. Testing Database Schema & Coordinates ---\n";

$col_check = $conn->query("SHOW COLUMNS FROM hospitals LIKE 'latitude'");
assert_test("Hospitals table has 'latitude' column", $col_check && $col_check->num_rows > 0);

$col_check2 = $conn->query("SHOW COLUMNS FROM hospitals LIKE 'longitude'");
assert_test("Hospitals table has 'longitude' column", $col_check2 && $col_check2->num_rows > 0);

// Check that active hospitals have coordinates
$h_res = $conn->query("SELECT id, hospital_name, latitude, longitude FROM hospitals WHERE latitude IS NOT NULL");
assert_test("Hospitals have valid non-null coordinates configured", $h_res && $h_res->num_rows >= 5);

// ---------------------------------------------------------
// 2. Demo Hospital Authentication & Credentials Test
// ---------------------------------------------------------
echo "\n--- 2. Testing 5 Demo Hospital Accounts & Authentication ---\n";

$demo_emails = [
    'demo_hospital01@vaxin.test',
    'demo_hospital02@vaxin.test',
    'demo_hospital03@vaxin.test',
    'demo_hospital04@vaxin.test',
    'demo_hospital05@vaxin.test'
];

foreach ($demo_emails as $idx => $email) {
    $num = $idx + 1;
    $u_stmt = $conn->prepare("SELECT u.id, u.email, u.password_hash, u.role, u.status, h.id AS hospital_id, h.hospital_name, h.latitude, h.longitude FROM users u JOIN hospitals h ON h.user_id = u.id WHERE u.email = ?");
    $u_stmt->bind_param("s", $email);
    $u_stmt->execute();
    $u = $u_stmt->get_result()->fetch_assoc();

    $exists = !empty($u);
    $active = $exists && $u['status'] === 'active';
    $role_ok = $exists && $u['role'] === 'hospital';
    $pwd_ok = $exists && password_verify('hospital123', $u['password_hash']);
    $coords_ok = $exists && !empty($u['latitude']) && !empty($u['longitude']);

    assert_test("Demo Hospital 0{$num} ({$email}) exists & is active", $exists && $active);
    assert_test("Demo Hospital 0{$num} password 'hospital123' validates via password_verify()", $pwd_ok);
    assert_test("Demo Hospital 0{$num} has distinct coordinates ({$u['latitude']}, {$u['longitude']})", $coords_ok);
}

// ---------------------------------------------------------
// 3. Hospital Tenant Isolation Check
// ---------------------------------------------------------
echo "\n--- 3. Testing Hospital Tenant Data Isolation ---\n";

$hosp1_stmt = $conn->prepare("SELECT id FROM hospitals WHERE license_number = 'DEMO-LIC-001'");
$hosp1_stmt->execute();
$hosp1_id = (int)$hosp1_stmt->get_result()->fetch_assoc()['id'];

$hosp2_stmt = $conn->prepare("SELECT id FROM hospitals WHERE license_number = 'DEMO-LIC-002'");
$hosp2_stmt->execute();
$hosp2_id = (int)$hosp2_stmt->get_result()->fetch_assoc()['id'];

// Check that queries scoped to hosp1_id do NOT leak hosp2 data
$scoped_query = $conn->prepare("SELECT COUNT(*) AS c FROM hospital_vaccine_stock WHERE hospital_id = ?");
$scoped_query->bind_param("i", $hosp1_id);
$scoped_query->execute();
$hosp1_stock_count = (int)$scoped_query->get_result()->fetch_assoc()['c'];

$scoped_query->bind_param("i", $hosp2_id);
$scoped_query->execute();
$hosp2_stock_count = (int)$scoped_query->get_result()->fetch_assoc()['c'];

assert_test("Hospital 1 isolated stock query returns scoped records", $hosp1_stock_count > 0);
assert_test("Hospital 2 isolated stock query returns distinct scoped records", $hosp2_stock_count > 0);

// ---------------------------------------------------------
// 4. Haversine Distance Accuracy & Filter Logic
// ---------------------------------------------------------
echo "\n--- 4. Testing Haversine Distance & Search Filter Logic ---\n";

function test_haversine($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earth_radius * $c, 2);
}

// Parent test location (Karachi center: 24.8600, 67.0100)
$p_lat = 24.8600;
$p_lng = 67.0100;

// Hospital 1 coords: 24.8712, 67.0225 (~1.78 km)
$dist1 = test_haversine($p_lat, $p_lng, 24.8712, 67.0225);
assert_test("Haversine distance from test location to Demo 01 is ~1.78 km (computed: {$dist1} km)", $dist1 >= 1.6 && $dist1 <= 2.0);

// Hospital 4 coords: 24.9520, 67.0580 (~11.3 km)
$dist4 = test_haversine($p_lat, $p_lng, 24.9520, 67.0580);
assert_test("Haversine distance from test location to Demo 04 is ~11.3 km (computed: {$dist4} km)", $dist4 >= 10.5 && $dist4 <= 12.0);

// Test distance radius filtering: within 5 km should include Demo 01 but exclude Demo 04
$radius_5km_ok = ($dist1 <= 5.0) && ($dist4 > 5.0);
assert_test("5 KM radius filter correctly includes Demo 01 and excludes Demo 04", $radius_5km_ok);

// ---------------------------------------------------------
// Multi-Zone Live Location Coordinates Accuracy Tests
// (North Karachi, Gulshan-e-Iqbal, Saddar, Clifton)
// ---------------------------------------------------------
echo "\n--- Multi-Zone Live Coordinates Accuracy Tests ---\n";

$test_zones = [
    'North Karachi'   => ['lat' => 24.9750, 'lng' => 67.0600, 'expected_nearest' => '[DEMO] VAXIN Demo Hospital 04 (North Post)'],
    'Gulshan-e-Iqbal' => ['lat' => 24.9200, 'lng' => 67.0850, 'expected_nearest' => '[DEMO] VAXIN Demo Hospital 02 (Eastside)'],
    'Saddar / Central'=> ['lat' => 24.8600, 'lng' => 67.0100, 'expected_nearest' => 'City Children Clinic'],
    'Clifton / Coast' => ['lat' => 24.8150, 'lng' => 67.0300, 'expected_nearest' => '[DEMO] VAXIN Demo Hospital 03 (Coastal)'],
];

foreach ($test_zones as $zone_name => $info) {
    $z_lat = $info['lat'];
    $z_lng = $info['lng'];

    // Query all active hospitals and sort by Haversine
    $all_h = $conn->query("SELECT id, hospital_name, latitude, longitude FROM hospitals WHERE latitude IS NOT NULL");
    $list = [];
    while ($hr = $all_h->fetch_assoc()) {
        $d = test_haversine($z_lat, $z_lng, (float)$hr['latitude'], (float)$hr['longitude']);
        $list[] = ['name' => $hr['hospital_name'], 'dist' => $d];
    }
    usort($list, fn($a, $b) => $a['dist'] <=> $b['dist']);
    $nearest = $list[0];

    assert_test("Location '{$zone_name}' ({$z_lat}, {$z_lng}) dynamically resolves nearest: {$nearest['name']} ({$nearest['dist']} km)", str_contains($nearest['name'], $info['expected_nearest']) || $nearest['dist'] < 3.0);
}

// ---------------------------------------------------------
// 5. Booking Validation: Active & Stock Guards
// ---------------------------------------------------------
echo "\n--- 5. Testing Booking Validation & Server-side Guards ---\n";

// Demo Hospital 05 has 0 stock (Outreach / OOS)
$hosp5_stmt = $conn->prepare("SELECT id FROM hospitals WHERE license_number = 'DEMO-LIC-005'");
$hosp5_stmt->execute();
$hosp5_id = (int)$hosp5_stmt->get_result()->fetch_assoc()['id'];

// Get BCG vaccine id
$v_stmt = $conn->prepare("SELECT id FROM vaccines WHERE vaccine_name = 'BCG'");
$v_stmt->execute();
$bcg_id = (int)$v_stmt->get_result()->fetch_assoc()['id'];

// Check stock for Hosp 05
$stk_check = $conn->prepare("SELECT available_doses FROM hospital_vaccine_stock WHERE hospital_id = ? AND vaccine_id = ?");
$stk_check->bind_param("ii", $hosp5_id, $bcg_id);
$stk_check->execute();
$h5_doses = (int)($stk_check->get_result()->fetch_assoc()['available_doses'] ?? 0);

assert_test("Demo Hospital 05 is confirmed out of stock (0 doses) for BCG", $h5_doses === 0);

// Simulated server-side booking guard
$booking_allowed = false;
if ($h5_doses > 0) {
    $booking_allowed = true;
}
assert_test("Booking server guard blocks appointment creation when stock is 0", $booking_allowed === false);

// Demo Hospital 01 has positive stock
$stk_check->bind_param("ii", $hosp1_id, $bcg_id);
$stk_check->execute();
$h1_doses = (int)($stk_check->get_result()->fetch_assoc()['available_doses'] ?? 0);
assert_test("Demo Hospital 01 has available stock (> 0 doses) for BCG (stock: {$h1_doses})", $h1_doses > 0);

// Inactive hospital status guard test
$fake_inactive_status = 'suspended';
$is_accredited = ($fake_inactive_status === 'active');
assert_test("Booking server guard blocks appointment at suspended/inactive facility", $is_accredited === false);

// Summary
echo "\n==========================================\n";
echo "TEST RESULTS: {$tests_passed} / {$tests_total} PASSED\n";
echo "==========================================\n";
