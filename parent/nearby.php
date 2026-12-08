<?php
/**
 * VAXIN — Parent Portal: Nearby Hospitals & 3D Interactive Map
 * Real-Time Device GPS Geolocation with:
 * - High-Accuracy Browser Geolocation with Live Reverse-Geocoding (shows your exact street/neighborhood)
 * - Continuous Live Tracking (watchPosition)
 * - Interactive Draggable Pin & Tap-to-Place Pin on 3D Map
 * - Prominent Display of Hospital Registered Physical Addresses from Database
 * - Real-Time Haversine Distances, Review Ratings, and Confirmed Vaccine Stock
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;

// Fetch vaccines for filter dropdown
$vaccines_list = $conn->query("SELECT id, vaccine_name FROM vaccines ORDER BY recommended_age_days ASC");

$page_title = 'Nearby Hospitals & 3D Map — VAXIN';
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<!-- MapLibre GL JS CSS & JS for 3D Vector & Building Extrusions -->
<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>

<style>
/* 3D Map Styles & Marker Design */
#nearbyMap {
    width: 100%;
    height: 600px;
    border-radius: 16px;
    border: 1px solid #E5EAF0;
    box-shadow: 0 4px 20px rgba(23, 34, 56, 0.06);
    position: relative;
    overflow: hidden;
    background-color: #e9ecef;
}

.map-controls-floating {
    position: absolute;
    top: 14px;
    right: 14px;
    z-index: 10;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.map-floating-btn {
    background: #FFFFFF;
    color: #172238;
    border: 1px solid #E5EAF0;
    border-radius: 10px;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    box-shadow: 0 3px 8px rgba(0,0,0,0.08);
    transition: all 0.2s ease;
    cursor: pointer;
}
.map-floating-btn:hover {
    background: #147D8A;
    color: #FFFFFF;
    border-color: #147D8A;
    transform: translateY(-2px);
}
.map-floating-btn.active {
    background: #147D8A;
    color: #FFFFFF;
}

/* User Location Pulsing Beacon Marker (Draggable) */
.user-pulse-marker {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #0284c7;
    border: 3.5px solid #FFFFFF;
    box-shadow: 0 0 0 rgba(2, 132, 199, 0.5);
    animation: userPulse 1.8s infinite;
    cursor: grab;
}
.user-pulse-marker:active {
    cursor: grabbing;
    transform: scale(1.15);
}
@keyframes userPulse {
    0% { box-shadow: 0 0 0 0 rgba(2, 132, 199, 0.7); }
    70% { box-shadow: 0 0 0 20px rgba(2, 132, 199, 0); }
    100% { box-shadow: 0 0 0 0 rgba(2, 132, 199, 0); }
}

/* Pin Mode Active Floating Banner */
.map-pin-banner {
    position: absolute;
    top: 14px;
    left: 14px;
    z-index: 10;
    background: rgba(20, 125, 138, 0.95);
    color: #FFFFFF;
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 0.85rem;
    font-weight: 600;
    box-shadow: 0 4px 14px rgba(0,0,0,0.25);
    display: none;
    align-items: center;
    gap: 8px;
}

/* Live Tracking Button Active State */
.btn-live-active {
    background-color: #0284c7 !important;
    color: #FFFFFF !important;
    border-color: #0284c7 !important;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.3) !important;
    animation: livePulseBtn 1.8s infinite;
}
@keyframes livePulseBtn {
    0% { box-shadow: 0 0 0 0 rgba(2, 132, 199, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(2, 132, 199, 0); }
    100% { box-shadow: 0 0 0 0 rgba(2, 132, 199, 0); }
}

/* Hospital Pin Marker */
.hospital-marker-pin {
    width: 38px;
    height: 38px;
    border-radius: 50% 50% 50% 0;
    transform: rotate(-45deg);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.25);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border: 2px solid #FFFFFF;
}
.hospital-marker-pin:hover {
    transform: rotate(-45deg) scale(1.15);
    box-shadow: 0 6px 18px rgba(0,0,0,0.35);
}
.hospital-marker-pin.available {
    background: #147D8A;
}
.hospital-marker-pin.out-of-stock {
    background: #e11d48;
}
.hospital-marker-inner {
    transform: rotate(45deg);
    color: #FFFFFF;
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Maplibre Popup Customization */
.maplibregl-popup-content {
    border-radius: 14px;
    padding: 14px 16px;
    box-shadow: 0 8px 24px rgba(23, 34, 56, 0.16);
    border: 1px solid #E5EAF0;
    font-family: inherit;
    max-width: 330px;
}
.maplibregl-popup-close-button {
    font-size: 1.2rem;
    padding: 4px 8px;
    color: #888;
}

/* Hospital Card List */
.hosp-list-scroll {
    max-height: 600px;
    overflow-y: auto;
    padding-right: 4px;
}
.hosp-item-card {
    border: 1px solid #E5EAF0;
    border-radius: 12px;
    background: #FFFFFF;
    padding: 16px;
    margin-bottom: 12px;
    transition: all 0.25s ease;
    cursor: pointer;
}
.hosp-item-card:hover {
    border-color: #147D8A;
    box-shadow: 0 4px 14px rgba(20, 125, 138, 0.12);
    transform: translateY(-2px);
}
.hosp-item-card.selected {
    border-color: #147D8A;
    background: #f0fdfa;
    box-shadow: 0 4px 16px rgba(20, 125, 138, 0.18);
}
</style>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="vx-card p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="vx-ico" style="background: rgba(20, 125, 138, 0.1); color: #147D8A; width: 48px; height: 48px; font-size: 1.4rem;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-1">Find Vaccination Centers Near You</h3>
                        <p class="text-muted small mb-0">
                            Discover nearby medical facilities on an interactive 3D perspective map using real device GPS. Hospital locations reflect their registered database addresses.
                        </p>
                    </div>
                </div>

                <!-- Geolocation Action Buttons -->
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <button type="button" class="btn btn-teal px-3 py-2 fw-semibold shadow-sm" id="btnNearMe">
                        <i class="bi bi-crosshair me-1"></i> <span id="btnNearMeText">Trace My Live Location</span>
                    </button>
                    <button type="button" class="btn btn-outline-teal px-3 py-2 fw-semibold" id="btnPinMap" title="Click anywhere on the map or drag pin to adjust your exact house/building">
                        <i class="bi bi-pin-map me-1"></i> <span id="btnPinMapText">Pin on Map</span>
                    </button>
                    <button type="button" class="btn btn-outline-teal px-3 py-2 fw-semibold" id="btnLiveTrack" title="Toggle Live GPS Continuous Tracking">
                        <i class="bi bi-broadcast me-1"></i> <span id="btnLiveTrackText">Live Tracking</span>
                    </button>
                    <button type="button" class="btn btn-outline-secondary px-3 py-2" id="btnResetView" title="Reset View">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>
            </div>

            <!-- Instant Area / Neighborhood Search Bar -->
            <div class="row g-2 mt-3 pt-3 border-top align-items-center">
                <div class="col-md-7">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-teal border-end-0"><i class="bi bi-geo-fill"></i></span>
                        <input type="text" id="inputAreaSearch" class="form-control border-start-0" placeholder="Type your area or street (e.g. North Karachi Sector 11-A, Gulshan Block 4, Saddar, Clifton)...">
                        <button type="button" class="btn btn-teal px-3 fw-semibold" id="btnAreaLocate">
                            <i class="bi bi-search me-1"></i> Locate Area
                        </button>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="d-flex align-items-center justify-content-md-end gap-2 text-muted small">
                        <span><i class="bi bi-info-circle text-teal me-1"></i> You can also <strong>drag the blue pin</strong> to your exact gate or street.</span>
                    </div>
                </div>
            </div>

            <!-- Location Status Alert Banner -->
            <div id="locStatusAlert" class="alert alert-info py-2 px-3 small mt-3 mb-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2" style="border-radius: 10px;">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <i class="bi bi-info-circle-fill text-teal fs-6" id="locStatusIcon"></i>
                    <span id="locStatusText">Click <strong>"Trace My Live Location"</strong> to calculate exact distances to accredited hospitals.</span>
                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 d-none" id="btnRetryGps" style="font-size: 0.75rem;">
                        <i class="bi bi-arrow-clockwise me-1"></i> Retry GPS
                    </button>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span id="locAccuracyBadge" class="badge bg-light text-dark border d-none">GPS Accuracy: ±0m</span>
                    <span id="locCoordsBadge" class="badge bg-light text-dark border font-monospace d-none">GPS Pending</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters Bar -->
<div class="vx-card p-3 mb-4">
    <div class="row g-2 align-items-center">
        <!-- Search -->
        <div class="col-lg-3 col-md-6">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" id="filterSearch" class="form-control border-start-0" placeholder="Filter hospital name, address, city...">
            </div>
        </div>

        <!-- Distance Range -->
        <div class="col-lg-2 col-md-6 col-6">
            <select id="filterRadius" class="form-select form-select-sm">
                <option value="">Any Distance</option>
                <option value="5">Within 5 KM</option>
                <option value="10" selected>Within 10 KM</option>
                <option value="20">Within 20 KM</option>
                <option value="50">Within 50 KM</option>
            </select>
        </div>

        <!-- Target Vaccine -->
        <div class="col-lg-3 col-md-6 col-6">
            <select id="filterVaccine" class="form-select form-select-sm">
                <option value="">All Vaccine Antigens</option>
                <?php if ($vaccines_list): ?>
                    <?php while ($v = $vaccines_list->fetch_assoc()): ?>
                        <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['vaccine_name']) ?></option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>

        <!-- Availability Status -->
        <div class="col-lg-2 col-md-6 col-6">
            <select id="filterStatus" class="form-select form-select-sm">
                <option value="all">All Hospitals</option>
                <option value="available" selected>In-Stock Only</option>
            </select>
        </div>

        <!-- Sort By -->
        <div class="col-lg-2 col-md-6 col-6">
            <select id="filterSort" class="form-select form-select-sm">
                <option value="nearest">Nearest First</option>
                <option value="rating">Highest Rated</option>
                <option value="stock">Most Stock</option>
                <option value="name">Name (A-Z)</option>
            </select>
        </div>
    </div>
</div>

<!-- Main 3D Map & Hospital Cards Stage -->
<div class="row g-3">
    <!-- Left Stage: 3D Perspective WebGL Map -->
    <div class="col-lg-8">
        <div id="nearbyMap">
            <!-- Pin Mode Active Floating Banner -->
            <div class="map-pin-banner" id="mapPinBanner">
                <i class="bi bi-cursor-fill"></i> Click anywhere on the map to place your exact location pin
                <button type="button" class="btn btn-close btn-close-white ms-2" style="font-size: 0.65rem;" id="btnClosePinBanner"></button>
            </div>

            <!-- Floating Map Controls -->
            <div class="map-controls-floating">
                <button type="button" class="map-floating-btn active" id="btnToggle3D" title="Toggle 3D Buildings & Pitch (60° / 0°)">
                    <span class="fw-bold" style="font-size: 0.75rem;">3D</span>
                </button>
                <button type="button" class="map-floating-btn" id="btnCompass" title="Reset North">
                    <i class="bi bi-compass"></i>
                </button>
                <button type="button" class="map-floating-btn" id="btnZoomIn" title="Zoom In">
                    <i class="bi bi-plus-lg"></i>
                </button>
                <button type="button" class="map-floating-btn" id="btnZoomOut" title="Zoom Out">
                    <i class="bi bi-dash-lg"></i>
                </button>
                <button type="button" class="map-floating-btn" id="btnRecenter" title="Center on My Location">
                    <i class="bi bi-crosshair"></i>
                </button>
            </div>
        </div>

        <!-- Legend -->
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-2 px-2 small text-muted">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center gap-1">
                    <span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:#0284c7;"></span>
                    <span>Your Location (Draggable Pin)</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:#147D8A;"></span>
                    <span>Available Center (In-Stock)</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:#e11d48;"></span>
                    <span>Zero Stock / Low Inventory</span>
                </div>
            </div>
            <span><i class="bi bi-mouse2 me-1"></i> Right-click & drag or rotate compass to explore 3D city buildings</span>
        </div>
    </div>

    <!-- Right Stage: Nearby Hospital Cards -->
    <div class="col-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-hospital me-1 text-teal"></i> Hospital Facilities
            </h6>
            <span class="badge badge-dark-neutral" id="hospCounter">0 Found</span>
        </div>

        <div class="hosp-list-scroll" id="hospitalList">
            <!-- Dynamic Hospital Cards Rendered Here -->
            <div class="text-center py-5 text-muted">
                <div class="spinner-border spinner-border-sm text-teal mb-2"></div>
                <div>Loading vaccination centers...</div>
            </div>
        </div>
    </div>
</div>

<script>
/**
 * VAXIN Advanced Geolocation & 3D Interactive Map Engine
 */

let userLat = null;
let userLng = null;
let userAccuracy = null;
let watchId = null;
let currentHospitals = [];
let mapMarkers = [];
let userMarker = null;
let is3DMode = true;
let isPinMode = false;
let lastFetchedLat = null;
let lastFetchedLng = null;
let hasCenteredOnHospitals = false;

// Initialize MapLibre GL JS 3D Map
const map = new maplibregl.Map({
    container: 'nearbyMap',
    style: 'https://tiles.openfreemap.org/styles/liberty', // Free open-source vector map with 3D buildings
    center: [0, 20], // Neutral starting world view; automatically frames hospital bounds or GPS
    zoom: 2,
    pitch: 55, // 55-degree 3D perspective tilt
    bearing: -15, // 3D camera rotation angle
    attributionControl: false
});

// Create GeoJSON polygon circle for GPS accuracy
function createGeoJSONCircle(center, radiusInMeters, points = 64) {
    const lat = center[1];
    const lng = center[0];
    const km = radiusInMeters / 1000;
    const ret = [];
    const distanceX = km / (111.320 * Math.cos(lat * Math.PI / 180));
    const distanceY = km / 110.574;

    for (let i = 0; i < points; i++) {
        const theta = (i / points) * (2 * Math.PI);
        const x = distanceX * Math.cos(theta);
        const y = distanceY * Math.sin(theta);
        ret.push([lng + x, lat + y]);
    }
    ret.push(ret[0]);
    return {
        type: 'Feature',
        geometry: {
            type: 'Polygon',
            coordinates: [ret]
        }
    };
}

// Client-side distance calculation in meters
function haversineMetersClient(lat1, lon1, lat2, lon2) {
    const R = 6371000; // Earth radius in meters
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

// Insecure context detection
function checkSecureContext() {
    if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
        const alertBox = document.getElementById('locStatusAlert');
        const statusText = document.getElementById('locStatusText');
        const locIcon = document.getElementById('locStatusIcon');
        alertBox.className = 'alert alert-danger py-2 px-3 small mt-3 mb-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2';
        locIcon.className = 'bi bi-shield-x text-danger fs-6';
        statusText.innerHTML = `<strong>Insecure Connection (HTTP):</strong> Browser GPS requires HTTPS or localhost. You can still use <strong>"Pin on Map"</strong> or type your area above!`;
        return false;
    }
    return true;
}

// Add 3D Building Extrusions once style is loaded
map.on('load', () => {
    checkSecureContext();

    const layers = map.getStyle().layers;
    let labelLayerId;
    for (let i = 0; i < layers.length; i++) {
        if (layers[i].type === 'symbol' && layers[i].layout && layers[i].layout['text-field']) {
            labelLayerId = layers[i].id;
            break;
        }
    }

    if (!map.getLayer('3d-buildings')) {
        try {
            map.addLayer({
                'id': '3d-buildings',
                'source': 'openmaptiles',
                'source-layer': 'building',
                'filter': ['==', 'extrude', 'true'],
                'type': 'fill-extrusion',
                'minzoom': 13,
                'paint': {
                    'fill-extrusion-color': [
                        'interpolate',
                        ['linear'],
                        ['get', 'render_height'],
                        0, '#e2e8f0',
                        50, '#cbd5e1',
                        100, '#94a3b8'
                    ],
                    'fill-extrusion-height': [
                        'interpolate',
                        ['linear'],
                        ['zoom'],
                        13, 0,
                        14, ['get', 'render_height']
                    ],
                    'fill-extrusion-base': ['get', 'render_min_height'],
                    'fill-extrusion-opacity': 0.75
                }
            }, labelLayerId);
        } catch (e) {
            console.log("Vector 3D building note: ", e);
        }
    }

    // Initial Fetch of hospitals
    fetchNearbyHospitals();
});

// Click anywhere on map to set location if in Pin Mode or when desired
map.on('click', (e) => {
    if (isPinMode) {
        updateUserLocationOnMap(e.lngLat.lat, e.lngLat.lng, 10, false, 'Manual Pin Drop (Exact)');
        togglePinMode(false);
    }
});

// Update User Location On Map with Exact Coordinates, Accuracy Ring, & Reverse-Geocoded Street Name
function updateUserLocationOnMap(lat, lng, accuracy = 15, isContinuous = false, sourceLabel = 'Device GPS') {
    userLat = lat;
    userLng = lng;
    userAccuracy = accuracy;

    const alertBox = document.getElementById('locStatusAlert');
    const statusText = document.getElementById('locStatusText');
    const locIcon = document.getElementById('locStatusIcon');
    const coordsBadge = document.getElementById('locCoordsBadge');
    const accuracyBadge = document.getElementById('locAccuracyBadge');
    const retryBtn = document.getElementById('btnRetryGps');
    const btnNearMe = document.getElementById('btnNearMe');
    const btnNearMeText = document.getElementById('btnNearMeText');

    btnNearMe.disabled = false;
    btnNearMeText.textContent = 'Refresh GPS Location';
    retryBtn.classList.add('d-none');

    coordsBadge.classList.remove('d-none');
    coordsBadge.textContent = `GPS: ${userLat.toFixed(5)}, ${userLng.toFixed(5)}`;

    // Evaluate and display accuracy in meters
    accuracyBadge.classList.remove('d-none');
    const roundAcc = Math.round(accuracy);
    if (roundAcc <= 30) {
        accuracyBadge.className = 'badge bg-success-subtle text-success border border-success';
        accuracyBadge.innerHTML = `<i class="bi bi-shield-check me-1"></i> ${sourceLabel} (±${roundAcc}m)`;
    } else if (roundAcc <= 100) {
        accuracyBadge.className = 'badge bg-info-subtle text-info border border-info';
        accuracyBadge.innerHTML = `<i class="bi bi-bullseye me-1"></i> ${sourceLabel} (±${roundAcc}m)`;
    } else {
        accuracyBadge.className = 'badge bg-warning-subtle text-warning border border-warning';
        accuracyBadge.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i> ${sourceLabel} (±${roundAcc}m)`;
    }

    alertBox.className = 'alert alert-success py-2 px-3 small mt-3 mb-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2';
    locIcon.className = 'bi bi-check-circle-fill text-success fs-6';
    statusText.innerHTML = `<strong>Resolving location address...</strong>`;

    // Live Reverse-Geocode: Look up real neighborhood / street name from OpenStreetMap
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${userLat}&lon=${userLng}`)
        .then(r => r.json())
        .then(geo => {
            if (geo && geo.display_name) {
                const parts = geo.display_name.split(',');
                const friendlyLocation = parts.slice(0, 3).join(', ');
                statusText.innerHTML = `<strong>📍 Live Location Verified:</strong> ${escapeHtml(friendlyLocation)} <span class="text-muted">(${sourceLabel})</span>. Nearest hospitals calculated below.`;
            } else {
                statusText.innerHTML = `<strong>📍 Live GPS Active (${sourceLabel}):</strong> Coords ${userLat.toFixed(5)}, ${userLng.toFixed(5)}. Showing nearest centers.`;
            }
        })
        .catch(() => {
            statusText.innerHTML = `<strong>📍 Live GPS Active (${sourceLabel}):</strong> Coords ${userLat.toFixed(5)}, ${userLng.toFixed(5)}. Showing nearest centers.`;
        });

    // Place or Update User Marker (Draggable)
    if (!userMarker) {
        const el = document.createElement('div');
        el.className = 'user-pulse-marker';
        el.title = 'Your Location (Drag to adjust)';

        userMarker = new maplibregl.Marker({
            element: el,
            draggable: true
        })
        .setLngLat([userLng, userLat])
        .setPopup(new maplibregl.Popup({ offset: 12 }).setHTML(`
            <strong>Your Live Location</strong>
            <div class="small text-muted">GPS: ${userLat.toFixed(6)}, ${userLng.toFixed(6)}</div>
            <div class="small text-muted">Source: ${sourceLabel}</div>
            <div class="small text-teal mt-1"><i class="bi bi-arrows-move me-1"></i> Drag to reposition</div>
        `))
        .addTo(map);

        // When user drags the pin and drops it
        userMarker.on('dragend', () => {
            const lngLat = userMarker.getLngLat();
            updateUserLocationOnMap(lngLat.lat, lngLat.lng, 10, false, 'Adjusted Pin Drop');
        });
    } else {
        userMarker.setLngLat([userLng, userLat]);
        userMarker.getPopup().setHTML(`
            <strong>Your Live Location</strong>
            <div class="small text-muted">GPS: ${userLat.toFixed(6)}, ${userLng.toFixed(6)}</div>
            <div class="small text-muted">Source: ${sourceLabel}</div>
            <div class="small text-teal mt-1"><i class="bi bi-arrows-move me-1"></i> Drag to reposition</div>
        `);
    }

    // Place or Update Accuracy Circle on Map
    if (map.getSource('user-accuracy-circle')) {
        map.getSource('user-accuracy-circle').setData(createGeoJSONCircle([userLng, userLat], accuracy));
    } else if (map.isStyleLoaded()) {
        try {
            map.addSource('user-accuracy-circle', {
                type: 'geojson',
                data: createGeoJSONCircle([userLng, userLat], accuracy)
            });
            map.addLayer({
                id: 'user-accuracy-fill',
                type: 'fill',
                source: 'user-accuracy-circle',
                paint: {
                    'fill-color': '#0284c7',
                    'fill-opacity': 0.15
                }
            });
            map.addLayer({
                id: 'user-accuracy-line',
                type: 'line',
                source: 'user-accuracy-circle',
                paint: {
                    'line-color': '#0284c7',
                    'line-width': 1.5,
                    'line-opacity': 0.6
                }
            });
        } catch (e) {
            console.log('Accuracy circle error:', e);
        }
    }

    // Map camera positioning
    if (!isContinuous) {
        map.flyTo({
            center: [userLng, userLat],
            zoom: 15.5, // Street level view
            pitch: 55,
            duration: 1800
        });
    } else {
        // Continuous watch: smooth pan without resetting pitch or user rotation
        map.panTo([userLng, userLat], { duration: 600 });
    }

    // Recalculate hospital distances if initial or moved > 25m
    let shouldFetch = false;
    if (lastFetchedLat === null || lastFetchedLng === null) {
        shouldFetch = true;
    } else {
        const movedMeters = haversineMetersClient(lastFetchedLat, lastFetchedLng, userLat, userLng);
        if (movedMeters > 25) {
            shouldFetch = true;
        }
    }

    if (shouldFetch) {
        lastFetchedLat = userLat;
        lastFetchedLng = userLng;
        fetchNearbyHospitals();
    }
}

// Direct High-Accuracy Geolocation Handler (NO Fake IP Guessing!)
function requestLiveDeviceGps() {
    if (!checkSecureContext()) return;
    if (!navigator.geolocation) {
        alert('Geolocation is not supported by your browser.');
        return;
    }

    const btn = document.getElementById('btnNearMe');
    const btnText = document.getElementById('btnNearMeText');
    const statusText = document.getElementById('locStatusText');
    const alertBox = document.getElementById('locStatusAlert');
    const locIcon = document.getElementById('locStatusIcon');

    btn.disabled = true;
    btnText.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Acquiring GPS...';
    alertBox.className = 'alert alert-info py-2 px-3 small mt-3 mb-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2';
    locIcon.className = 'bi bi-info-circle-fill text-teal fs-6';
    statusText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Contacting device GPS / location sensor for exact live coordinates...';

    // Request direct high-accuracy GPS with full 20s timeout
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            updateUserLocationOnMap(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy, false, 'Device Live GPS');
        },
        (err) => {
            console.warn('High-accuracy GPS attempt note:', err);
            // If satellite GPS times out, attempt Wi-Fi / cell triangulation without guessing
            statusText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Satellite lock slow. Checking Wi-Fi network positioning...';

            navigator.geolocation.getCurrentPosition(
                (pos2) => {
                    updateUserLocationOnMap(pos2.coords.latitude, pos2.coords.longitude, pos2.coords.accuracy, false, 'Wi-Fi Location Sensor');
                },
                (err2) => {
                    handleGeoError(err2);
                },
                { enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 }
            );
        },
        { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
    );
}

// Geolocation Error Handler with Actionable Diagnostics
function handleGeoError(error) {
    const alertBox = document.getElementById('locStatusAlert');
    const statusText = document.getElementById('locStatusText');
    const locIcon = document.getElementById('locStatusIcon');
    const retryBtn = document.getElementById('btnRetryGps');
    const btnNearMe = document.getElementById('btnNearMe');
    const btnNearMeText = document.getElementById('btnNearMeText');

    btnNearMe.disabled = false;
    btnNearMeText.textContent = 'Trace My Live Location';
    retryBtn.classList.remove('d-none');

    alertBox.className = 'alert alert-warning py-2 px-3 small mt-3 mb-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2';
    locIcon.className = 'bi bi-exclamation-triangle-fill text-warning fs-6';

    let msg = 'Unable to trace device location.';
    if (error.code === 1) { // PERMISSION_DENIED
        msg = '<strong>GPS Permission Blocked:</strong> Click the permissions lock icon in your browser address bar and set Location to <strong>Allow</strong>. Or use <strong>"Pin on Map"</strong> or type your area above!';
    } else if (error.code === 2) { // POSITION_UNAVAILABLE
        msg = '<strong>Location Sensor Unavailable:</strong> Device Location Services may be disabled in Windows Settings. Turn ON Location in Windows Settings, or click <strong>"Pin on Map"</strong> or type your neighborhood above!';
    } else if (error.code === 3) { // TIMEOUT
        msg = '<strong>GPS Signal Timeout:</strong> Device took longer than 20s to establish GPS lock. Click "Retry GPS" or type your area in the search box above!';
    }
    statusText.innerHTML = msg;
}

// Pin Mode Toggle: Click on map to place exact pin
function togglePinMode(enable = null) {
    isPinMode = enable !== null ? enable : !isPinMode;
    const banner = document.getElementById('mapPinBanner');
    const btnPin = document.getElementById('btnPinMap');
    const btnPinText = document.getElementById('btnPinMapText');

    if (isPinMode) {
        banner.style.display = 'flex';
        btnPin.classList.add('btn-teal');
        btnPin.classList.remove('btn-outline-teal');
        btnPinText.textContent = 'Cancel Pin Mode';
        map.getCanvas().style.cursor = 'crosshair';
    } else {
        banner.style.display = 'none';
        btnPin.classList.remove('btn-teal');
        btnPin.classList.add('btn-outline-teal');
        btnPinText.textContent = 'Pin on Map';
        map.getCanvas().style.cursor = '';
    }
}

document.getElementById('btnPinMap').addEventListener('click', () => togglePinMode());
document.getElementById('btnClosePinBanner').addEventListener('click', () => togglePinMode(false));

// Area / Neighborhood Geocoder (OpenStreetMap Nominatim)
async function geocodeAreaInput() {
    const input = document.getElementById('inputAreaSearch');
    const query = input.value.trim();
    if (!query) {
        alert('Please enter an area, neighborhood or address to locate.');
        return;
    }

    const btn = document.getElementById('btnAreaLocate');
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Locating...';
    btn.disabled = true;

    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`);
        const data = await res.json();
        if (data && data.length > 0) {
            const lat = parseFloat(data[0].lat);
            const lng = parseFloat(data[0].lon);
            const areaName = data[0].display_name.split(',')[0];
            updateUserLocationOnMap(lat, lng, 30, false, `Area: ${areaName}`);
        } else {
            alert(`Could not find "${query}". Please check spelling or click on the map to pin your exact location.`);
        }
    } catch (e) {
        alert('Geocoding service unavailable. You can click on the map to place your pin directly!');
    } finally {
        btn.innerHTML = origHtml;
        btn.disabled = false;
    }
}

document.getElementById('btnAreaLocate').addEventListener('click', geocodeAreaInput);
document.getElementById('inputAreaSearch').addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
        e.preventDefault();
        geocodeAreaInput();
    }
});

// Trigger Direct Device GPS on button click
document.getElementById('btnNearMe').addEventListener('click', requestLiveDeviceGps);
document.getElementById('btnRetryGps').addEventListener('click', requestLiveDeviceGps);

// Continuous Live Tracking (watchPosition)
document.getElementById('btnLiveTrack').addEventListener('click', function() {
    if (watchId !== null) {
        stopLiveTracking();
    } else {
        startLiveTracking();
    }
});

function startLiveTracking() {
    if (!checkSecureContext()) return;
    if (!navigator.geolocation) {
        alert('Geolocation is not supported by your browser.');
        return;
    }

    const btn = document.getElementById('btnLiveTrack');
    const btnText = document.getElementById('btnLiveTrackText');
    btn.classList.add('btn-live-active');
    btnText.textContent = 'Stop Live Tracking';

    const statusText = document.getElementById('locStatusText');
    statusText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Initializing continuous GPS stream...';

    watchId = navigator.geolocation.watchPosition(
        (position) => {
            updateUserLocationOnMap(
                position.coords.latitude,
                position.coords.longitude,
                position.coords.accuracy,
                true, // continuous pan
                'Continuous Live GPS'
            );
        },
        (error) => {
            handleGeoError(error);
            stopLiveTracking();
        },
        { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 }
    );
}

function stopLiveTracking() {
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
    }
    const btn = document.getElementById('btnLiveTrack');
    const btnText = document.getElementById('btnLiveTrackText');
    btn.classList.remove('btn-live-active');
    btnText.textContent = 'Live Tracking';

    const statusText = document.getElementById('locStatusText');
    statusText.innerHTML = 'Live tracking stopped. Current location and distances remain active.';
}

// Clean up live watch if parent leaves the page
window.addEventListener('beforeunload', () => {
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
    }
});

// Map Floating Controls
document.getElementById('btnToggle3D').addEventListener('click', function() {
    is3DMode = !is3DMode;
    if (is3DMode) {
        map.easeTo({ pitch: 55, duration: 1000 });
        this.classList.add('active');
    } else {
        map.easeTo({ pitch: 0, duration: 1000 });
        this.classList.remove('active');
    }
});

document.getElementById('btnCompass').addEventListener('click', () => {
    map.easeTo({ bearing: 0, duration: 800 });
});

document.getElementById('btnZoomIn').addEventListener('click', () => {
    map.zoomIn();
});

document.getElementById('btnZoomOut').addEventListener('click', () => {
    map.zoomOut();
});

document.getElementById('btnRecenter').addEventListener('click', () => {
    if (userLat && userLng) {
        map.flyTo({
            center: [userLng, userLat],
            zoom: 15.5,
            pitch: is3DMode ? 55 : 0,
            duration: 1500
        });
    } else {
        document.getElementById('btnNearMe').click();
    }
});

document.getElementById('btnResetView').addEventListener('click', () => {
    if (currentHospitals.length > 0) {
        const bounds = new maplibregl.LngLatBounds();
        currentHospitals.forEach(h => {
            if (h.longitude && h.latitude) bounds.extend([h.longitude, h.latitude]);
        });
        map.fitBounds(bounds, { padding: 50, maxZoom: 14, pitch: is3DMode ? 55 : 0, duration: 1200 });
    }
});

// Fetch Hospitals via JSON API
function fetchNearbyHospitals() {
    const searchVal = document.getElementById('filterSearch').value.trim();
    const radiusVal = document.getElementById('filterRadius').value;
    const vaccineVal = document.getElementById('filterVaccine').value;
    const statusVal = document.getElementById('filterStatus').value;
    const sortVal = document.getElementById('filterSort').value;

    let url = `<?= BASE_URL ?>/parent/api_nearby_hospitals.php?status=${encodeURIComponent(statusVal)}&sort=${encodeURIComponent(sortVal)}`;
    if (userLat !== null && userLng !== null) {
        url += `&lat=${userLat}&lng=${userLng}`;
    }
    if (radiusVal) {
        url += `&radius=${radiusVal}`;
    }
    if (vaccineVal) {
        url += `&vaccine_id=${vaccineVal}`;
    }
    if (searchVal) {
        url += `&search=${encodeURIComponent(searchVal)}`;
    }

    fetch(url)
        .then(res => res.json())
        .then(data => {
            currentHospitals = data.hospitals || [];
            renderHospitalMarkers();
            renderHospitalCards();

            // On initial load without GPS: frame all hospitals dynamically
            if (!userLat && !userLng && !hasCenteredOnHospitals && currentHospitals.length > 0) {
                hasCenteredOnHospitals = true;
                const bounds = new maplibregl.LngLatBounds();
                currentHospitals.forEach(h => {
                    if (h.longitude && h.latitude) {
                        bounds.extend([h.longitude, h.latitude]);
                    }
                });
                map.fitBounds(bounds, { padding: 60, maxZoom: 13, pitch: 50, duration: 1200 });
            }
        })
        .catch(err => {
            console.error('Failed to load hospitals:', err);
            document.getElementById('hospitalList').innerHTML = `
                <div class="alert alert-danger small p-3">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Failed to load nearby hospitals. Please refresh the page.
                </div>
            `;
        });
}

// Render 3D Map Markers with Prominent Database Hospital Address
function renderHospitalMarkers() {
    mapMarkers.forEach(m => m.remove());
    mapMarkers = [];

    currentHospitals.forEach((h) => {
        const isAvail = h.total_stock > 0;
        const el = document.createElement('div');
        el.className = `hospital-marker-pin ${isAvail ? 'available' : 'out-of-stock'}`;
        el.innerHTML = `<div class="hospital-marker-inner"><i class="bi bi-hospital"></i></div>`;

        const distanceBadge = h.distance_km !== null
            ? `<span class="badge badge-teal"><i class="bi bi-geo-alt"></i> ${h.distance_km} km away</span>`
            : `<span class="badge bg-light text-muted border">Enable GPS for distance</span>`;

        const stars = h.avg_rating > 0
            ? `<span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> ${h.avg_rating}</span> <span class="text-muted small">(${h.review_count})</span>`
            : `<span class="text-muted small">No reviews yet</span>`;

        const popupHtml = `
            <div>
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <strong class="text-dark fs-6">${escapeHtml(h.hospital_name)}</strong>
                    ${h.is_demo ? '<span class="badge bg-warning text-dark ms-1" style="font-size:0.6rem;">DEMO</span>' : ''}
                </div>
                
                <!-- Exact Database Saved Physical Address -->
                <div class="p-2 mb-2 rounded bg-light border small">
                    <div class="mb-1 text-dark">
                        <i class="bi bi-geo-alt-fill text-teal me-1"></i> <strong>Address:</strong> ${escapeHtml(h.address)}, ${escapeHtml(h.city)}
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted">Distance:</span>
                        <strong class="text-teal">${h.distance_km !== null ? h.distance_km + ' km' : 'GPS needed'}</strong>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted">Available Stock:</span>
                        <strong class="${isAvail ? 'text-teal' : 'text-danger'}">${h.total_stock} doses</strong>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted">Operating Hours:</span>
                        <span>${escapeHtml(h.operating_hours)}</span>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-2">
                    ${distanceBadge}
                    <div class="small">${stars}</div>
                </div>

                ${isAvail
                    ? `<a href="<?= BASE_URL ?>/parent/book.php?hospital_id=${h.id}" class="btn btn-teal btn-sm w-100 fw-semibold">
                        <i class="bi bi-calendar2-plus me-1"></i> Book Appointment
                       </a>`
                    : `<button class="btn btn-secondary btn-sm w-100" disabled>
                        <i class="bi bi-slash-circle me-1"></i> Currently Out of Stock
                       </button>`
                }
            </div>
        `;

        const popup = new maplibregl.Popup({ offset: 18 }).setHTML(popupHtml);

        const marker = new maplibregl.Marker({ element: el })
            .setLngLat([h.longitude, h.latitude])
            .setPopup(popup)
            .addTo(map);

        el.addEventListener('click', () => {
            highlightCard(h.id);
        });

        mapMarkers.push(marker);
    });
}

// Render Hospital Cards in Sidebar List with Prominent Database Saved Address
function renderHospitalCards() {
    const container = document.getElementById('hospitalList');
    const counter = document.getElementById('hospCounter');
    counter.textContent = `${currentHospitals.length} Found`;

    if (currentHospitals.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5 bg-white rounded-3 border p-4">
                <i class="bi bi-hospital fs-1 text-muted d-block mb-2"></i>
                <h6 class="fw-bold text-dark">No Centers Found</h6>
                <p class="text-muted small mb-3">No vaccination facilities match your current distance or filter criteria.</p>
                <button type="button" class="btn btn-outline-teal btn-sm" onclick="resetFilters()">
                    Reset All Filters
                </button>
            </div>
        `;
        return;
    }

    let html = '';
    currentHospitals.forEach(h => {
        const isAvail = h.total_stock > 0;
        const distanceText = h.distance_km !== null
            ? `<span class="badge badge-teal"><i class="bi bi-geo-alt"></i> ${h.distance_km} km away</span>`
            : `<span class="badge bg-light text-muted border"><i class="bi bi-geo"></i> GPS needed</span>`;

        const ratingText = h.avg_rating > 0
            ? `<span class="text-warning fw-semibold"><i class="bi bi-star-fill"></i> ${h.avg_rating}</span> <span class="text-muted small">(${h.review_count})</span>`
            : `<span class="text-muted small">Unrated</span>`;

        let vaccinesListHtml = '';
        if (h.vaccines && h.vaccines.length > 0) {
            const topVaccines = h.vaccines.slice(0, 3);
            vaccinesListHtml = topVaccines.map(v => `
                <span class="badge bg-light text-dark border me-1 mb-1" style="font-size: 0.7rem;">
                    ${escapeHtml(v.vaccine_name)}: <strong>${v.available_doses}</strong>
                </span>
            `).join('');
            if (h.vaccines.length > 3) {
                vaccinesListHtml += `<span class="badge bg-light text-muted border mb-1" style="font-size: 0.7rem;">+${h.vaccines.length - 3} more</span>`;
            }
        } else {
            vaccinesListHtml = '<span class="text-muted small">No specific antigens recorded</span>';
        }

        html += `
            <div class="hosp-item-card" id="card-hosp-${h.id}" onclick="selectHospital(${h.id}, ${h.longitude}, ${h.latitude})">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">
                            ${escapeHtml(h.hospital_name)}
                            ${h.is_demo ? '<span class="badge bg-warning text-dark ms-1" style="font-size:0.6rem;">DEMO</span>' : ''}
                        </h6>
                    </div>
                </div>

                <!-- Database Saved Address Box -->
                <div class="mb-2 p-2 rounded bg-light border-start border-3 border-teal small">
                    <div class="text-muted" style="font-size:0.72rem; letter-spacing:0.3px;">REGISTERED CLINIC ADDRESS:</div>
                    <div class="fw-semibold text-dark"><i class="bi bi-geo-alt-fill text-teal me-1"></i> ${escapeHtml(h.address)}, ${escapeHtml(h.city)}</div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-2">
                    ${distanceText}
                    <div>${ratingText}</div>
                </div>

                <div class="mb-2">
                    <div class="small text-muted mb-1">Available Antigens:</div>
                    <div>${vaccinesListHtml}</div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2">
                    <span class="small ${isAvail ? 'text-teal fw-semibold' : 'text-danger'}">
                        <i class="bi bi-box-seam me-1"></i> ${h.total_stock} Total Doses
                    </span>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-outline-teal btn-sm" onclick="event.stopPropagation(); selectHospital(${h.id}, ${h.longitude}, ${h.latitude})">
                            <i class="bi bi-pin-map"></i> 3D View
                        </button>
                        ${isAvail 
                            ? `<a href="<?= BASE_URL ?>/parent/book.php?hospital_id=${h.id}" class="btn btn-teal btn-sm fw-semibold" onclick="event.stopPropagation()">
                                <i class="bi bi-calendar2-plus me-1"></i> Book
                               </a>`
                            : `<button class="btn btn-secondary btn-sm" disabled onclick="event.stopPropagation()">Out of Stock</button>`
                        }
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

// Select Hospital: Fly 3D Camera & Highlight Card
function selectHospital(id, lng, lat) {
    map.flyTo({
        center: [lng, lat],
        zoom: 16,
        pitch: is3DMode ? 60 : 0,
        bearing: -20,
        duration: 1800
    });

    const idx = currentHospitals.findIndex(h => h.id === id);
    if (idx !== -1 && mapMarkers[idx]) {
        mapMarkers[idx].togglePopup();
    }

    highlightCard(id);
}

function highlightCard(id) {
    document.querySelectorAll('.hosp-item-card').forEach(el => el.classList.remove('selected'));
    const target = document.getElementById(`card-hosp-${id}`);
    if (target) {
        target.classList.add('selected');
        target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function resetFilters() {
    document.getElementById('filterSearch').value = '';
    document.getElementById('filterRadius').value = '10';
    document.getElementById('filterVaccine').value = '';
    document.getElementById('filterStatus').value = 'all';
    document.getElementById('filterSort').value = 'nearest';
    fetchNearbyHospitals();
}

function escapeHtml(text) {
    if (!text) return '';
    return text.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// Attach filter listeners
['filterRadius', 'filterVaccine', 'filterStatus', 'filterSort'].forEach(id => {
    document.getElementById(id).addEventListener('change', fetchNearbyHospitals);
});

let searchDebounce;
document.getElementById('filterSearch').addEventListener('input', () => {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(fetchNearbyHospitals, 300);
});
</script>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
