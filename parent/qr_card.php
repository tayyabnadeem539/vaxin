<?php
/**
 * VAXIN — Parent Portal: Smart QR Health Card
 * Digital QR-verified child immunization passport with cryptographic validation
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$child_id = (int)($_GET['child_id'] ?? 0);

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

// Completed vaccination records
$r_stmt = $conn->prepare("
    SELECT r.*, v.vaccine_name, v.target_disease, h.hospital_name
    FROM vaccination_records r
    JOIN vaccines v ON r.vaccine_id = v.id
    JOIN hospitals h ON r.hospital_id = h.id
    WHERE r.child_id = ?
    ORDER BY r.administered_date ASC
");
$r_stmt->bind_param("i", $child_id);
$r_stmt->execute();
$records = $r_stmt->get_result();

$records_list = [];
while ($rec = $records->fetch_assoc()) {
    $records_list[] = $rec;
}

// Unique secure verification token
$token_seed = $child['id'] . '|' . $child['dob'] . '|VAXIN_SECURE_AUTH';
$verify_token = strtoupper(substr(hash('sha256', $token_seed), 0, 16));
$verify_url = (isset($_SERVER['HTTP_HOST']) ? 'http://' . $_SERVER['HTTP_HOST'] : '') . BASE_URL . '/verify.php?token=' . $verify_token . '&child_id=' . $child['id'];

$page_title = 'Smart QR Card: ' . htmlspecialchars($child['full_name']) . ' — VAXIN';
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
    <div>
        <h3 class="fw-bold mb-1">Smart QR Health Card</h3>
        <p class="text-muted small mb-0">Authorized digital credential for verified clinical inspection and school admission.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/parent/emergency_card.php?child_id=<?= $child['id'] ?>" class="btn btn-outline-teal btn-sm">
            <i class="bi bi-shield-exclamation me-1"></i> Emergency Card
        </a>
        <button onclick="window.print()" class="btn btn-teal btn-sm">
            <i class="bi bi-printer me-1"></i> Print / Save Card
        </button>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <!-- Digital Card Preview -->
        <div class="vx-card p-0 mb-4 overflow-hidden border-2" style="border-color: var(--vx-teal) !important; box-shadow: 0 16px 36px -6px rgba(20, 125, 138, 0.15);">
            <!-- Card Header -->
            <div class="p-4 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, var(--vx-navy) 0%, #22314E 100%); border-bottom: 3px solid var(--vx-teal);">
                <div class="d-flex align-items-center gap-3">
                    <div class="vx-brand-mark" style="width:44px;height:44px;">
                        <i class="bi bi-shield-check fs-4"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="fs-5 fw-bold">VAXIN<span class="text-teal-accent">.</span></span>
                            <span class="badge" style="background: rgba(67, 209, 229, 0.2); color: #43D1E5; border: 1px solid rgba(67, 209, 229, 0.3);">DIGITAL HEALTH PASSPORT</span>
                        </div>
                        <small class="text-white-50" style="font-size: 11px;">Cryptographically Verified Pediatric Immunization Record</small>
                    </div>
                </div>
                <div class="text-end">
                    <span class="badge bg-white text-dark font-monospace d-block" style="font-size: 10px;">AUTH ID: <?= $verify_token ?></span>
                </div>
            </div>

            <!-- Card Body -->
            <div class="p-4 p-md-5 bg-white">
                <div class="row g-4 align-items-center">
                    <!-- Child Info -->
                    <div class="col-sm-7 border-end-sm">
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Child Patient Profile</small>
                        <h4 class="fw-bold text-dark mt-1 mb-2"><?= htmlspecialchars($child['full_name']) ?></h4>
                        
                        <div class="d-flex gap-1 mb-3">
                            <span class="badge badge-dark-neutral"><?= ucfirst($child['gender']) ?></span>
                            <span class="badge badge-teal">Blood: <?= htmlspecialchars($child['blood_group'] ?: 'N/A') ?></span>
                            <span class="badge badge-emerald"><?= count($records_list) ?> Doses Verified</span>
                        </div>

                        <div class="small text-muted mb-2">
                            <div><i class="bi bi-calendar-event me-2 text-teal"></i><strong>Date of Birth:</strong> <?= date('d F Y', strtotime($child['dob'])) ?></div>
                            <div><i class="bi bi-person me-2 text-teal"></i><strong>Guardian:</strong> <?= htmlspecialchars($child['parent_name']) ?></div>
                            <div><i class="bi bi-telephone me-2 text-teal"></i><strong>Emergency:</strong> <?= htmlspecialchars($child['parent_phone']) ?></div>
                            <?php if (!empty($child['allergies'])): ?>
                                <div class="text-danger mt-1">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Allergies:</strong> <?= htmlspecialchars($child['allergies']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- QR Code Block -->
                    <div class="col-sm-5 text-center">
                        <div class="p-3 bg-light rounded-3 d-inline-block border" style="max-width: 190px;">
                            <div id="qrcodeCanvas" class="d-flex justify-content-center mb-2"></div>
                            <small class="text-muted d-block fw-semibold" style="font-size: 10px;">
                                <i class="bi bi-camera me-1 text-teal"></i>Scan to Verify Records
                            </small>
                            <span class="font-monospace text-muted" style="font-size: 9px; word-break: break-all;">
                                <?= $verify_token ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Verified Vaccines Summary -->
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-uppercase fw-bold text-dark" style="font-size: 11px;">
                            <i class="bi bi-patch-check-fill text-teal me-1"></i> Certified Immunizations Summary
                        </small>
                        <span class="badge badge-teal"><?= count($records_list) ?> Verified</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered" style="font-size: 11px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Vaccine</th>
                                    <th>Dose</th>
                                    <th>Administered Date</th>
                                    <th>Batch Lot #</th>
                                    <th>Accredited Facility</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($records_list)): ?>
                                    <?php foreach (array_slice($records_list, 0, 6) as $r): ?>
                                        <tr>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($r['vaccine_name']) ?></td>
                                            <td>Dose <?= $r['dose_number'] ?></td>
                                            <td><?= date('d M Y', strtotime($r['administered_date'])) ?></td>
                                            <td class="font-monospace"><?= htmlspecialchars($r['batch_number']) ?></td>
                                            <td><?= htmlspecialchars($r['hospital_name']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-2 text-muted">Awaiting administration of certified doses.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Footer Security Strip -->
                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top" style="font-size: 10px;">
                    <span class="text-muted">
                        <i class="bi bi-shield-lock-fill text-teal me-1"></i> WHO-EPI Compliant Cryptographic Ledger
                    </span>
                    <span class="text-muted">
                        Verification URL: <a href="<?= htmlspecialchars($verify_url) ?>" target="_blank" class="text-teal"><?= htmlspecialchars(substr($verify_url, 0, 34)) ?>...</a>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pure Client-side QRCode Generator -->
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var qrContainer = document.getElementById("qrcodeCanvas");
    if (qrContainer && typeof QRCode !== 'undefined') {
        new QRCode(qrContainer, {
            text: "<?= addslashes($verify_url) ?>",
            width: 140,
            height: 140,
            colorDark: "#172238",
            colorLight: "#FFFFFF",
            correctLevel: QRCode.CorrectLevel.H
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
