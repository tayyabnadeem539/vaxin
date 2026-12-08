<?php
/**
 * VAXIN — Parent Portal: Child Health Journey & Vaccination Timeline
 * Calculated immunization timeline based on WHO-EPI standards and child DOB
 * Features live countdown, progress milestone tracking, and clinical details.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$child_id = (int)($_GET['child_id'] ?? 0);

$c_stmt = $conn->prepare("SELECT * FROM children WHERE id = ? AND parent_id = ?");
$c_stmt->bind_param("ii", $child_id, $parent_id);
$c_stmt->execute();
$child = $c_stmt->get_result()->fetch_assoc();

if (!$child) {
    set_flash('danger', 'Please select a valid child profile.');
    redirect('/parent/children.php');
}

$vaccines_res = $conn->query("SELECT * FROM vaccines ORDER BY recommended_age_days ASC, dose_number ASC");
$all_vaccines = [];
while ($v = $vaccines_res->fetch_assoc()) {
    $all_vaccines[] = $v;
}

$r_stmt = $conn->prepare("
    SELECT r.*, h.hospital_name, h.city
    FROM vaccination_records r
    JOIN hospitals h ON r.hospital_id = h.id
    WHERE r.child_id = ?
");
$r_stmt->bind_param("i", $child_id);
$r_stmt->execute();
$records_res = $r_stmt->get_result();

$administered = [];
while ($rec = $records_res->fetch_assoc()) {
    $administered[$rec['vaccine_id']] = $rec;
}

$apt_stmt = $conn->prepare("
    SELECT a.*, h.hospital_name
    FROM appointments a
    JOIN hospitals h ON a.hospital_id = h.id
    WHERE a.child_id = ? AND a.status IN ('pending', 'confirmed')
");
$apt_stmt->bind_param("i", $child_id);
$apt_stmt->execute();
$apt_res = $apt_stmt->get_result();

$active_bookings = [];
while ($apt = $apt_res->fetch_assoc()) {
    $active_bookings[$apt['vaccine_id']] = $apt;
}

// Calculate Progress & Next Upcoming Dose Countdown
$total_vax_count = count($all_vaccines);
$done_vax_count = count($administered);
$coverage_pct = $total_vax_count > 0 ? round(($done_vax_count / $total_vax_count) * 100) : 0;

$next_due_vaccine = null;
$next_due_days = null;
$next_due_date = null;
$is_next_overdue = false;

$now = time();
foreach ($all_vaccines as $v) {
    $v_id = $v['id'];
    if (!isset($administered[$v_id])) {
        $due_ts = strtotime($child['dob'] . " + {$v['recommended_age_days']} days");
        $diff_days = round(($due_ts - $now) / 86400);
        
        $next_due_vaccine = $v;
        $next_due_days = $diff_days;
        $next_due_date = date('d M Y', $due_ts);
        $is_next_overdue = ($diff_days < 0);
        break;
    }
}

$page_title = 'Health Journey: ' . htmlspecialchars($child['full_name']) . ' — VAXIN';
require_once __DIR__ . '/../includes/parent_header.php';
?>

<!-- Child Health Journey Hero Section -->
<div class="vx-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="vx-hero-badge">
                <i class="bi bi-compass"></i> Child Health Journey &middot; <?= htmlspecialchars($child['full_name']) ?>
            </div>
            <h2><?= htmlspecialchars($child['full_name']) ?></h2>
            <p>
                DOB: <strong><?= date('d F Y', strtotime($child['dob'])) ?></strong> 
                &middot; Gender: <strong><?= ucfirst($child['gender']) ?></strong>
                &middot; Blood Group: <strong><?= htmlspecialchars($child['blood_group'] ?: 'N/A') ?></strong>
                &middot; Allergies: <strong><?= !empty($child['allergies']) ? htmlspecialchars($child['allergies']) : 'None recorded' ?></strong>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/parent/qr_card.php?child_id=<?= $child['id'] ?>" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-qr-code me-1"></i> Smart QR Card
            </a>
            <a href="<?= BASE_URL ?>/parent/emergency_card.php?child_id=<?= $child['id'] ?>" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-shield-exclamation me-1"></i> Emergency Card
            </a>
            <a href="<?= BASE_URL ?>/parent/milestones.php?child_id=<?= $child['id'] ?>" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-trophy me-1"></i> Milestones
            </a>
            <a href="<?= BASE_URL ?>/parent/certificate.php?child_id=<?= $child['id'] ?>" class="btn btn-teal btn-sm" target="_blank">
                <i class="bi bi-printer me-1"></i> Certificate
            </a>
        </div>
    </div>
</div>

<!-- Child Health Journey Metric Cards & Live Countdown -->
<div class="row g-3 mb-4">
    <!-- Countdown to Next Due Vaccine -->
    <div class="col-lg-5">
        <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="vx-stat-label">Next Vaccine Countdown</span>
                <div class="vx-ico" style="width:36px;height:36px;font-size:1.1rem;"><i class="bi bi-hourglass-split"></i></div>
            </div>
            
            <?php if ($next_due_vaccine): ?>
                <div>
                    <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($next_due_vaccine['vaccine_name']) ?></h4>
                    <span class="badge badge-teal mb-3"><?= htmlspecialchars($next_due_vaccine['target_disease']) ?></span>
                    
                    <div class="p-3 rounded-3 mb-2" style="background-color: <?= $is_next_overdue ? 'var(--vx-danger-bg)' : 'var(--vx-teal-light)' ?>; border: 1px solid <?= $is_next_overdue ? 'var(--vx-danger-border)' : 'var(--vx-teal-border)' ?>;">
                        <?php if ($is_next_overdue): ?>
                            <div class="fw-bold text-danger">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Overdue by <?= abs($next_due_days) ?> day(s)
                            </div>
                            <small class="text-danger" style="font-size: 11px;">Calculated due date was <?= $next_due_date ?>. Please schedule soon.</small>
                        <?php elseif ($next_due_days === 0): ?>
                            <div class="fw-bold text-teal">
                                <i class="bi bi-bell-fill me-1"></i> Due Today! (<?= $next_due_date ?>)
                            </div>
                            <small class="text-muted" style="font-size: 11px;">Visit your nearest accredited medical facility.</small>
                        <?php else: ?>
                            <div class="fw-bold text-teal">
                                <i class="bi bi-calendar-event me-1"></i> Due in <?= $next_due_days ?> day(s)
                            </div>
                            <small class="text-muted" style="font-size: 11px;">Recommended due date: <?= $next_due_date ?></small>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="pt-2">
                    <?php if (isset($active_bookings[$next_due_vaccine['id']])): ?>
                        <a href="<?= BASE_URL ?>/parent/my_appointments.php" class="btn btn-outline-teal btn-sm w-100">
                            <i class="bi bi-calendar-check me-1"></i> View Scheduled Visit
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/parent/book.php?child_id=<?= $child['id'] ?>&vaccine_id=<?= $next_due_vaccine['id'] ?>" class="btn btn-teal btn-sm w-100">
                            <i class="bi bi-calendar2-plus me-1"></i> Book This Dose Now
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="bi bi-patch-check-fill text-teal fs-1 mb-2 d-block"></i>
                    <h5 class="fw-bold text-dark">All Scheduled Vaccines Completed!</h5>
                    <p class="small text-muted mb-0"><?= htmlspecialchars($child['full_name']) ?> has received all standard childhood immunization doses.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Health Journey Progress Tracker -->
    <div class="col-lg-7">
        <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="vx-stat-label">Overall Immunization Coverage</span>
                    <span class="badge badge-teal"><?= $done_vax_count ?> / <?= $total_vax_count ?> Doses</span>
                </div>
                <h3 class="fw-bold text-dark mb-2"><?= $coverage_pct ?>% <span class="fs-6 fw-normal text-muted">Protected</span></h3>
                
                <div class="vx-progress mb-3" style="height: 12px;">
                    <div class="vx-progress-bar" data-progress="<?= $coverage_pct ?>" style="width: <?= $coverage_pct ?>%;"></div>
                </div>
            </div>

            <!-- Milestone Stages Horizon -->
            <div class="border-top pt-3">
                <span class="vx-stat-label mb-2 d-block">Key Immunization Milestones</span>
                <div class="row g-2 text-center">
                    <div class="col-3">
                        <div class="p-2 rounded-2 <?= $done_vax_count >= 1 ? 'bg-teal-light text-teal fw-bold' : 'bg-light text-muted' ?>" style="font-size: 11px;">
                            <i class="bi <?= $done_vax_count >= 1 ? 'bi-check-circle-fill' : 'bi-circle' ?> d-block mb-1"></i>
                            Birth Doses
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 rounded-2 <?= $done_vax_count >= 4 ? 'bg-teal-light text-teal fw-bold' : 'bg-light text-muted' ?>" style="font-size: 11px;">
                            <i class="bi <?= $done_vax_count >= 4 ? 'bi-check-circle-fill' : 'bi-circle' ?> d-block mb-1"></i>
                            6–14 Weeks
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 rounded-2 <?= $done_vax_count >= 7 ? 'bg-teal-light text-teal fw-bold' : 'bg-light text-muted' ?>" style="font-size: 11px;">
                            <i class="bi <?= $done_vax_count >= 7 ? 'bi-check-circle-fill' : 'bi-circle' ?> d-block mb-1"></i>
                            9–12 Months
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 rounded-2 <?= $done_vax_count >= $total_vax_count ? 'bg-teal-light text-teal fw-bold' : 'bg-light text-muted' ?>" style="font-size: 11px;">
                            <i class="bi <?= $done_vax_count >= $total_vax_count ? 'bi-trophy-fill' : 'bi-circle' ?> d-block mb-1"></i>
                            Fully Covered
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Vaccine Schedule Table -->
<div class="vx-card p-0 mb-4 overflow-hidden">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-calendar3 text-teal me-1"></i> Complete Immunization Timeline</h6>
        <span class="text-muted small">Calculated from Date of Birth</span>
    </div>

    <div class="table-responsive">
        <table class="table vx-table">
            <thead>
                <tr>
                    <th>Vaccine &amp; Target Disease</th>
                    <th>Recommended Timing</th>
                    <th>Calculated Due Date</th>
                    <th>Immunization Status</th>
                    <th>Clinical Administration Details</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_vaccines as $v): ?>
                    <?php
                    $due_timestamp = strtotime($child['dob'] . " + {$v['recommended_age_days']} days");
                    $due_date = date('d M Y', $due_timestamp);
                    $is_overdue = (time() > $due_timestamp);
                    $v_id = $v['id'];
                    $has_done = isset($administered[$v_id]);
                    $has_booking = isset($active_bookings[$v_id]);
                    ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($v['vaccine_name']) ?></div>
                            <small class="text-muted"><i class="bi bi-shield-plus text-teal me-1"></i><?= htmlspecialchars($v['target_disease']) ?></small>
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
                            <span class="<?= (!$has_done && $is_overdue) ? 'text-danger fw-bold' : 'text-dark fw-semibold' ?>">
                                <?= $due_date ?>
                            </span>
                            <?php if (!$has_done && $is_overdue): ?>
                                <span class="badge badge-danger-soft ms-1">Overdue</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($has_done): ?>
                                <span class="badge badge-emerald">
                                    <i class="bi bi-check-circle-fill me-1"></i> Administered
                                </span>
                            <?php elseif ($has_booking): ?>
                                <span class="badge badge-warning-soft">
                                    <i class="bi bi-clock-history me-1"></i> Booked
                                </span>
                            <?php elseif ($is_overdue): ?>
                                <span class="badge badge-danger-soft">
                                    <i class="bi bi-exclamation-circle me-1"></i> Overdue
                                </span>
                            <?php else: ?>
                                <span class="badge badge-dark-neutral">
                                    <i class="bi bi-calendar-event me-1"></i> Upcoming
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($has_done): ?>
                                <div class="fw-semibold text-dark small"><?= htmlspecialchars($administered[$v_id]['hospital_name']) ?></div>
                                <small class="text-muted font-monospace">Batch: <?= htmlspecialchars($administered[$v_id]['batch_number']) ?></small>
                                <div class="text-muted" style="font-size:11px;">Administered: <?= date('d M Y', strtotime($administered[$v_id]['administered_date'])) ?></div>
                            <?php elseif ($has_booking): ?>
                                <small class="text-teal fw-semibold">
                                    <i class="bi bi-calendar-check me-1"></i>Visit scheduled at <?= htmlspecialchars($active_bookings[$v_id]['hospital_name']) ?>
                                </small>
                            <?php else: ?>
                                <span class="text-muted small">Pending immunization booking</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if (!$has_done && !$has_booking): ?>
                                <a href="<?= BASE_URL ?>/parent/book.php?child_id=<?= $child['id'] ?>&vaccine_id=<?= $v['id'] ?>" class="btn btn-teal btn-sm">
                                    <i class="bi bi-calendar2-plus me-1"></i> Book
                                </a>
                            <?php elseif ($has_booking): ?>
                                <a href="<?= BASE_URL ?>/parent/my_appointments.php" class="btn btn-outline-teal btn-sm">
                                    <i class="bi bi-eye me-1"></i> View Visit
                                </a>
                            <?php else: ?>
                                <span class="badge badge-teal">
                                    <i class="bi bi-check2"></i> Completed
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
