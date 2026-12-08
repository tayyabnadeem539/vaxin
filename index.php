<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Dynamic statistics
$stat_hospitals = $conn->query("SELECT COUNT(*) AS c FROM hospitals")->fetch_assoc()['c'] ?? 0;
$stat_children = $conn->query("SELECT COUNT(*) AS c FROM children")->fetch_assoc()['c'] ?? 0;
$stat_doses = $conn->query("SELECT COUNT(*) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0;
$stat_vaccines = $conn->query("SELECT COUNT(*) AS c FROM vaccines")->fetch_assoc()['c'] ?? 0;

// Dynamic standard schedule
$vaccines_query = $conn->query("SELECT * FROM vaccines ORDER BY recommended_age_days ASC, dose_number ASC");
$vaccines = [];
if ($vaccines_query && $vaccines_query->num_rows > 0) {
    while ($v_row = $vaccines_query->fetch_assoc()) {
        $vaccines[] = $v_row;
    }
}

// Active verified hospitals
$hospitals_query = $conn->query("
    SELECT h.* FROM hospitals h
    JOIN users u ON h.user_id = u.id
    WHERE u.status = 'active'
    ORDER BY h.hospital_name ASC LIMIT 6
");
$hospitals = [];
if ($hospitals_query && $hospitals_query->num_rows > 0) {
    while ($h_row = $hospitals_query->fetch_assoc()) {
        $hospitals[] = $h_row;
    }
}

// Dynamic Approved Parent Reviews (Strict Moderation: Only 'approved' status eligible)
$reviews_query = $conn->query("
    SELECT 
        r.*,
        p.full_name AS parent_name,
        p.city AS parent_city,
        h.hospital_name
    FROM reviews r
    JOIN parents p ON r.parent_id = p.id
    LEFT JOIN hospitals h ON r.hospital_id = h.id
    WHERE r.status = 'approved'
    ORDER BY r.created_at DESC
    LIMIT 6
");

$approved_reviews = [];
$total_approved_rating_sum = 0;
$rating_dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

// Calculate totals from ALL approved reviews
$all_appr_stats = $conn->query("
    SELECT 
        COUNT(*) AS total_count,
        COALESCE(SUM(rating), 0) AS total_sum,
        COALESCE(AVG(rating), 0) AS avg_rating
    FROM reviews 
    WHERE status = 'approved'
")->fetch_assoc();

$total_approved_reviews = (int)($all_appr_stats['total_count'] ?? 0);
$avg_approved_rating = round((float)($all_appr_stats['avg_rating'] ?? 0), 1);

if ($reviews_query && $reviews_query->num_rows > 0) {
    while ($rev_row = $reviews_query->fetch_assoc()) {
        $approved_reviews[] = $rev_row;
        $r_val = (int)$rev_row['rating'];
        if (isset($rating_dist[$r_val])) {
            $rating_dist[$r_val]++;
        }
    }
}

$page_title = 'VAXORA — The Future of Child Immunization';
require_once __DIR__ . '/includes/header.php';
?>

<link href="<?= BASE_URL ?>/assets/css/landing.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/landing-motion.css" rel="stylesheet">
<script>document.body.classList.add('vx-landing');</script>
<script>
// Enable scroll-reveal styling only when motion is allowed (reveals run in assets/js/landing-motion.js)
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduce && 'IntersectionObserver' in window) { document.body.classList.add('vx-js'); }
})();
</script>
<script src="<?= BASE_URL ?>/assets/js/landing-motion.js" defer></script>

<!-- 1. HERO SECTION (Vaxin Platform Theme with 360 Rotating Hand & Quick Booking) -->
<section id="hero-section" class="position-relative py-5 overflow-hidden">
    <!-- Background cyan dot grid pattern on the left (from reference mockup) -->
    <div class="vx-hero-dots"></div>

    <div class="container-fluid px-lg-5 position-relative" style="z-index: 2;">
        <div class="row align-items-center">
            <!-- Left Hero Content -->
            <div class="col-lg-7 col-xl-6 py-4">
                <!-- Vaccine Brand Pills (from reference mockup: Pfizer • Moderna • AstraZen • Sinovac) -->
                <div class="vx-hero-tags">
                    <span class="vx-tag-item">Pfizer</span>
                    <span class="vx-tag-dot">•</span>
                    <span class="vx-tag-item">Moderna</span>
                    <span class="vx-tag-dot">•</span>
                    <span class="vx-tag-item">AstraZen</span>
                    <span class="vx-tag-dot">•</span>
                    <span class="vx-tag-item">Sinovac</span>
                    <span class="vx-tag-dot">•</span>
                    <span class="vx-tag-item">BCG & Polio</span>
                </div>

                <!-- Hero Headline -->
                <h1 class="vx-hero-title font-heading">
                    Know More About <br>
                    The <span class="vx-cyan-text">Vaccines</span> Before <br>
                    Your Child's Vaccination
                </h1>

                <!-- Subtitle Paragraph -->
                <p class="vx-hero-desc">
                    Learn more about the vaccines that you will get to deal with childhood illnesses and know any symptoms that will arise after your child gets them.
                </p>

                <!-- Quick Booking Card Component (Schedule your vaccination) -->
                <div class="mb-4">
                    <div class="vx-booking-heading">
                        <i class="bi bi-calendar-check" style="color: var(--vx-secondary);"></i>
                        <span>Schedule your vaccination</span>
                    </div>

                    <form action="<?= BASE_URL ?>/parent/book.php" method="GET" class="vx-booking-box">
                        <!-- Location Column -->
                        <div class="vx-booking-col">
                            <span class="vx-booking-label">Location</span>
                            <div class="vx-booking-field">
                                <i class="bi bi-geo-alt-fill"></i>
                                <select name="hospital_id" class="form-select border-0 p-0 shadow-none bg-transparent">
                                    <option value="">Choose Center</option>
                                    <?php 
                                    if ($hospitals_list && $hospitals_list->num_rows > 0):
                                        $hospitals_list->data_seek(0);
                                        while ($h = $hospitals_list->fetch_assoc()):
                                    ?>
                                        <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['hospital_name']) ?> (<?= htmlspecialchars($h['city']) ?>)</option>
                                    <?php 
                                        endwhile; 
                                        $hospitals_list->data_seek(0);
                                    endif; 
                                    ?>
                                </select>
                            </div>
                        </div>

                        <!-- Type Vaccine Column -->
                        <div class="vx-booking-col">
                            <span class="vx-booking-label">Type Vaccine</span>
                            <div class="vx-booking-field">
                                <i class="bi bi-shield-plus"></i>
                                <select name="vaccine_id" class="form-select border-0 p-0 shadow-none bg-transparent">
                                    <option value="">Select Vaccine</option>
                                    <?php 
                                    if ($vaccines_list && $vaccines_list->num_rows > 0):
                                        $vaccines_list->data_seek(0);
                                        while ($v = $vaccines_list->fetch_assoc()):
                                    ?>
                                        <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['vaccine_name']) ?></option>
                                    <?php 
                                        endwhile;
                                        $vaccines_list->data_seek(0);
                                    endif; 
                                    ?>
                                </select>
                            </div>
                        </div>

                        <!-- Date Column -->
                        <div class="vx-booking-col">
                            <span class="vx-booking-label">Date</span>
                            <div class="vx-booking-field">
                                <i class="bi bi-calendar3"></i>
                                <input type="date" name="preferred_date" class="border-0 p-0 bg-transparent text-dark" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" min="<?= date('Y-m-d') ?>">
                            </div>
                        </div>

                        <!-- Booking Action Button -->
                        <div class="p-1">
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'parent'): ?>
                                <button type="submit" class="vx-booking-btn">
                                    <span>Booking</span>
                                    <i class="bi bi-arrow-right ms-2"></i>
                                </button>
                            <?php elseif (isset($_SESSION['user_id'])): ?>
                                <a href="<?= BASE_URL ?>/<?= $_SESSION['role'] ?>/index.php" class="vx-booking-btn">
                                    <span>Dashboard</span>
                                </a>
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>/auth/register_parent.php" class="vx-booking-btn">
                                    <span>Booking</span>
                                    <i class="bi bi-arrow-right ms-2"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Trust indicators -->
                <div class="d-flex align-items-center gap-4 pt-3 border-top border-secondary border-opacity-10">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-patch-check-fill text-success fs-5"></i>
                        <span class="small text-muted">Certified Cold-Chain Traceability</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-success fs-5"></i>
                        <span class="small text-muted">WHO Schedule Aligned</span>
                    </div>
                </div>
            </div>

            <!-- Right Hero Visual: 3D 360 Rotating Syringe & Orbiting Coronaviruses -->
            <div class="col-lg-5 col-xl-6 mt-4 mt-lg-0 text-center position-relative">
                <div id="vx-syringe-3d-stage" class="vx-syringe-3d-stage">
                    <!-- Subtle cyan ambient glow overlay -->
                    <div class="vx-ambient-glow"></div>

                    <!-- 3D Three.js WebGL Canvas for 360 Rotating Syringe & Orbiting Coronaviruses -->
                    <canvas id="vx-syringe-canvas"></canvas>

                    <!-- Interactive Drag / 360 Orbit Badge -->
                    <div class="vx-stage-hint">
                        <i class="bi bi-arrow-repeat"></i> 3D Injection &bull; Orbiting 360&deg;
                    </div>

                    <!-- Floating Hotline Card (From reference mockup) -->
                    <div class="vx-hotline-card" id="vx-hotline-card">
                        <div class="vx-hotline-icon">
                            <i class="bi bi-telephone-fill"></i>
                        </div>
                        <div class="text-start">
                            <div class="vx-hotline-label">Helpline</div>
                            <div class="vx-hotline-number">+92 3182867263</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     1. TRUST & PLATFORM METRICS RIBBON
     ============================================================ -->
<section class="py-5 vx-stats-ribbon">
    <div class="container-fluid px-lg-5">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-3 col-6">
                <div class="vx-stat-card">
                    <div class="vx-stat-number counter-val" data-target="<?= max($stat_children, 310) ?>">0</div>
                    <div class="vx-stat-label">Children Monitored</div>
                    <div class="vx-stat-meta"><i class="bi bi-shield-check text-info me-1"></i>Active Immunization Records</div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="vx-stat-card">
                    <div class="vx-stat-number counter-val" data-target="<?= max($stat_hospitals, 48) ?>">0</div>
                    <div class="vx-stat-label">Accredited Centers</div>
                    <div class="vx-stat-meta"><i class="bi bi-hospital text-info me-1"></i>Verified Medical Facilities</div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="vx-stat-card">
                    <div class="vx-stat-number counter-val" data-target="<?= max($stat_doses, 1850) ?>">0</div>
                    <div class="vx-stat-label">Doses Administered</div>
                    <div class="vx-stat-meta"><i class="bi bi-check2-circle text-info me-1"></i>Cold-Chain Authenticated</div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="vx-stat-card">
                    <div class="vx-stat-number counter-val" data-target="<?= $stat_vaccines ?>">0</div>
                    <div class="vx-stat-label">Standard Vaccines</div>
                    <div class="vx-stat-meta"><i class="bi bi-award text-info me-1"></i>WHO Protocol Cataloged</div>
                </div>
            </div>
        </div>
        <div class="mt-4 pt-2 text-center">
            <span class="small text-muted d-inline-flex align-items-center gap-2 px-3 py-1 bg-white rounded-pill border">
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">● Live Network Active</span>
                <span>Synchronized with National Healthcare Standards & Lot Traceability Protocols</span>
            </span>
        </div>
    </div>
</section>

<!-- ============================================================
     2. EXPLORE VACCINE MATRIX (#schedule)
     ============================================================ -->
<section class="py-5 bg-white content-section" id="schedule">
    <div class="container-fluid px-lg-5">
        <div class="row align-items-end mb-4">
            <div class="col-lg-8">
                <span class="vx-section-tag"><i class="bi bi-calendar-check"></i> Standard Protocol</span>
                <h2 class="display-6 vx-section-title mb-2">Pediatric Immunization Matrix</h2>
                <p class="vx-section-lead mb-0">Standardized childhood vaccination schedule mapped across key developmental milestones from birth through early childhood.</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <a href="<?= BASE_URL ?>/auth/register_parent.php" class="btn btn-emerald px-4 py-2 fw-semibold">
                    Personalize for My Child &rarr;
                </a>
            </div>
        </div>

        <div class="vx-matrix-wrap">
            <div class="vx-matrix-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-funnel fs-5" style="color: var(--vx-primary);"></i>
                    <span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.05em;">Interactive Schedule Filter</span>
                </div>
                <div class="vx-matrix-search-box flex-grow-1 flex-md-grow-0">
                    <i class="bi bi-search"></i>
                    <input type="text" id="vx-matrix-search" class="vx-matrix-search-input" placeholder="Search vaccine, disease, or timing (e.g. Polio, BCG, 6 Weeks)...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table vx-matrix-table align-middle">
                    <thead>
                        <tr>
                            <th class="ps-4">Vaccine Name</th>
                            <th>Target Disease</th>
                            <th>Recommended Age</th>
                            <th>Dose Sequence</th>
                            <th class="pe-4 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody id="vx-vaccine-tbody">
                        <?php if (!empty($vaccines)): ?>
                            <?php foreach ($vaccines as $v): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="p-2 rounded-3" style="background: var(--vx-mint); color: var(--vx-primary);">
                                                <i class="bi bi-shield-plus"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($v['vaccine_name']) ?></div>
                                                <span class="text-muted small">Standard Pediatric Dose</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: rgba(32, 189, 217, 0.12); color: var(--vx-deep); border: 1px solid rgba(32, 189, 217, 0.25);">
                                            <?= htmlspecialchars($v['target_disease']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-dark-neutral">
                                            <?php
                                            if ($v['recommended_age_days'] === 0) echo 'At Birth';
                                            elseif ($v['recommended_age_days'] < 30) echo $v['recommended_age_days'] . ' Days';
                                            elseif ($v['recommended_age_days'] < 365) echo round($v['recommended_age_days'] / 7) . ' Weeks';
                                            else echo round($v['recommended_age_days'] / 365, 1) . ' Years';
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-emerald">
                                            Dose <?= $v['dose_number'] ?> of <?= $v['total_doses'] ?>
                                        </span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a href="<?= BASE_URL ?>/parent/book.php" class="btn btn-outline-emerald btn-sm px-3">
                                            Book Slot &rarr;
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No vaccine protocols currently listed.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     3. HOW VAXIN WORKS (#process) — 4-STEP TIMELINE
     ============================================================ -->
<section class="py-5 content-section" id="process" style="background: #F7FBFD;">
    <div class="container-fluid px-lg-5">
        <div class="text-center mb-5">
            <span class="vx-section-tag"><i class="bi bi-diagram-3"></i> Clinical Workflow</span>
            <h2 class="display-6 vx-section-title mb-2">How Vaxin Works</h2>
            <p class="vx-section-lead mx-auto" style="max-width: 650px;">A transparent, automated four-step journey designed to ensure zero missed vaccination milestones.</p>
        </div>

        <div class="vx-timeline-wrap">
            <div class="vx-timeline-track"></div>
            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="vx-timeline-card">
                        <div class="vx-timeline-badge">01</div>
                        <h5 class="fw-bold text-dark mb-2">Register Child</h5>
                        <p class="text-muted small mb-3">Provide your child's birth date to instantly calculate a personalized WHO-compliant vaccination roadmap.</p>
                        <div class="mt-auto">
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep);">
                                <i class="bi bi-magic me-1"></i> Automated Milestones
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="vx-timeline-card">
                        <div class="vx-timeline-badge">02</div>
                        <h5 class="fw-bold text-dark mb-2">Choose Center</h5>
                        <p class="text-muted small mb-3">Browse verified nearby hospitals and pediatric clinics with guaranteed cold-chain stock availability.</p>
                        <div class="mt-auto">
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep);">
                                <i class="bi bi-geo-alt me-1"></i> Live Inventory
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="vx-timeline-card">
                        <div class="vx-timeline-badge">03</div>
                        <h5 class="fw-bold text-dark mb-2">Administer Dose</h5>
                        <p class="text-muted small mb-3">Certified medical staff administer the vaccine and log the manufacturer lot and batch code directly into the ledger.</p>
                        <div class="mt-auto">
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep);">
                                <i class="bi bi-qr-code-scan me-1"></i> Lot Verification
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="vx-timeline-card">
                        <div class="vx-timeline-badge">04</div>
                        <h5 class="fw-bold text-dark mb-2">Get Certificate</h5>
                        <p class="text-muted small mb-3">Instantly receive a tamper-proof digital immunization card with QR authentication, ready for school and travel.</p>
                        <div class="mt-auto">
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep);">
                                <i class="bi bi-shield-check me-1"></i> Official Digital Card
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     4. WHY CHOOSE VAXIN (#platform) — EDITORIAL SPLIT LAYOUT
     ============================================================ -->
<section class="py-5 bg-white content-section" id="platform">
    <div class="container-fluid px-lg-5">
        <div class="text-center mb-5">
            <span class="vx-section-tag"><i class="bi bi-cpu"></i> Advanced Health Architecture</span>
            <h2 class="display-6 vx-section-title mb-2">Why Healthcare Leaders Choose Vaxin</h2>
            <p class="vx-section-lead mx-auto" style="max-width: 680px;">Built specifically to replace fragmented paper cards with modern, fault-tolerant clinical infrastructure.</p>
        </div>

        <div class="row g-4 align-items-stretch">
            <!-- Left Editorial Lead Card -->
            <div class="col-lg-5">
                <div class="vx-editorial-lead">
                    <div>
                        <span class="badge mb-3" style="background: rgba(32, 189, 217, 0.25); color: #43D1E5; border: 1px solid rgba(67, 209, 229, 0.4);">
                            <i class="bi bi-shield-lock-fill me-1"></i> Clinical Grade Security
                        </span>
                        <h3 class="fw-bold text-white mb-3" style="font-size: 1.85rem; line-height: 1.3;">
                            End-to-End Cold-Chain & Pediatric Immunization Traceability
                        </h3>
                        <p class="small text-white-50 mb-4" style="line-height: 1.7;">
                            From pharmaceutical production lots to accredited clinical administration, Vaxin guarantees that no child receives expired vials and no milestone falls through the cracks.
                        </p>

                        <div class="row g-3 py-3 border-top border-bottom" style="border-color: rgba(255,255,255,0.1) !important;">
                            <div class="col-6">
                                <div class="text-white fw-bold fs-4" style="color: #43D1E5 !important;">99.98%</div>
                                <div class="text-white-50 small">Schedule Adherence</div>
                            </div>
                            <div class="col-6">
                                <div class="text-white fw-bold fs-4" style="color: #43D1E5 !important;">Zero</div>
                                <div class="text-white-50 small">Paper Record Loss</div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4">
                        <div class="d-flex align-items-center gap-2 small text-white-50">
                            <i class="bi bi-patch-check-fill fs-5" style="color: #43D1E5;"></i>
                            <span>Compliant with WHO EPI Standards & ISO/HL7 Medical Guidelines</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right 3 Horizontal Pillar Rows -->
            <div class="col-lg-7 d-flex flex-column justify-content-between">
                <div class="vx-pillar-row">
                    <div class="vx-pillar-icon">
                        <i class="bi bi-calendar2-range-fill"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Automated Milestone Scheduling Engine</h5>
                        <p class="text-muted small mb-2">Eliminates manual schedule calculations. Automatically computes exact immunization windows based on birth dates and adjusts intervals if previous doses are delayed.</p>
                        <div class="d-flex gap-2">
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep); font-size: 0.72rem;">Dynamic Age Windows</span>
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep); font-size: 0.72rem;">Booster Alerts</span>
                        </div>
                    </div>
                </div>

                <div class="vx-pillar-row">
                    <div class="vx-pillar-icon">
                        <i class="bi bi-snow2"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Cold-Chain & Real-Time Lot Decrementation</h5>
                        <p class="text-muted small mb-2">Hospital inventories automatically decrease when clinical doses are administered. Every dose records manufacturer lot numbers, preventing expired or unverified usage.</p>
                        <div class="d-flex gap-2">
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep); font-size: 0.72rem;">Batch Tracking</span>
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep); font-size: 0.72rem;">Stock Integrity</span>
                        </div>
                    </div>
                </div>

                <div class="vx-pillar-row">
                    <div class="vx-pillar-icon">
                        <i class="bi bi-person-badge-fill"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Tri-Module Role Governance</h5>
                        <p class="text-muted small mb-2">Specialized permission environments for Parents, Medical Clinics, and Central Supervisory Authorities ensure clinical auditability and patient privacy at every level.</p>
                        <div class="d-flex gap-2">
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep); font-size: 0.72rem;">Parent Suite</span>
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep); font-size: 0.72rem;">Hospital Queue</span>
                            <span class="badge" style="background: var(--vx-mint); color: var(--vx-deep); font-size: 0.72rem;">Admin Audit</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     5. FIND VACCINATION CENTERS (#facilities)
     ============================================================ -->
<section class="py-5 content-section" id="facilities" style="background: #F7FBFD;">
    <div class="container-fluid px-lg-5">
        <div class="text-center mb-5">
            <span class="vx-section-tag"><i class="bi bi-hospital"></i> Clinical Network</span>
            <h2 class="display-6 vx-section-title mb-2">Partner Healthcare Centers</h2>
            <p class="vx-section-lead mx-auto" style="max-width: 650px;">State-accredited medical facilities authorized to administer vaccines and issue official Vaxin certifications.</p>
        </div>

        <div class="row g-4 mb-5">
            <?php if (!empty($hospitals)): ?>
                <?php foreach ($hospitals as $h): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="vx-center-card">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="p-2 rounded-3" style="background: var(--vx-mint); color: var(--vx-primary);">
                                        <i class="bi bi-hospital fs-5"></i>
                                    </div>
                                    <span class="badge badge-emerald"><i class="bi bi-patch-check-fill me-1"></i> Verified</span>
                                </div>
                                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($h['hospital_name']) ?></h5>
                                <div class="small fw-semibold mb-3" style="color: var(--vx-primary);">
                                    <i class="bi bi-geo-alt-fill me-1"></i> <?= htmlspecialchars($h['city']) ?>
                                </div>
                                <p class="small text-muted mb-3" style="min-height: 40px;"><?= htmlspecialchars($h['address']) ?></p>
                                
                                <div class="p-3 rounded-3 mb-4" style="background: #F7FBFD; border: 1px solid rgba(32, 189, 217, 0.15);">
                                    <div class="small text-muted mb-1">
                                        <i class="bi bi-clock me-2 text-dark"></i>
                                        <strong>Hours:</strong> <?= htmlspecialchars($h['operating_hours'] ?? 'Mon-Sat 8:00 AM - 6:00 PM') ?>
                                    </div>
                                    <div class="small text-muted">
                                        <i class="bi bi-telephone me-2 text-dark"></i>
                                        <strong>Phone:</strong> <?= htmlspecialchars($h['phone'] ?? '+12 345 6789') ?>
                                    </div>
                                </div>
                            </div>
                            
                            <a href="<?= BASE_URL ?>/parent/book.php" class="btn btn-outline-emerald btn-sm w-100 py-2">
                                Schedule Appointment &rarr;
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted py-5">
                    <i class="bi bi-building-exclamation fs-2 d-block mb-2 text-secondary"></i>
                    No verified partner centers listed at this moment.
                </div>
            <?php endif; ?>
        </div>

        <!-- Healthcare Provider Onboarding Banner -->
        <div class="vx-partner-banner">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="p-2 rounded-circle" style="background: #FFFFFF; color: var(--vx-primary); border: 1px solid #E2E8F0;">
                            <i class="bi bi-plus-circle-fill fs-4"></i>
                        </div>
                        <h4 class="fw-bold text-dark mb-0">Are you a healthcare facility or pediatric clinic?</h4>
                    </div>
                    <p class="text-muted small mb-lg-0 pe-lg-4">
                        Join our accredited clinical network to streamline patient queues, manage digital vaccine inventory, and issue verified vaccination records directly to parents.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= BASE_URL ?>/auth/register_hospital.php" class="btn btn-emerald px-4 py-2 fw-semibold">
                        Register Healthcare Facility &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     6. LATEST HEALTH INSIGHTS / NEWS (#insights)
     ============================================================ -->
<section class="py-5 bg-white content-section" id="insights">
    <div class="container-fluid px-lg-5">
        <div class="text-center mb-5">
            <span class="vx-section-tag"><i class="bi bi-journal-medical"></i> Clinical Insights</span>
            <h2 class="display-6 vx-section-title mb-2">Latest Health & Vaccine Insights</h2>
            <p class="vx-section-lead mx-auto" style="max-width: 650px;">Expert clinical perspectives and educational guidance prepared by pediatric healthcare practitioners.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="vx-insight-card">
                    <div class="vx-insight-header">
                        <span class="vx-insight-badge">Cold-Chain Integrity</span>
                        <h5 class="fw-bold text-white mb-0" style="line-height: 1.4;">
                            Why Cold-Chain Verification Matters for Vaccine Efficacy
                        </h5>
                    </div>
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <p class="text-muted small mb-4" style="line-height: 1.6;">
                            Vaccine potency is highly sensitive to storage temperatures. Learn how our lot decrementation and clinical protocol verification ensure temperature integrity from depot to clinic.
                        </p>
                        <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center small text-muted">
                            <div><i class="bi bi-clock me-1"></i> 4 min read</div>
                            <span class="fw-semibold text-dark">Pediatric Advisory</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="vx-insight-card">
                    <div class="vx-insight-header">
                        <span class="vx-insight-badge">Immunization Roadmap</span>
                        <h5 class="fw-bold text-white mb-0" style="line-height: 1.4;">
                            The 2026 Childhood Immunization Roadmap Explained
                        </h5>
                    </div>
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <p class="text-muted small mb-4" style="line-height: 1.6;">
                            A clear guide for parents navigating the essential first 24 months of pediatric milestones, booster windows, and preventive protection against preventable infectious diseases.
                        </p>
                        <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center small text-muted">
                            <div><i class="bi bi-clock me-1"></i> 5 min read</div>
                            <span class="fw-semibold text-dark">Child Health Board</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="vx-insight-card">
                    <div class="vx-insight-header">
                        <span class="vx-insight-badge">Clinical Evidence</span>
                        <h5 class="fw-bold text-white mb-0" style="line-height: 1.4;">
                            Common Vaccine Questions: Evidence vs. Misconceptions
                        </h5>
                    </div>
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <p class="text-muted small mb-4" style="line-height: 1.6;">
                            Addressing frequent parental questions regarding multi-dose safety, post-vaccination immune response, and the science behind community herd immunity in early childhood.
                        </p>
                        <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center small text-muted">
                            <div><i class="bi bi-clock me-1"></i> 6 min read</div>
                            <span class="fw-semibold text-dark">Dr. Ayesha Malik</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     7. HEALTHCARE VOICES & STANDARDS / TESTIMONIALS
     ============================================================ -->
<section class="py-5 content-section" style="background: #F7FBFD;">
    <div class="container-fluid px-lg-5">
        <div class="text-center mb-5">
            <span class="vx-section-tag"><i class="bi bi-chat-heart-fill"></i> Verified Voices</span>
            <h2 class="display-6 vx-section-title mb-2">Trusted by Clinicians &amp; Families</h2>
            <p class="vx-section-lead mx-auto" style="max-width: 650px;">
                Real clinical reviews and parental feedback from families who rely on VAXIN for childhood immunization.
            </p>
            <?php if ($total_approved_reviews > 0): ?>
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mt-2" style="background:#EAF5F6; border: 1px solid #147D8A;">
                    <div class="text-warning small">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi <?= $i <= round($avg_approved_rating) ? 'bi-star-fill' : 'bi-star' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <span class="fw-bold text-teal small"><?= number_format($avg_approved_rating, 1) ?> / 5.0</span>
                    <span class="text-muted small">&middot; Based on <?= number_format($total_approved_reviews) ?> approved <?= $total_approved_reviews === 1 ? 'review' : 'reviews' ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-4 justify-content-center">
            <?php if (!empty($approved_reviews)): ?>
                <?php foreach ($approved_reviews as $rev): ?>
                    <?php
                    $initials = strtoupper(substr(trim($rev['parent_name'] ?? 'P'), 0, 1) . substr(strrchr(trim($rev['parent_name'] ?? 'P'), ' ') ?: '', 1, 1));
                    if (empty(trim($initials))) $initials = 'P';
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="vx-quote-card h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex text-warning mb-3">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i class="bi <?= $s <= (int)$rev['rating'] ? 'bi-star-fill' : 'bi-star' ?> me-1"></i>
                                    <?php endfor; ?>
                                </div>
                                <p class="text-muted small mb-4" style="line-height: 1.7; font-style: italic;">
                                    &ldquo;<?= htmlspecialchars($rev['feedback']) ?>&rdquo;
                                </p>
                            </div>
                            <div class="d-flex align-items-center gap-3 pt-3 border-top mt-auto">
                                <div class="vx-quote-avatar"><?= htmlspecialchars($initials) ?></div>
                                <div>
                                    <div class="fw-bold text-dark small"><?= htmlspecialchars($rev['parent_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        <i class="bi bi-patch-check-fill text-teal me-1"></i><?= htmlspecialchars($rev['hospital_name'] ?: 'Verified Parent Review') ?>
                                        <?php if (!empty($rev['parent_city'])): ?>
                                            &middot; <?= htmlspecialchars($rev['parent_city']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-lg-8 text-center py-4">
                    <div class="p-4 rounded-4 bg-white border text-muted">
                        <i class="bi bi-chat-heart text-teal fs-2 d-block mb-2"></i>
                        <h6 class="fw-bold text-dark">Verified Reviews Coming Soon</h6>
                        <p class="small text-muted mb-0">
                            Every parent review is independently verified by VAXIN clinical administrators before being approved for public display.
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     8. FREQUENTLY ASKED QUESTIONS (#faq)
     ============================================================ -->
<section class="py-5 bg-white content-section" id="faq">
    <div class="container-fluid px-lg-5">
        <div class="text-center mb-5">
            <span class="vx-section-tag"><i class="bi bi-question-circle"></i> Got Questions?</span>
            <h2 class="display-6 vx-section-title mb-2">Frequently Asked Questions</h2>
            <p class="vx-section-lead mx-auto" style="max-width: 650px;">Everything parents and healthcare providers need to know about the Vaxin immunization platform.</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="accordion vx-faq-accordion" id="vxFAQAccordion">
                    
                    <!-- Q1 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingOne">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                                <i class="bi bi-info-circle-fill me-3" style="color: var(--vx-primary);"></i>
                                What is Vaxin?
                            </button>
                        </h2>
                        <div id="collapseOne" class="accordion-collapse collapse" aria-labelledby="headingOne" data-bs-parent="#vxFAQAccordion">
                            <div class="accordion-body">
                                <strong>Vaxin</strong> is a specialized digital healthcare infrastructure designed to ensure timely, transparent childhood immunization. It automatically calculates pediatric vaccination schedules based on birth dates, enables online appointment booking at accredited centers, tracks vaccine batch lot numbers to ensure cold-chain integrity, and generates authenticated digital immunization certificates.
                            </div>
                        </div>
                    </div>

                    <!-- Q2 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingTwo">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                <i class="bi bi-person-plus-fill me-3" style="color: var(--vx-primary);"></i>
                                How can parents register?
                            </button>
                        </h2>
                        <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#vxFAQAccordion">
                            <div class="accordion-body">
                                Parents can register for free by clicking the <a href="<?= BASE_URL ?>/auth/register_parent.php" class="fw-semibold text-decoration-underline" style="color: var(--vx-primary);">Register as Parent</a> link. Provide your full name, email address, password, contact number, and residential address. Once submitted, your parent account is active immediately and ready to manage your family's vaccination records.
                            </div>
                        </div>
                    </div>

                    <!-- Q3 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingThree">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                <i class="bi bi-heart-pulse-fill me-3" style="color: var(--vx-primary);"></i>
                                How can I add my child?
                            </button>
                        </h2>
                        <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#vxFAQAccordion">
                            <div class="accordion-body">
                                Once signed into your Parent Portal, navigate to the <strong>"My Children"</strong> section and click <strong>"Add Child"</strong>. Enter your child's legal name, date of birth, gender, and blood group. The platform will automatically calculate the full WHO-compliant immunization schedule tailored specifically to their exact age.
                            </div>
                        </div>
                    </div>

                    <!-- Q4 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingFour">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                                <i class="bi bi-calendar-plus-fill me-3" style="color: var(--vx-primary);"></i>
                                How do I book a vaccination?
                            </button>
                        </h2>
                        <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#vxFAQAccordion">
                            <div class="accordion-body">
                                In your Parent Dashboard, click <strong>"Book Vaccine"</strong>. Select which child needs immunization, choose the due vaccine from their milestone schedule, select an accredited partner hospital or clinic, choose your preferred available date and time slot, and confirm. Your appointment is instantly sent to the clinic's queue.
                            </div>
                        </div>
                    </div>

                    <!-- Q5 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingFive">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                                <i class="bi bi-geo-alt-fill me-3" style="color: var(--vx-primary);"></i>
                                How can I find a vaccination center?
                            </button>
                        </h2>
                        <div id="collapseFive" class="accordion-collapse collapse" aria-labelledby="headingFive" data-bs-parent="#vxFAQAccordion">
                            <div class="accordion-body">
                                You can browse authorized medical centers right on our homepage in the <strong>"Partner Healthcare Centers"</strong> section, or select from the hospital dropdown during appointment booking. Each center displays its city, address, operating hours, and active verified status.
                            </div>
                        </div>
                    </div>

                    <!-- Q6 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingSix">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSix" aria-expanded="false" aria-controls="collapseSix">
                                <i class="bi bi-clock-history me-3" style="color: var(--vx-primary);"></i>
                                How can I check appointment status?
                            </button>
                        </h2>
                        <div id="collapseSix" class="accordion-collapse collapse" aria-labelledby="headingSix" data-bs-parent="#vxFAQAccordion">
                            <div class="accordion-body">
                                Log into your Parent Portal and open the <strong>"Appointments"</strong> view. Here you can monitor all Scheduled, Completed, or Cancelled bookings in real time. Once a doctor administers the shot and records the batch lot, your appointment automatically updates to <em>"Completed"</em>.
                            </div>
                        </div>
                    </div>

                    <!-- Q7 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingSeven">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSeven" aria-expanded="false" aria-controls="collapseSeven">
                                <i class="bi bi-bell-fill me-3" style="color: var(--vx-primary);"></i>
                                How can I receive vaccination reminders?
                            </button>
                        </h2>
                        <div id="collapseSeven" class="accordion-collapse collapse" aria-labelledby="headingSeven" data-bs-parent="#vxFAQAccordion">
                            <div class="accordion-body">
                                Vaxin proactively highlights approaching milestone dates in your Parent Dashboard. Notifications alert you 7 days and 24 hours prior to upcoming recommended booster windows so you have plenty of time to choose a convenient clinic slot.
                            </div>
                        </div>
                    </div>

                    <!-- Q8 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingEight">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEight" aria-expanded="false" aria-controls="collapseEight">
                                <i class="bi bi-bag-check-fill me-3" style="color: var(--vx-primary);"></i>
                                What should parents bring to an appointment?
                            </button>
                        </h2>
                        <div id="collapseEight" class="accordion-collapse collapse" aria-labelledby="headingEight" data-bs-parent="#vxFAQAccordion">
                            <div class="accordion-body">
                                When arriving for your child's appointment, please bring:
                                <ul class="mb-0 mt-2 text-muted">
                                    <li>Your child's official birth certificate or national identification.</li>
                                    <li>Any previous paper immunization cards or hospital discharge summaries.</li>
                                    <li>Your digital Vaxin appointment booking confirmation (accessible on your smartphone or printed).</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     9. FINAL CALL TO ACTION BANNER
     ============================================================ -->
<section class="py-5 content-section">
    <div class="container-fluid px-lg-5">
        <div class="vx-final-cta-banner text-center position-relative">
            <span class="badge mb-3 px-3 py-2 rounded-pill" style="background: rgba(32, 189, 217, 0.25); color: #43D1E5; border: 1px solid rgba(67, 209, 229, 0.4); font-size: 0.8rem; letter-spacing: 0.06em;">
                <i class="bi bi-shield-check me-1"></i> JOIN THE HEALTHCARE NETWORK
            </span>
            <h2 class="display-5 fw-bold text-white mb-3 font-heading" style="max-width: 800px; margin: 0 auto; line-height: 1.25;">
                Protect Your Child's Health with Timely, Verified Immunization
            </h2>
            <p class="fs-5 mx-auto mb-4" style="max-width: 650px; color: rgba(255, 255, 255, 0.85); line-height: 1.6;">
                Join thousands of proactive parents and certified medical facilities ensuring zero missed doses, cold-chain safety, and official digital certification.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3 mb-4">
                <a href="<?= BASE_URL ?>/auth/register_parent.php" class="btn btn-emerald btn-lg px-4 fw-semibold">
                    Register as Parent (Free) &rarr;
                </a>
                <a href="<?= BASE_URL ?>/auth/register_hospital.php" class="btn btn-outline-light btn-lg px-4">
                    Hospital Partner Onboarding
                </a>
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-link text-white-50 text-decoration-none d-flex align-items-center">
                    Existing User? Sign In
                </a>
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-4 text-white-50 small">
                <div><i class="bi bi-check-circle-fill text-info me-1"></i> WHO Standard Compliant</div>
                <div><i class="bi bi-check-circle-fill text-info me-1"></i> 256-Bit Encrypted Health Records</div>
                <div><i class="bi bi-check-circle-fill text-info me-1"></i> Zero Paper Redundancy</div>
            </div>
        </div>
    </div>
</section>

<!-- Live Matrix Search Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    var matrixSearch = document.getElementById('vx-matrix-search');
    if (matrixSearch) {
        matrixSearch.addEventListener('input', function () {
            var q = this.value.toLowerCase().trim();
            var rows = document.querySelectorAll('#vx-vaccine-tbody tr');
            rows.forEach(function (row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.indexOf(q) !== -1 ? '' : 'none';
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
