<?php
/**
 * VAXIN — Parent Portal Dashboard
 * Real-time childhood immunization oversight, family health progress matrix, and clinical milestones
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;

// High-level counts
$c_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM children WHERE parent_id = ?");
$c_stmt->bind_param("i", $parent_id);
$c_stmt->execute();
$children_count = $c_stmt->get_result()->fetch_assoc()['c'] ?? 0;
$c_stmt->close();

$a_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM appointments a JOIN children c ON a.child_id = c.id WHERE c.parent_id = ?");
$a_stmt->bind_param("i", $parent_id);
$a_stmt->execute();
$apt_count = $a_stmt->get_result()->fetch_assoc()['c'] ?? 0;
$a_stmt->close();

$d_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM vaccination_records r JOIN children c ON r.child_id = c.id WHERE c.parent_id = ?");
$d_stmt->bind_param("i", $parent_id);
$d_stmt->execute();
$done_count = $d_stmt->get_result()->fetch_assoc()['c'] ?? 0;
$d_stmt->close();

// Total standardized vaccines in catalog
$total_vax_stmt = $conn->query("SELECT COUNT(*) AS c FROM vaccines");
$total_catalog_vaccines = $total_vax_stmt ? (int)$total_vax_stmt->fetch_assoc()['c'] : 16;
if ($total_catalog_vaccines <= 0) $total_catalog_vaccines = 16;

// Fetch Children with individual progress and next due dose
$children_stmt = $conn->prepare("SELECT * FROM children WHERE parent_id = ? ORDER BY dob DESC");
$children_stmt->bind_param("i", $parent_id);
$children_stmt->execute();
$children_list = $children_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Precompute child specific stats
$children_data = [];
foreach ($children_list as $ch) {
    $cid = (int)$ch['id'];
    
    // Completed doses for this child
    $cd_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM vaccination_records WHERE child_id = ?");
    $cd_stmt->bind_param("i", $cid);
    $cd_stmt->execute();
    $child_done = (int)($cd_stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $cd_stmt->close();

    // Next scheduled appointment if any
    $next_apt_stmt = $conn->prepare("
        SELECT a.appointment_date, a.appointment_time, v.vaccine_name 
        FROM appointments a 
        JOIN vaccines v ON a.vaccine_id = v.id 
        WHERE a.child_id = ? AND a.status IN ('pending', 'confirmed') AND a.appointment_date >= CURDATE()
        ORDER BY a.appointment_date ASC 
        LIMIT 1
    ");
    $next_apt_stmt->bind_param("i", $cid);
    $next_apt_stmt->execute();
    $next_apt = $next_apt_stmt->get_result()->fetch_assoc();
    $next_apt_stmt->close();

    // Earliest unadministered vaccine from WHO schedule
    $earliest_due = null;
    if (!$next_apt) {
        $due_stmt = $conn->prepare("
            SELECT v.id, v.vaccine_name, v.recommended_age_days 
            FROM vaccines v 
            WHERE v.id NOT IN (SELECT vaccine_id FROM vaccination_records WHERE child_id = ?)
            ORDER BY v.recommended_age_days ASC 
            LIMIT 1
        ");
        $due_stmt->bind_param("i", $cid);
        $due_stmt->execute();
        $earliest_due = $due_stmt->get_result()->fetch_assoc();
        $due_stmt->close();
    }

    $progress_pct = min(100, round(($child_done / $total_catalog_vaccines) * 100));

    // Age calculation
    $dob_date = new DateTime($ch['dob']);
    $now = new DateTime();
    $age_diff = $now->diff($dob_date);
    $age_str = ($age_diff->y > 0) ? "{$age_diff->y} yrs, {$age_diff->m} mos" : "{$age_diff->m} mos, {$age_diff->d} days";

    $children_data[] = [
        'info'          => $ch,
        'age_str'       => $age_str,
        'done_count'    => $child_done,
        'progress_pct'  => $progress_pct,
        'next_apt'      => $next_apt,
        'earliest_due'  => $earliest_due
    ];
}

$page_title = 'Parent Dashboard — VAXIN';
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<!-- Welcome Hero Section -->
<section class="vx-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="vx-hero-badge">
                <i class="bi bi-shield-check"></i> Certified Parent Portal &middot; <?= date('l, d F Y') ?>
            </div>
            <h2>Welcome back, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Parent') ?></h2>
            <p>Monitor your family's personalized immunization schedules, upcoming appointments, and certified health records.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/parent/children.php" class="btn btn-outline-teal">
                <i class="bi bi-person-plus"></i> Add Child Profile
            </a>
            <a href="<?= BASE_URL ?>/parent/nearby.php" class="btn btn-outline-teal">
                <i class="bi bi-geo-alt-fill text-teal"></i> Nearby 3D Map
            </a>
            <a href="<?= BASE_URL ?>/parent/book.php" class="btn btn-teal">
                <i class="bi bi-calendar2-plus"></i> Book Vaccination
            </a>
        </div>
    </div>
</section>

<!-- Key Metrics Overview -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="vx-stat">
            <div class="vx-stat-header">
                <span class="vx-stat-label">Children</span>
                <div class="vx-ico"><i class="bi bi-person-heart"></i></div>
            </div>
            <h3 data-count="<?= (int)$children_count ?>"><?= (int)$children_count ?></h3>
            <span class="vx-stat-sub text-teal">Registered family profiles</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="vx-stat">
            <div class="vx-stat-header">
                <span class="vx-stat-label">Appointments</span>
                <div class="vx-ico"><i class="bi bi-calendar-check"></i></div>
            </div>
            <h3 data-count="<?= (int)$apt_count ?>"><?= (int)$apt_count ?></h3>
            <span class="vx-stat-sub text-muted">Total scheduled visits</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="vx-stat">
            <div class="vx-stat-header">
                <span class="vx-stat-label">Completed Doses</span>
                <div class="vx-ico"><i class="bi bi-shield-check"></i></div>
            </div>
            <h3 data-count="<?= (int)$done_count ?>"><?= (int)$done_count ?></h3>
            <span class="vx-stat-sub text-success">Certified vaccinations</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="vx-stat">
            <div class="vx-stat-header">
                <span class="vx-stat-label">Notifications</span>
                <div class="vx-ico"><i class="bi bi-bell"></i></div>
            </div>
            <h3 data-count="<?= (int)$unread_count ?>"><?= (int)$unread_count ?></h3>
            <span class="vx-stat-sub text-muted">Unread clinical alerts</span>
        </div>
    </div>
</div>

<!-- Family Health Progress Matrix & Quick Navigation Shortcuts -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="vx-card vx-static p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h5 class="fw-bold mb-0">Family Immunization Overview</h5>
                <span class="badge badge-teal"><?= (int)$done_count ?> Doses Administered</span>
            </div>
            <p class="text-muted small mb-3">Overall family protection status against WHO-EPI preventable diseases.</p>
            
            <?php 
            $total_family_target = max(1, count($children_data) * $total_catalog_vaccines);
            $family_pct = min(100, round(($done_count / $total_family_target) * 100)); 
            ?>
            <div class="vx-progress mb-2">
                <div class="vx-progress-bar" data-progress="<?= $family_pct ?>"></div>
            </div>
            <div class="d-flex justify-content-between small text-muted">
                <span><i class="bi bi-check-circle-fill text-teal me-1"></i><?= (int)$done_count ?> of <?= $total_family_target ?> target doses</span>
                <span class="fw-bold text-teal"><?= $family_pct ?>% Family Coverage</span>
            </div>

            <!-- Quick sub-breakdown per child -->
            <?php if (!empty($children_data)): ?>
                <div class="border-top mt-3 pt-3">
                    <span class="small fw-semibold text-dark d-block mb-2"><i class="bi bi-people me-1 text-teal"></i> Child Coverage Breakdown:</span>
                    <div class="row g-2">
                        <?php foreach ($children_data as $cdata): ?>
                            <div class="col-sm-6">
                                <div class="p-2 rounded-2 bg-light border d-flex align-items-center justify-content-between">
                                    <div class="text-truncate me-2">
                                        <strong class="d-block text-dark small text-truncate"><?= htmlspecialchars($cdata['info']['full_name']) ?></strong>
                                        <small class="text-muted"><?= $cdata['done_count'] ?> of <?= $total_catalog_vaccines ?> doses</small>
                                    </div>
                                    <span class="badge badge-teal"><?= $cdata['progress_pct'] ?>%</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="col-lg-5">
        <div class="row g-2 h-100">
            <div class="col-6">
                <a href="<?= BASE_URL ?>/parent/book.php" class="vx-quick h-100">
                    <div class="vx-ico"><i class="bi bi-calendar2-plus"></i></div>
                    <div>
                        <strong>Book Dose</strong>
                        <small>Schedule clinic visit</small>
                    </div>
                </a>
            </div>
            <div class="col-6">
                <a href="<?= BASE_URL ?>/parent/availability.php" class="vx-quick h-100">
                    <div class="vx-ico"><i class="bi bi-search-heart"></i></div>
                    <div>
                        <strong>Vaccine Stock</strong>
                        <small>Live center inventory</small>
                    </div>
                </a>
            </div>
            <div class="col-6">
                <a href="<?= BASE_URL ?>/parent/assistant.php" class="vx-quick h-100">
                    <div class="vx-ico"><i class="bi bi-robot"></i></div>
                    <div>
                        <strong>AI Assistant</strong>
                        <small>Pediatric guidance</small>
                    </div>
                </a>
            </div>
            <div class="col-6">
                <a href="<?= BASE_URL ?>/parent/downloads.php" class="vx-quick h-100">
                    <div class="vx-ico"><i class="bi bi-download"></i></div>
                    <div>
                        <strong>Downloads</strong>
                        <small>Certificates &amp; cards</small>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Family Health Overview: Registered Children Individual Progress -->
<div class="vx-card vx-static p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h5 class="fw-bold mb-0">Family Health Overview &amp; Children Profiles</h5>
                <span class="badge badge-teal"><?= count($children_data) ?> Registered</span>
            </div>
            <p class="text-muted small mb-0">Individual vaccination milestones, upcoming due dates, and quick health passport access.</p>
        </div>
        <a href="<?= BASE_URL ?>/parent/children.php" class="btn btn-outline-teal btn-sm">
            <i class="bi bi-person-plus me-1"></i> Manage Profiles
        </a>
    </div>

    <div class="row g-3">
        <?php if (!empty($children_data)): ?>
            <?php foreach ($children_data as $cdata): ?>
                <?php $ch = $cdata['info']; ?>
                <div class="col-lg-6">
                    <div class="vx-card vx-inner p-3 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <!-- Header: Name, Age, Blood Group -->
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($ch['full_name']) ?></h5>
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="badge badge-dark-neutral"><?= ucfirst($ch['gender']) ?></span>
                                        <span class="badge badge-teal">Blood: <?= htmlspecialchars($ch['blood_group'] ?: 'N/A') ?></span>
                                    </div>
                                </div>
                                <span class="badge badge-teal"><?= $cdata['age_str'] ?> old</span>
                            </div>

                            <!-- Progress Bar for this Child -->
                            <div class="my-3">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span><strong>Vaccine Coverage:</strong> <?= $cdata['done_count'] ?> of <?= $total_catalog_vaccines ?> doses</span>
                                    <span class="fw-bold text-teal"><?= $cdata['progress_pct'] ?>%</span>
                                </div>
                                <div class="vx-progress" style="height: 6px;">
                                    <div class="vx-progress-bar" data-progress="<?= $cdata['progress_pct'] ?>"></div>
                                </div>
                            </div>

                            <!-- Next Due Vaccine / Upcoming Appointment Info -->
                            <div class="p-2 rounded-2 bg-light border small text-muted mb-3">
                                <?php if (!empty($cdata['next_apt'])): ?>
                                    <div class="text-teal fw-semibold">
                                        <i class="bi bi-calendar-check me-1"></i> Upcoming Appointment:
                                    </div>
                                    <div class="text-dark">
                                        <strong><?= htmlspecialchars($cdata['next_apt']['vaccine_name']) ?></strong> on <?= date('d M Y', strtotime($cdata['next_apt']['appointment_date'])) ?> at <?= date('h:i A', strtotime($cdata['next_apt']['appointment_time'])) ?>
                                    </div>
                                <?php elseif (!empty($cdata['earliest_due'])): ?>
                                    <div class="text-warning fw-semibold">
                                        <i class="bi bi-clock-history me-1"></i> Next Recommended Dose:
                                    </div>
                                    <div class="text-dark">
                                        <strong><?= htmlspecialchars($cdata['earliest_due']['vaccine_name']) ?></strong> (Schedule benchmark: <?= round($cdata['earliest_due']['recommended_age_days'] / 7) ?> weeks)
                                    </div>
                                <?php else: ?>
                                    <div class="text-success fw-semibold">
                                        <i class="bi bi-patch-check-fill me-1"></i> Immunization Milestones Up to Date!
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="small text-muted mb-3">
                                <div><i class="bi bi-calendar-event me-1 text-teal"></i><strong>DOB:</strong> <?= date('d M Y', strtotime($ch['dob'])) ?></div>
                                <div><i class="bi bi-shield-exclamation me-1 text-teal"></i><strong>Allergies:</strong> <?= !empty($ch['allergies']) ? htmlspecialchars($ch['allergies']) : 'None recorded' ?></div>
                            </div>
                        </div>

                        <!-- Action Grid -->
                        <div class="border-top pt-3">
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <a href="<?= BASE_URL ?>/parent/schedule.php?child_id=<?= $ch['id'] ?>" class="btn btn-teal btn-sm w-100">
                                        <i class="bi bi-calendar3 me-1"></i> Timeline
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="<?= BASE_URL ?>/parent/milestones.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm w-100">
                                        <i class="bi bi-trophy me-1"></i> Milestones
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="<?= BASE_URL ?>/parent/qr_card.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm w-100">
                                        <i class="bi bi-qr-code me-1"></i> QR Pass
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="<?= BASE_URL ?>/parent/emergency_card.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm w-100">
                                        <i class="bi bi-heart-pulse me-1"></i> Emergency
                                    </a>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="<?= BASE_URL ?>/parent/book.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm flex-grow-1">
                                    <i class="bi bi-calendar2-plus me-1"></i> Book Dose
                                </a>
                                <a href="<?= BASE_URL ?>/parent/certificate.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm" target="_blank" title="Official Certificate">
                                    <i class="bi bi-patch-check"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center text-muted py-5">
                <i class="bi bi-person-heart fs-1 text-teal d-block mb-2"></i>
                <div class="fw-bold text-dark mb-1">No Child Profiles Registered Yet</div>
                <p class="small text-muted mb-3">Add your child's profile to track their official vaccination milestones and family coverage.</p>
                <a href="<?= BASE_URL ?>/parent/children.php" class="btn btn-teal btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Register Your First Child
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
