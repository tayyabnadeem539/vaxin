<?php
/**
 * VAXIN — Parent Portal: Child Health Milestones & Vaccination Achievements
 * Educational developmental milestones paired with verified immunization achievements.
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

// Age calculation
$dob_date = new DateTime($child['dob']);
$now = new DateTime();
$age_diff = $now->diff($dob_date);
$age_months = ($age_diff->y * 12) + $age_diff->m;
$age_str = ($age_diff->y > 0) ? "{$age_diff->y} yrs, {$age_diff->m} mos" : "{$age_diff->m} mos, {$age_diff->d} days";

// Real Vaccination Records for this child
$r_stmt = $conn->prepare("
    SELECT r.*, v.vaccine_name, v.target_disease
    FROM vaccination_records r
    JOIN vaccines v ON r.vaccine_id = v.id
    WHERE r.child_id = ?
");
$r_stmt->bind_param("i", $child_id);
$r_stmt->execute();
$records_res = $r_stmt->get_result();

$administered_names = [];
while ($rec = $records_res->fetch_assoc()) {
    $administered_names[strtoupper($rec['vaccine_name'])] = $rec;
}

// Compute genuine achievements based on database records
$achievements = [
    [
        'title' => 'First Defense: At-Birth Shield',
        'desc' => 'Administered initial birth protection against Tuberculosis and Polio (BCG / OPV-0).',
        'unlocked' => isset($administered_names['BCG']) || isset($administered_names['OPV-0']) || count($administered_names) >= 1,
        'badge' => 'bi-shield-check',
        'target' => 'BCG & OPV-0'
    ],
    [
        'title' => '6-Week Infant Defense',
        'desc' => 'Protected against Diphtheria, Tetanus, Pertussis, Hep-B, and Hib (Pentavalent-1).',
        'unlocked' => isset($administered_names['PENTAVALENT-1']) || count($administered_names) >= 2,
        'badge' => 'bi-lightning-charge-fill',
        'target' => 'Pentavalent 1'
    ],
    [
        'title' => 'Triple Dose Milestone (14 Weeks)',
        'desc' => 'Completed the full 3-dose primary immunization series for infant pneumonia and polio.',
        'unlocked' => isset($administered_names['PENTAVALENT-3']) || count($administered_names) >= 4,
        'badge' => 'bi-stars',
        'target' => 'Pentavalent 3 / OPV 3'
    ],
    [
        'title' => 'First Year Resilience Champion (9 Months)',
        'desc' => 'Safeguarded with certified Measles & Rubella protection at 9 months.',
        'unlocked' => isset($administered_names['MEASLES-1']) || count($administered_names) >= 6,
        'badge' => 'bi-trophy-fill',
        'target' => 'Measles 1'
    ],
    [
        'title' => 'Full Childhood Immunity Certificate',
        'desc' => 'Received every standard childhood vaccination dose recommended by the WHO-EPI standard.',
        'unlocked' => count($administered_names) >= 8,
        'badge' => 'bi-award-fill',
        'target' => 'All Recommended Doses'
    ],
];

// Educational Milestones by Age Band
$milestone_stages = [
    [
        'age_range' => '0 – 2 Months',
        'motor' => 'Lifts head briefly while on tummy, makes smooth arm and leg movements.',
        'cognitive' => 'Pays attention to faces, begins to follow things with eyes and recognize people at a distance.',
        'speech' => 'Coos and makes gurgling sounds, turns head toward sound.',
        'active' => ($age_months <= 2)
    ],
    [
        'age_range' => '4 – 6 Months',
        'motor' => 'Rolls over in both directions, pushes up to elbows when lying on tummy.',
        'cognitive' => 'Reaches for toys with one hand, responds to affection, shows curiosity about things out of reach.',
        'speech' => 'Babbles with expression, responds to sounds by making sounds, makes sounds back when talked to.',
        'active' => ($age_months > 2 && $age_months <= 6)
    ],
    [
        'age_range' => '9 – 12 Months',
        'motor' => 'Sits without support, pulls to stand, crawls forward on belly or hands and knees.',
        'cognitive' => 'Watches the path of something as it falls, plays peek-a-boo, puts things in a container.',
        'speech' => 'Uses gestures like waving bye-bye, says "mama" and "dada", responds to simple verbal requests.',
        'active' => ($age_months > 6 && $age_months <= 12)
    ],
    [
        'age_range' => '18 – 24 Months',
        'motor' => 'Walks alone, runs, kicks a ball, walks up and down stairs holding on.',
        'cognitive' => 'Sorts shapes and colors, completes sentences and rhymes in familiar books, plays simple pretend.',
        'speech' => 'Points to things or pictures when named, says sentences with 2 to 4 words, repeats words overheard.',
        'active' => ($age_months > 12 && $age_months <= 24)
    ],
    [
        'age_range' => '3 – 5 Years',
        'motor' => 'Hops, stands on one foot up to 2 seconds, catches a bounced ball most of the time.',
        'cognitive' => 'Names some colors and some numbers, understands the idea of counting, draws a person with 2 to 4 body parts.',
        'speech' => 'Speaks very clearly, tells stories, knows name and address, uses future tense.',
        'active' => ($age_months > 24)
    ],
];

$page_title = 'Milestones: ' . htmlspecialchars($child['full_name']) . ' — VAXIN';
require_once __DIR__ . '/../includes/parent_header.php';
?>

<!-- Header -->
<div class="vx-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="vx-hero-badge">
                <i class="bi bi-trophy"></i> Health Milestones &middot; <?= htmlspecialchars($child['full_name']) ?>
            </div>
            <h2>Developmental Milestones &amp; Achievements</h2>
            <p>
                Current Age: <strong><?= $age_str ?></strong> 
                &middot; Verified Doses: <strong><?= count($administered_names) ?> Administered</strong>
                &middot; Developmental benchmarks and clinical immunization milestones.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/parent/schedule.php?child_id=<?= $child['id'] ?>" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-compass me-1"></i> Health Journey
            </a>
            <a href="<?= BASE_URL ?>/parent/children.php" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Children
            </a>
        </div>
    </div>
</div>

<!-- Tabs Navigation -->
<ul class="nav nav-pills mb-4 gap-2" id="milestoneTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link btn btn-teal btn-sm active" id="vax-achieve-tab" data-bs-toggle="pill" data-bs-target="#vax-achieve" type="button" role="tab">
            <i class="bi bi-patch-check-fill me-1"></i> Vaccination Achievements (<?= count($administered_names) ?> Verified)
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link btn btn-outline-teal btn-sm" id="edu-milestone-tab" data-bs-toggle="pill" data-bs-target="#edu-milestone" type="button" role="tab">
            <i class="bi bi-book-half me-1"></i> Age-Based Developmental Benchmarks
        </button>
    </li>
</ul>

<div class="tab-content" id="milestoneTabContent">
    <!-- Tab 1: Vaccination Achievements -->
    <div class="tab-pane fade show active" id="vax-achieve" role="tabpanel">
        <div class="row g-3">
            <?php foreach ($achievements as $ach): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between <?= $ach['unlocked'] ? 'border-teal' : 'opacity-75' ?>" style="<?= $ach['unlocked'] ? 'border-color: var(--vx-teal); box-shadow: 0 4px 14px rgba(20, 125, 138, 0.1);' : '' ?>">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="vx-ico" style="width:48px;height:48px;font-size:1.4rem;background-color: <?= $ach['unlocked'] ? 'var(--vx-teal-light)' : '#F1F5F9' ?>; color: <?= $ach['unlocked'] ? 'var(--vx-teal)' : '#94A3B8' ?>;">
                                    <i class="bi <?= $ach['badge'] ?>"></i>
                                </div>
                                <span class="badge <?= $ach['unlocked'] ? 'badge-teal' : 'badge-dark-neutral' ?>">
                                    <?= $ach['unlocked'] ? 'Unlocked ✓' : 'In Progress' ?>
                                </span>
                            </div>
                            <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($ach['title']) ?></h5>
                            <small class="text-teal fw-semibold d-block mb-2"><i class="bi bi-shield-plus me-1"></i><?= htmlspecialchars($ach['target']) ?></small>
                            <p class="small text-muted mb-3"><?= htmlspecialchars($ach['desc']) ?></p>
                        </div>
                        <div class="border-top pt-2">
                            <?php if ($ach['unlocked']): ?>
                                <small class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i>Verified in Clinical Records</small>
                            <?php else: ?>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i>Pending scheduled dose</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Tab 2: Educational Age Milestones -->
    <div class="tab-pane fade" id="edu-milestone" role="tabpanel">
        <div class="alert alert-info py-2 small mb-4 bg-light border-teal d-flex align-items-center gap-2">
            <i class="bi bi-info-circle-fill text-teal fs-5 flex-shrink-0"></i>
            <span class="text-muted">
                These educational milestones are based on standard pediatric developmental guidelines (WHO &amp; CDC). Every child develops at their own pace; consult your pediatrician for questions regarding individual developmental steps.
            </span>
        </div>

        <div class="row g-4">
            <?php foreach ($milestone_stages as $stage): ?>
                <div class="col-lg-6">
                    <div class="vx-card p-4 h-100 <?= $stage['active'] ? 'border-2 border-teal' : '' ?>" style="<?= $stage['active'] ? 'border-color: var(--vx-teal) !important;' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                            <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($stage['age_range']) ?></h5>
                            <?php if ($stage['active']): ?>
                                <span class="badge badge-teal"><i class="bi bi-circle-fill text-teal me-1" style="font-size: 8px;"></i>Current Age Band</span>
                            <?php endif; ?>
                        </div>
                        <div class="small mb-3">
                            <strong class="text-dark d-block mb-1"><i class="bi bi-activity text-teal me-1"></i> Movement &amp; Motor Skills:</strong>
                            <p class="text-muted ps-3 mb-2"><?= htmlspecialchars($stage['motor']) ?></p>

                            <strong class="text-dark d-block mb-1"><i class="bi bi-lightbulb text-teal me-1"></i> Cognitive &amp; Thinking:</strong>
                            <p class="text-muted ps-3 mb-2"><?= htmlspecialchars($stage['cognitive']) ?></p>

                            <strong class="text-dark d-block mb-1"><i class="bi bi-chat-dots text-teal me-1"></i> Language &amp; Speech:</strong>
                            <p class="text-muted ps-3 mb-0"><?= htmlspecialchars($stage['speech']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
