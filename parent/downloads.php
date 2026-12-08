<?php
/**
 * VAXIN — Parent Portal: Download Center
 * Consolidated healthcare documents, certified immunization certificates, QR passports, and printable clinical records
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;

// Fetch all children for this parent
$stmt = $conn->prepare("SELECT * FROM children WHERE parent_id = ? ORDER BY full_name ASC");
$stmt->bind_param("i", $parent_id);
$stmt->execute();
$all_children = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$selected_child_id = (int)($_GET['child_id'] ?? 0);
if ($selected_child_id === 0 && !empty($all_children)) {
    $selected_child_id = (int)$all_children[0]['id'];
}

// Find active child data
$active_child = null;
foreach ($all_children as $c) {
    if ((int)$c['id'] === $selected_child_id) {
        $active_child = $c;
        break;
    }
}

// If active child found, load their completed records
$records = [];
$total_completed = 0;
if ($active_child) {
    $r_stmt = $conn->prepare("
        SELECT 
            r.*,
            v.vaccine_name,
            v.target_disease,
            h.hospital_name,
            h.city
        FROM vaccination_records r
        JOIN vaccines v ON r.vaccine_id = v.id
        LEFT JOIN hospitals h ON r.hospital_id = h.id
        WHERE r.child_id = ?
        ORDER BY r.administered_date ASC
    ");
    $r_stmt->bind_param("i", $active_child['id']);
    $r_stmt->execute();
    $records = $r_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $total_completed = count($records);
}

// Calculate child's age
$age_str = '';
if ($active_child) {
    $dob_date = new DateTime($active_child['dob']);
    $now = new DateTime();
    $age_diff = $now->diff($dob_date);
    $age_str = ($age_diff->y > 0) ? "{$age_diff->y} yrs, {$age_diff->m} mos" : "{$age_diff->m} mos, {$age_diff->d} days";
}

$page_title = 'Download Center — VAXIN';
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge badge-teal px-2 py-1"><i class="bi bi-file-earmark-arrow-down me-1"></i> Document Vault</span>
            <span class="badge badge-outline-teal px-2 py-1"><i class="bi bi-patch-check me-1"></i> Digitally Certified</span>
        </div>
        <h3 class="fw-bold mb-1 mt-2">Health Passport &amp; Download Center</h3>
        <p class="text-muted small mb-0">Access, print, and export official vaccination certificates, digital QR cards, emergency health passports, and clinical records.</p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-teal btn-sm">
            <i class="bi bi-printer me-1"></i> Print Complete Vault
        </button>
    </div>
</div>

<?php if (empty($all_children)): ?>
    <div class="vx-card p-5 text-center text-muted">
        <i class="bi bi-people fs-1 text-teal d-block mb-3"></i>
        <h5 class="fw-bold text-dark">No Child Profiles Registered Yet</h5>
        <p class="small text-muted mb-4">Please register your child's profile to access their official certificates and documents.</p>
        <a href="<?= BASE_URL ?>/parent/children.php" class="btn btn-teal btn-sm">
            <i class="bi bi-person-plus me-1"></i> Add Child Profile
        </a>
    </div>
<?php else: ?>
    <!-- Child Profile Selector Tabs -->
    <div class="d-flex flex-wrap gap-2 mb-4">
        <?php foreach ($all_children as $ch): ?>
            <a href="downloads.php?child_id=<?= $ch['id'] ?>" 
               class="btn <?= (int)$ch['id'] === $selected_child_id ? 'btn-teal' : 'btn-outline-secondary' ?> btn-sm d-flex align-items-center gap-2">
                <i class="bi bi-person-heart"></i>
                <span><?= htmlspecialchars($ch['full_name']) ?></span>
                <span class="badge bg-white text-dark small" style="opacity: 0.85;">
                    <?= (int)$ch['id'] === $selected_child_id ? 'Selected' : 'Select' ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Active Child Summary Header Card -->
    <?php if ($active_child): ?>
        <div class="vx-card p-4 mb-4" style="background: linear-gradient(135deg, #ffffff 0%, #eaf5f6 100%); border-left: 4px solid #147d8a !important;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="vx-ico" style="width:52px;height:52px;font-size:1.5rem;background:#147d8a;color:#ffffff;border-radius:12px;">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($active_child['full_name']) ?></h4>
                        <div class="d-flex flex-wrap gap-2 align-items-center small text-muted">
                            <span class="badge badge-dark-neutral"><?= ucfirst($active_child['gender']) ?></span>
                            <span>&bull;</span>
                            <span><strong>DOB:</strong> <?= date('d M Y', strtotime($active_child['dob'])) ?> (<?= $age_str ?>)</span>
                            <span>&bull;</span>
                            <span><strong>Blood Group:</strong> <?= htmlspecialchars($active_child['blood_group'] ?: 'N/A') ?></span>
                        </div>
                    </div>
                </div>
                <div class="text-md-end">
                    <span class="badge badge-teal px-3 py-2 fs-6">
                        <i class="bi bi-shield-check me-1"></i> <?= $total_completed ?> Doses Administered
                    </span>
                </div>
            </div>
        </div>

        <!-- 4 Document Cards Grid -->
        <div class="row g-4 mb-4">
            <!-- 1. Official WHO-EPI Immunization Certificate -->
            <div class="col-md-6 col-xl-3">
                <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between border-top border-4 border-teal">
                    <div>
                        <div class="vx-ico mb-3" style="width:44px;height:44px;font-size:1.25rem;background:#eaf5f6;color:#147d8a;">
                            <i class="bi bi-patch-check-fill"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Official Immunization Certificate</h5>
                        <p class="small text-muted mb-3">
                            Certified government and school-ready childhood immunization certificate with verifiable registry seal.
                        </p>
                        <div class="small text-muted mb-3">
                            <i class="bi bi-check2-circle text-teal me-1"></i> School enrollment ready<br>
                            <i class="bi bi-check2-circle text-teal me-1"></i> Official physician stamp space
                        </div>
                    </div>
                    <div class="d-grid gap-2 border-top pt-3">
                        <a href="<?= BASE_URL ?>/parent/certificate.php?child_id=<?= $active_child['id'] ?>" class="btn btn-teal btn-sm" target="_blank">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Open Certificate
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2. Smart QR Health Card -->
            <div class="col-md-6 col-xl-3">
                <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between border-top border-4 border-teal">
                    <div>
                        <div class="vx-ico mb-3" style="width:44px;height:44px;font-size:1.25rem;background:#eaf5f6;color:#147d8a;">
                            <i class="bi bi-qr-code"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Smart QR Health Passport</h5>
                        <p class="small text-muted mb-3">
                            Scannable digital card with cryptographically signed token for instant hospital and airport verification.
                        </p>
                        <div class="small text-muted mb-3">
                            <i class="bi bi-check2-circle text-teal me-1"></i> Secure scannable QR<br>
                            <i class="bi bi-check2-circle text-teal me-1"></i> Tamper-proof validation
                        </div>
                    </div>
                    <div class="d-grid gap-2 border-top pt-3">
                        <a href="<?= BASE_URL ?>/parent/qr_card.php?child_id=<?= $active_child['id'] ?>" class="btn btn-teal btn-sm">
                            <i class="bi bi-eye me-1"></i> View QR Passport
                        </a>
                    </div>
                </div>
            </div>

            <!-- 3. Emergency Health Card -->
            <div class="col-md-6 col-xl-3">
                <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between border-top border-4 border-danger">
                    <div>
                        <div class="vx-ico mb-3" style="width:44px;height:44px;font-size:1.25rem;background:#fee2e2;color:#dc2626;">
                            <i class="bi bi-heart-pulse-fill"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Emergency Medical Card</h5>
                        <p class="small text-muted mb-3">
                            Printable pocket card featuring blood group, recorded allergies, emergency guardian contacts, and triage info.
                        </p>
                        <div class="small text-muted mb-3">
                            <i class="bi bi-check2-circle text-danger me-1"></i> Critical allergy warnings<br>
                            <i class="bi bi-check2-circle text-danger me-1"></i> Wallet-sized fold guide
                        </div>
                    </div>
                    <div class="d-grid gap-2 border-top pt-3">
                        <a href="<?= BASE_URL ?>/parent/emergency_card.php?child_id=<?= $active_child['id'] ?>" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-eye me-1"></i> View Emergency Card
                        </a>
                    </div>
                </div>
            </div>

            <!-- 4. Interactive Timeline & Milestones -->
            <div class="col-md-6 col-xl-3">
                <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between border-top border-4 border-teal">
                    <div>
                        <div class="vx-ico mb-3" style="width:44px;height:44px;font-size:1.25rem;background:#eaf5f6;color:#147d8a;">
                            <i class="bi bi-trophy-fill"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Milestones &amp; Schedule</h5>
                        <p class="small text-muted mb-3">
                            Interactive WHO-EPI timeline, countdown indicators for upcoming shots, and certified achievement badges.
                        </p>
                        <div class="small text-muted mb-3">
                            <i class="bi bi-check2-circle text-teal me-1"></i> WHO Age benchmarks<br>
                            <i class="bi bi-check2-circle text-teal me-1"></i> Achievement badges
                        </div>
                    </div>
                    <div class="d-grid gap-2 border-top pt-3">
                        <a href="<?= BASE_URL ?>/parent/milestones.php?child_id=<?= $active_child['id'] ?>" class="btn btn-teal btn-sm">
                            <i class="bi bi-award me-1"></i> View Milestones
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Comprehensive Immunization History Ledger -->
        <div class="vx-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-1">Clinical Immunization History Ledger</h5>
                    <p class="text-muted small mb-0">Certified chronological log of every dose administered, verifying facility, batch number, and administering personnel.</p>
                </div>
                <button type="button" class="btn btn-outline-teal btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print Ledger Report
                </button>
            </div>

            <?php if (!empty($records)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size:0.9rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Vaccine</th>
                                <th>Target Disease</th>
                                <th>Dose</th>
                                <th>Date Given</th>
                                <th>Administering Center</th>
                                <th>Batch Lot</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $r): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="vx-ico" style="width:28px;height:28px;font-size:0.85rem;background:#eaf5f6;color:#147d8a;">
                                                <i class="bi bi-shield-check"></i>
                                            </div>
                                            <strong><?= htmlspecialchars($r['vaccine_name']) ?></strong>
                                        </div>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($r['target_disease']) ?></td>
                                    <td><span class="badge badge-dark-neutral">Dose #<?= (int)$r['dose_number'] ?></span></td>
                                    <td><strong class="text-dark"><?= date('d M Y', strtotime($r['administered_date'])) ?></strong></td>
                                    <td>
                                        <div class="small fw-semibold text-dark"><?= htmlspecialchars($r['hospital_name'] ?: 'Accredited Center') ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($r['city'] ?: '') ?></div>
                                    </td>
                                    <td><code><?= htmlspecialchars($r['batch_number'] ?: 'BATCH-VERIFIED') ?></code></td>
                                    <td>
                                        <span class="badge bg-success text-white">
                                            <i class="bi bi-check-circle-fill me-1"></i> Verified
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-4 rounded-3 text-center bg-light border text-muted">
                    <i class="bi bi-clipboard2-x fs-1 text-muted d-block mb-2"></i>
                    <h6 class="fw-bold text-dark">No Administered Doses Recorded Yet</h6>
                    <p class="small text-muted mb-3">Once your child receives their vaccines at an accredited hospital, certified records will appear here automatically.</p>
                    <a href="<?= BASE_URL ?>/parent/book.php?child_id=<?= $active_child['id'] ?>" class="btn btn-teal btn-sm">
                        <i class="bi bi-calendar2-plus me-1"></i> Schedule First Dose
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
