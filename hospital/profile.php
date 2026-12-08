<?php
/**
 * VAXIN — Hospital Management Portal: Facility Profile
 * Manage clinical accreditation details, physical clinic address, and interactive map coordinates
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('hospital');

$hospital_id = $_SESSION['hospital_id'] ?? 0;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $hospital_name = clean_input($_POST['hospital_name'] ?? '');
    $contact_person = clean_input($_POST['contact_person'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $city = clean_input($_POST['city'] ?? '');
    $address = clean_input($_POST['address'] ?? '');
    $operating_hours = clean_input($_POST['operating_hours'] ?? '09:00 AM - 05:00 PM');
    $latitude = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null;
    $longitude = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;

    if (empty($hospital_name) || empty($phone) || empty($city) || empty($address)) {
        $error = 'Hospital name, phone, city and address are required.';
    } else {
        // If coordinates were not explicitly set or picked, attempt server-side geocoding of the address
        if ($latitude === null || $longitude === null) {
            $full_addr = $address . ', ' . $city;
            $geo_url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' . urlencode($full_addr);
            $opts = [
                'http' => [
                    'header' => "User-Agent: VAXIN-Hospital-Portal/1.0\r\n",
                    'timeout' => 4
                ]
            ];
            $ctx = stream_context_create($opts);
            $geo_res = @file_get_contents($geo_url, false, $ctx);
            if ($geo_res) {
                $geo_data = json_decode($geo_res, true);
                if (!empty($geo_data[0]['lat']) && !empty($geo_data[0]['lon'])) {
                    $latitude = (float)$geo_data[0]['lat'];
                    $longitude = (float)$geo_data[0]['lon'];
                }
            }
        }

        $stmt = $conn->prepare("
            UPDATE hospitals 
            SET hospital_name = ?, contact_person = ?, phone = ?, city = ?, address = ?, operating_hours = ?, latitude = ?, longitude = ?
            WHERE id = ?
        ");
        $stmt->bind_param("ssssssddi", $hospital_name, $contact_person, $phone, $city, $address, $operating_hours, $latitude, $longitude, $hospital_id);
        $stmt->execute();
        $_SESSION['user_name'] = $hospital_name;
        set_flash('success', 'Hospital facility profile and registered address updated successfully.');
        redirect('/hospital/profile.php');
    }
}

$stmt = $conn->prepare("
    SELECT h.*, u.email, u.status
    FROM hospitals h
    JOIN users u ON h.user_id = u.id
    WHERE h.id = ?
");
$stmt->bind_param("i", $hospital_id);
$stmt->execute();
$hospital = $stmt->get_result()->fetch_assoc();

$initial_lat = !empty($hospital['latitude']) ? (float)$hospital['latitude'] : 24.8615;
$initial_lng = !empty($hospital['longitude']) ? (float)$hospital['longitude'] : 67.0099;

$page_title = 'Facility Profile — VAXIN';
require_once __DIR__ . '/header.php';
?>

<!-- MapLibre GL JS CSS & JS for In-Page Map Picker -->
<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>

<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="hosp-card p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4 border-bottom pb-3">
                <div class="hosp-ico" style="width: 44px; height: 44px; font-size: 1.3rem;">
                    <i class="bi bi-building"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-1">Facility Profile &amp; Accreditation</h3>
                    <p class="text-muted small mb-0">Update contact details, operating schedules, physical address, and interactive 3D map location.</p>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrf_field() ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="hosp-label">Hospital / Facility Name <span class="text-danger">*</span></label>
                        <input type="text" 
                               name="hospital_name" 
                               class="hosp-input" 
                               required 
                               value="<?= htmlspecialchars($hospital['hospital_name'] ?? '') ?>" 
                               autofocus>
                    </div>
                    <div class="col-md-5">
                        <label class="hosp-label">Medical License Number</label>
                        <input type="text" 
                               class="hosp-input font-monospace bg-light" 
                               readonly 
                               value="<?= htmlspecialchars($hospital['license_number'] ?? '') ?>" 
                               title="Contact Central Health Administration to modify medical license details">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="hosp-label">Official Registered Email</label>
                        <input type="text" 
                               class="hosp-input bg-light" 
                               readonly 
                               value="<?= htmlspecialchars($hospital['email'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="hosp-label">Head Clinician / Contact Person</label>
                        <input type="text" 
                               name="contact_person" 
                               class="hosp-input" 
                               value="<?= htmlspecialchars($hospital['contact_person'] ?? '') ?>" 
                               placeholder="e.g. Dr. Robert Vance, MD">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="hosp-label">Facility Telephone Contact <span class="text-danger">*</span></label>
                        <input type="text" 
                               name="phone" 
                               class="hosp-input" 
                               required 
                               value="<?= htmlspecialchars($hospital['phone'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="hosp-label">Operating / Clinic Hours <span class="text-danger">*</span></label>
                        <input type="text" 
                               name="operating_hours" 
                               class="hosp-input" 
                               required 
                               value="<?= htmlspecialchars($hospital['operating_hours'] ?? '09:00 AM - 05:00 PM') ?>">
                    </div>
                </div>

                <!-- Physical Address & City -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="hosp-label">City / Health District <span class="text-danger">*</span></label>
                        <input type="text" 
                               name="city" 
                               id="inputCity"
                               class="hosp-input" 
                               required 
                               placeholder="e.g. Karachi"
                               value="<?= htmlspecialchars($hospital['city'] ?? '') ?>">
                    </div>
                    <div class="col-md-8">
                        <label class="hosp-label">Physical Clinic / Hospital Address <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" 
                                   name="address" 
                                   id="inputAddress"
                                   class="hosp-input" 
                                   required 
                                   placeholder="e.g. ST-1, Block F, North Nazimabad, Karachi"
                                   value="<?= htmlspecialchars($hospital['address'] ?? '') ?>">
                            <button type="button" class="btn btn-teal px-3" id="btnGeocodeAddress" title="Locate this address on the map below">
                                <i class="bi bi-geo-alt-fill me-1"></i> Locate on Map
                            </button>
                        </div>
                        <small class="text-muted">Whatever address you save here will be displayed to parents on the public map.</small>
                    </div>
                </div>

                <!-- Interactive Map Pin Picker -->
                <div class="p-3 mb-4 rounded-3 border bg-light">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                        <div>
                            <label class="hosp-label mb-0">
                                <i class="bi bi-pin-map-fill text-teal me-1"></i> Exact Map Location Pin (Drag pin to adjust)
                            </label>
                            <small class="text-muted d-block">Drag the red hospital pin to your exact building or clinic entrance.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnDetectGps" style="font-size: 0.78rem;">
                                <i class="bi bi-crosshair me-1"></i> Use Device Current GPS
                            </button>
                        </div>
                    </div>

                    <!-- Map Container -->
                    <div id="hospPickerMap" style="width: 100%; height: 260px; border-radius: 12px; border: 1px solid #d1d8e0; margin-bottom: 12px; background: #e9ecef;"></div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="small text-muted">Latitude</label>
                            <input type="number" 
                                   name="latitude" 
                                   id="inputLat"
                                   step="any" 
                                   class="hosp-input font-monospace" 
                                   placeholder="e.g. 24.86150000" 
                                   value="<?= htmlspecialchars($hospital['latitude'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="small text-muted">Longitude</label>
                            <input type="number" 
                                   name="longitude" 
                                   id="inputLng"
                                   step="any" 
                                   class="hosp-input font-monospace" 
                                   placeholder="e.g. 67.00990000" 
                                   value="<?= htmlspecialchars($hospital['longitude'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <span class="text-muted small">
                        <i class="bi bi-patch-check-fill text-teal me-1"></i> Accreditation Status: <strong><?= ucfirst($hospital['status'] ?? 'Active') ?></strong>
                    </span>
                    <button type="submit" class="btn btn-teal px-4 fw-bold">
                        <i class="bi bi-check2 me-1"></i> Save Profile &amp; Address
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
/**
 * Interactive Hospital Location Picker
 */
const initialLat = <?= $initial_lat ?>;
const initialLng = <?= $initial_lng ?>;

const pickerMap = new maplibregl.Map({
    container: 'hospPickerMap',
    style: 'https://tiles.openfreemap.org/styles/liberty',
    center: [initialLng, initialLat],
    zoom: 14,
    attributionControl: false
});

pickerMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');

// Draggable Hospital Marker
const hospMarker = new maplibregl.Marker({
    draggable: true,
    color: '#147D8A'
})
.setLngLat([initialLng, initialLat])
.addTo(pickerMap);

hospMarker.on('dragend', () => {
    const lngLat = hospMarker.getLngLat();
    document.getElementById('inputLat').value = lngLat.lat.toFixed(8);
    document.getElementById('inputLng').value = lngLat.lng.toFixed(8);
});

// Click map to reposition pin
pickerMap.on('click', (e) => {
    hospMarker.setLngLat(e.lngLat);
    document.getElementById('inputLat').value = e.lngLat.lat.toFixed(8);
    document.getElementById('inputLng').value = e.lngLat.lng.toFixed(8);
});

// "Locate on Map" button from Address input
document.getElementById('btnGeocodeAddress').addEventListener('click', async function() {
    const addr = document.getElementById('inputAddress').value.trim();
    const city = document.getElementById('inputCity').value.trim();
    if (!addr && !city) {
        alert('Please enter an address and city first.');
        return;
    }

    const query = `${addr}, ${city}`;
    const btn = this;
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Locating...';
    btn.disabled = true;

    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`);
        const data = await res.json();
        if (data && data.length > 0) {
            const lat = parseFloat(data[0].lat);
            const lng = parseFloat(data[0].lon);

            document.getElementById('inputLat').value = lat.toFixed(8);
            document.getElementById('inputLng').value = lng.toFixed(8);

            hospMarker.setLngLat([lng, lat]);
            pickerMap.flyTo({ center: [lng, lat], zoom: 15.5, duration: 1200 });
        } else {
            alert(`Could not find the exact location for "${query}". You can drag the pin on the map to place your facility manually.`);
        }
    } catch (e) {
        alert('Location lookup failed. Please drag the pin on the map to set your location manually.');
    } finally {
        btn.innerHTML = origHtml;
        btn.disabled = false;
    }
});

// "Detect Current GPS" button
document.getElementById('btnDetectGps')?.addEventListener('click', function() {
    if (!navigator.geolocation) {
        alert('Geolocation is not supported by your browser.');
        return;
    }
    const btn = this;
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Locating...';
    btn.disabled = true;

    navigator.geolocation.getCurrentPosition(
        function(pos) {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            document.getElementById('inputLat').value = lat.toFixed(8);
            document.getElementById('inputLng').value = lng.toFixed(8);

            hospMarker.setLngLat([lng, lat]);
            pickerMap.flyTo({ center: [lng, lat], zoom: 16, duration: 1200 });

            btn.innerHTML = '<i class="bi bi-check2 text-success me-1"></i> Located!';
            setTimeout(() => { btn.innerHTML = origHtml; btn.disabled = false; }, 2000);
        },
        function(err) {
            alert('Unable to retrieve location: ' + err.message);
            btn.innerHTML = origHtml;
            btn.disabled = false;
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
    );
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
