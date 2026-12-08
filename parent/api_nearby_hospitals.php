<?php
/**
 * VAXIN — Nearby Hospitals JSON API
 * Returns real hospital records, calculated Haversine distances, live stock, and approved ratings
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_lat = isset($_GET['lat']) && is_numeric($_GET['lat']) ? (float)$_GET['lat'] : null;
$parent_lng = isset($_GET['lng']) && is_numeric($_GET['lng']) ? (float)$_GET['lng'] : null;
$radius_km  = isset($_GET['radius']) && is_numeric($_GET['radius']) && (float)$_GET['radius'] > 0 ? (float)$_GET['radius'] : null;
$vaccine_id = isset($_GET['vaccine_id']) && (int)$_GET['vaccine_id'] > 0 ? (int)$_GET['vaccine_id'] : 0;
$status_filter = clean_input($_GET['status'] ?? 'all'); // 'all' or 'available'
$search_term = clean_input($_GET['search'] ?? '');
$sort_by    = clean_input($_GET['sort'] ?? 'nearest'); // 'nearest', 'rating', 'stock', 'name'

// Build base query for active accredited hospitals
$sql = "
    SELECT 
        h.id,
        h.hospital_name,
        h.license_number,
        h.contact_person,
        h.phone,
        h.address,
        h.city,
        h.operating_hours,
        h.latitude,
        h.longitude,
        u.status AS account_status,
        COALESCE(AVG(r.rating), 0) AS avg_rating,
        COUNT(DISTINCT r.id) AS review_count,
        COALESCE(SUM(s.available_doses), 0) AS total_stock
    FROM hospitals h
    JOIN users u ON h.user_id = u.id AND u.status = 'active'
    LEFT JOIN reviews r ON r.hospital_id = h.id AND r.status = 'approved'
    LEFT JOIN hospital_vaccine_stock s ON s.hospital_id = h.id
    WHERE h.latitude IS NOT NULL AND h.longitude IS NOT NULL
";

$types = "";
$params = [];

if (!empty($search_term)) {
    $sql .= " AND (h.hospital_name LIKE ? OR h.city LIKE ? OR h.address LIKE ?)";
    $like = "%{$search_term}%";
    $types .= "sss";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " GROUP BY h.id, h.hospital_name, h.license_number, h.contact_person, h.phone, h.address, h.city, h.operating_hours, h.latitude, h.longitude, u.status";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Haversine formula function
function haversine_km($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earth_radius * $c, 2);
}

// Fetch all available vaccines per hospital for full detail cards
$hosp_ids = [];
$rows = [];
while ($row = $result->fetch_assoc()) {
    $hid = (int)$row['id'];
    $hosp_ids[] = $hid;

    $lat = (float)$row['latitude'];
    $lng = (float)$row['longitude'];
    $dist = null;

    if ($parent_lat !== null && $parent_lng !== null) {
        $dist = haversine_km($parent_lat, $parent_lng, $lat, $lng);
    }

    $rows[$hid] = [
        'id'             => $hid,
        'hospital_name'  => $row['hospital_name'],
        'license_number' => $row['license_number'],
        'contact_person' => $row['contact_person'] ?? '',
        'phone'          => $row['phone'],
        'address'        => $row['address'],
        'city'           => $row['city'],
        'operating_hours'=> $row['operating_hours'],
        'latitude'       => $lat,
        'longitude'      => $lng,
        'distance_km'    => $dist,
        'avg_rating'     => round((float)$row['avg_rating'], 1),
        'review_count'   => (int)$row['review_count'],
        'total_stock'    => (int)$row['total_stock'],
        'is_demo'        => str_starts_with($row['hospital_name'], '[DEMO]'),
        'vaccines'       => [],
    ];
}

// Fetch vaccine inventory for these hospitals
if (!empty($hosp_ids)) {
    $in_placeholders = implode(',', array_fill(0, count($hosp_ids), '?'));
    $v_sql = "
        SELECT 
            s.hospital_id,
            v.id AS vaccine_id,
            v.vaccine_name,
            v.target_disease,
            s.available_doses,
            s.batch_number,
            s.expiry_date
        FROM hospital_vaccine_stock s
        JOIN vaccines v ON s.vaccine_id = v.id
        WHERE s.hospital_id IN ($in_placeholders)
        ORDER BY v.recommended_age_days ASC
    ";
    $v_stmt = $conn->prepare($v_sql);
    $v_types = str_repeat('i', count($hosp_ids));
    $v_stmt->bind_param($v_types, ...$hosp_ids);
    $v_stmt->execute();
    $v_res = $v_stmt->get_result();

    while ($v = $v_res->fetch_assoc()) {
        $hid = (int)$v['hospital_id'];
        if (isset($rows[$hid])) {
            $rows[$hid]['vaccines'][] = [
                'vaccine_id'      => (int)$v['vaccine_id'],
                'vaccine_name'    => $v['vaccine_name'],
                'target_disease'  => $v['target_disease'],
                'available_doses' => (int)$v['available_doses'],
                'batch_number'    => $v['batch_number'],
                'expiry_date'     => $v['expiry_date'],
            ];
        }
    }
}

// Filter in-memory for radius, specific vaccine_id, and stock availability
$filtered = [];
foreach ($rows as $h) {
    // 1. Distance Radius Filter
    if ($radius_km !== null && $h['distance_km'] !== null) {
        if ($h['distance_km'] > $radius_km) {
            continue;
        }
    }

    // 2. Vaccine ID Filter
    if ($vaccine_id > 0) {
        $has_vaccine = false;
        foreach ($h['vaccines'] as $vac) {
            if ($vac['vaccine_id'] === $vaccine_id && $vac['available_doses'] > 0) {
                $has_vaccine = true;
                break;
            }
        }
        if (!$has_vaccine) {
            continue;
        }
    }

    // 3. Status Filter ('available' only)
    if ($status_filter === 'available') {
        if ($h['total_stock'] <= 0) {
            continue;
        }
    }

    $filtered[] = $h;
}

// Sort results
usort($filtered, function ($a, $b) use ($sort_by, $parent_lat) {
    if ($sort_by === 'nearest' && $parent_lat !== null) {
        if ($a['distance_km'] === null && $b['distance_km'] === null) return 0;
        if ($a['distance_km'] === null) return 1;
        if ($b['distance_km'] === null) return -1;
        return $a['distance_km'] <=> $b['distance_km'];
    } elseif ($sort_by === 'rating') {
        if ($b['avg_rating'] !== $a['avg_rating']) {
            return $b['avg_rating'] <=> $a['avg_rating'];
        }
        return $b['review_count'] <=> $a['review_count'];
    } elseif ($sort_by === 'stock') {
        return $b['total_stock'] <=> $a['total_stock'];
    } else { // 'name'
        return strcasecmp($a['hospital_name'], $b['hospital_name']);
    }
});

echo json_encode([
    'status'       => 'success',
    'total_count'  => count($filtered),
    'user_location'=> $parent_lat !== null ? ['lat' => $parent_lat, 'lng' => $parent_lng] : null,
    'hospitals'    => $filtered,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
