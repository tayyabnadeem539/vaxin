<?php
/**
 * VAXIN — Parent Portal: Emergency Health Card
 * Printable emergency medical alert credential with privacy controls and allergy alerts.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$child_id = (int)($_GET['child_id'] ?? 0);

$show_address = isset($_GET['show_address']) ? (int)$_GET['show_address'] : 1;
$show_secondary = isset($_GET['show_secondary']) ? (int)$_GET['show_secondary'] : 1;

$c_stmt = $conn->prepare("
    SELECT c.*, p.full_name AS parent_name, p.phone AS parent_phone, p.city, p.address
    FROM children c
    JOIN parents p ON c.parent_id = p.id
    WHERE c.id = ? AND c.parent_id = ?
");
$c_stmt->bind_param("ii", $child_id, $parent_id);
$c_stmt->execute();
$child = $c_stmt->get_result()->fetch_assoc();

if (!$child) {
    set_flash('danger', 'Please select a valid child profile.');
    redirect('/parent/children.php');
}

// Age string
$dob_date = new DateTime($child['dob']);
$now = new DateTime();
$age_diff = $now->diff($dob_date);
$age_str = ($age_diff->y > 0) ? "{$age_diff->y} yrs, {$age_diff->m} mos" : "{$age_diff->m} mos, {$age_diff->d} days";

$page_title = 'Emergency Card: ' . htmlspecialchars($child['full_name']) . ' — VAXIN';
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
    <div>
        <h3 class="fw-bold mb-1">Emergency Medical Card</h3>
        <p class="text-muted small mb-0">Emergency responder alert card with blood group, allergy warnings, and emergency contacts.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/parent/qr_card.php?child_id=<?= $child['id'] ?>" class="btn btn-outline-teal btn-sm">
            <i class="bi bi-qr-code me-1"></i> Smart QR Card
        </a>
        <button onclick="window.print()" class="btn btn-teal btn-sm">
            <i class="bi bi-printer me-1"></i> Print Emergency Card
        </button>
    </div>
</div>

<!-- Privacy Controls (Excluded from Print) -->
<div class="vx-card p-3 mb-4 bg-light border no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <span class="small text-dark fw-bold"><i class="bi bi-sliders me-1 text-teal"></i> Card Privacy Controls:</span>
        <div class="d-flex align-items-center gap-3">
            <label class="form-check form-switch mb-0 small text-muted">
                <input class="form-check-input" type="checkbox" id="toggleAddress" <?= $show_address ? 'checked' : '' ?> onchange="updatePrivacy()">
                <span>Show Residential Address</span>
            </label>
            <label class="form-check form-switch mb-0 small text-muted">
                <input class="form-check-input" type="checkbox" id="toggleSecondary" <?= $show_secondary ? 'checked' : '' ?> onchange="updatePrivacy()">
                <span>Show Secondary City Info</span>
            </label>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <!-- Emergency Card Container -->
        <div class="vx-card p-0 mb-4 overflow-hidden border-2" style="border-color: #E11D48 !important; box-shadow: 0 16px 36px -6px rgba(225, 29, 72, 0.12);">
            
            <!-- Red Emergency Medical Alert Banner -->
            <div class="p-3 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #BE123C 0%, #E11D48 100%);">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-heart-pulse-fill fs-4"></i>
                    <div>
                        <strong class="d-block" style="font-size: 14px; letter-spacing: 0.05em;">EMERGENCY MEDICAL IDENTIFICATION</strong>
                        <small style="font-size: 10px; opacity: 0.9;">VAXIN National Pediatric Health Service Alert Card</small>
                    </div>
                </div>
                <span class="badge bg-white text-danger font-monospace px-3 py-1" style="font-size: 11px;">CRITICAL INFO</span>
            </div>

            <!-- Card Content -->
            <div class="p-4 p-md-5 bg-white">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
                    <div>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Patient Name</small>
                        <h2 class="fw-bold text-dark mt-1 mb-1"><?= htmlspecialchars($child['full_name']) ?></h2>
                        <div class="d-flex gap-2 text-muted small">
                            <span>DOB: <strong><?= date('d F Y', strtotime($child['dob'])) ?></strong></span>
                            <span>&middot;</span>
                            <span>Age: <strong><?= $age_str ?></strong></span>
                            <span>&middot;</span>
                            <span>Gender: <strong><?= ucfirst($child['gender']) ?></strong></span>
                        </div>
                    </div>

                    <!-- Prominent Blood Group Badge -->
                    <div class="text-center p-3 rounded-3" style="background-color: #FEE2E2; border: 2px solid #F87171; min-width: 90px;">
                        <small class="text-danger fw-bold d-block text-uppercase" style="font-size: 10px;">Blood Type</small>
                        <span class="fs-2 fw-black text-danger fw-bold d-block" style="line-height: 1.1;">
                            <?= htmlspecialchars($child['blood_group'] ?: 'N/A') ?>
                        </span>
                    </div>
                </div>

                <!-- Known Allergies & Medical Warnings (Highlighted) -->
                <div class="p-3 rounded-3 mb-4" style="background-color: #FFF1F2; border-left: 5px solid #E11D48;">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                        <strong class="text-danger" style="font-size: 13px;">KNOWN ALLERGIES &amp; ADVERSE DRUG REACTIONS:</strong>
                    </div>
                    <div class="ps-4">
                        <?php if (!empty($child['allergies'])): ?>
                            <span class="fs-6 fw-bold text-dark"><?= htmlspecialchars($child['allergies']) ?></span>
                        <?php else: ?>
                            <span class="text-muted fst-italic">No known drug, environmental, or food allergies reported by guardian.</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Emergency Contacts -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-light border h-100">
                            <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 10px;">
                                <i class="bi bi-telephone-fill text-danger me-1"></i> Primary Emergency Contact
                            </small>
                            <strong class="text-dark d-block"><?= htmlspecialchars($child['parent_name']) ?></strong>
                            <div class="fs-5 fw-bold text-teal mt-1">
                                <a href="tel:<?= htmlspecialchars($child['parent_phone']) ?>" class="text-teal text-decoration-none">
                                    <?= htmlspecialchars($child['parent_phone']) ?>
                                </a>
                            </div>
                            <small class="text-muted">Legal Parent / Guardian</small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-light border h-100">
                            <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 10px;">
                                <i class="bi bi-hospital text-teal me-1"></i> Pediatric Care Protocol
                            </small>
                            <strong class="text-dark d-block">Pediatric Emergency Care</strong>
                            <?php if ($show_secondary): ?>
                                <small class="text-muted d-block mt-1">Health District: <?= htmlspecialchars($child['city'] ?: 'Certified Center') ?></small>
                            <?php endif; ?>
                            <small class="text-muted d-block mt-1">Authorized VAXIN Immunization Provider</small>
                        </div>
                    </div>
                </div>

                <!-- Residential Location (Privacy Toggleable) -->
                <?php if ($show_address && !empty($child['address'])): ?>
                    <div class="small text-muted mb-4 p-2 bg-light rounded border">
                        <i class="bi bi-geo-alt text-teal me-1"></i><strong>Home Address:</strong> <?= htmlspecialchars($child['address']) ?>, <?= htmlspecialchars($child['city']) ?>
                    </div>
                <?php endif; ?>

                <!-- Emergency First Responder Notice -->
                <div class="p-3 rounded-3 text-center" style="background-color: #F8FAFC; border: 1px dashed #CBD5E1;">
                    <p class="small text-muted mb-0" style="font-size: 11px;">
                        <i class="bi bi-info-circle me-1 text-teal"></i>
                        <strong>NOTICE TO PARAMEDICS &amp; EMERGENCY CLINICIANS:</strong> This card verifies patient blood group and clinical allergy records registered in the VAXIN Immunization Portal. If immediate intervention is required, contact the primary guardian above.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updatePrivacy() {
    var addr = document.getElementById('toggleAddress').checked ? 1 : 0;
    var sec = document.getElementById('toggleSecondary').checked ? 1 : 0;
    window.location.href = "<?= BASE_URL ?>/parent/emergency_card.php?child_id=<?= $child['id'] ?>&show_address=" + addr + "&show_secondary=" + sec;
}
</script>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
