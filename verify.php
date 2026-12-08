<?php
/**
 * VAXIN — Public Immunization Record Verification Portal
 * Verifies Smart QR Health Cards and Cryptographic Certificates
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$child_id = (int)($_GET['child_id'] ?? 0);
$token = clean_input($_GET['token'] ?? '');

$is_valid = false;
$child = null;
$records = [];

if ($child_id > 0 && !empty($token)) {
    $c_stmt = $conn->prepare("SELECT id, full_name, dob, gender, blood_group, allergies FROM children WHERE id = ? LIMIT 1");
    $c_stmt->bind_param("i", $child_id);
    $c_stmt->execute();
    $child = $c_stmt->get_result()->fetch_assoc();

    if ($child) {
        $expected = strtoupper(substr(hash('sha256', $child['id'] . '|' . $child['dob'] . '|VAXIN_SECURE_AUTH'), 0, 16));
        if (hash_equals($expected, $token)) {
            $is_valid = true;
            
            $r_stmt = $conn->prepare("
                SELECT r.*, v.vaccine_name, v.target_disease, h.hospital_name, h.city
                FROM vaccination_records r
                JOIN vaccines v ON r.vaccine_id = v.id
                JOIN hospitals h ON r.hospital_id = h.id
                WHERE r.child_id = ?
                ORDER BY r.administered_date ASC
            ");
            $r_stmt->bind_param("i", $child_id);
            $r_stmt->execute();
            $res = $r_stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $records[] = $row;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Immunization Verification — VAXIN</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --vax-teal: #147D8A;
            --vax-teal-hover: #1B8794;
            --vax-navy: #172238;
            --vax-bg: #F7F9FB;
            --vax-border: #E5EAF0;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: var(--vax-bg);
            color: var(--vax-navy);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 30px 16px;
        }
        .vax-verify-card {
            background: #FFFFFF;
            border: 1px solid var(--vax-border);
            border-radius: 18px;
            max-width: 680px;
            width: 100%;
            box-shadow: 0 16px 36px -8px rgba(23, 34, 56, 0.10);
            overflow: hidden;
        }
    </style>
</head>
<body>

<div class="vax-verify-card">
    <div class="p-4 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, var(--vax-navy) 0%, #22314E 100%); border-bottom: 3px solid var(--vax-teal);">
        <div class="d-flex align-items-center gap-3">
            <div style="width:40px;height:40px;border-radius:10px;background:var(--vax-teal);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.3rem;">
                <i class="bi bi-shield-check"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0">VAXIN Verification Ledger</h5>
                <small class="text-white-50" style="font-size: 11px;">National Childhood Immunization Registry</small>
            </div>
        </div>
        <div>
            <?php if ($is_valid): ?>
                <span class="badge bg-success px-3 py-2"><i class="bi bi-patch-check-fill me-1"></i> VERIFIED VALID</span>
            <?php else: ?>
                <span class="badge bg-danger px-3 py-2"><i class="bi bi-x-octagon-fill me-1"></i> INVALID TOKEN</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="p-4 p-md-5">
        <?php if ($is_valid): ?>
            <!-- Child Verified Profile -->
            <div class="p-3 bg-light rounded-3 border mb-4">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Verified Patient</small>
                <h4 class="fw-bold text-dark mt-1 mb-2"><?= htmlspecialchars($child['full_name']) ?></h4>
                <div class="d-flex gap-2 mb-2">
                    <span class="badge bg-white text-dark border">DOB: <?= date('d M Y', strtotime($child['dob'])) ?></span>
                    <span class="badge bg-white text-dark border">Gender: <?= ucfirst($child['gender']) ?></span>
                    <span class="badge bg-white text-dark border">Blood: <?= htmlspecialchars($child['blood_group'] ?: 'N/A') ?></span>
                </div>
                <small class="text-muted font-monospace" style="font-size: 11px;">Cryptographic Token: <?= htmlspecialchars($token) ?></small>
            </div>

            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-patch-check text-teal me-1"></i> Certified Doses Administered (<?= count($records) ?>)</h6>
            
            <div class="table-responsive">
                <table class="table table-bordered table-sm" style="font-size: 12px;">
                    <thead class="table-light">
                        <tr>
                            <th>Vaccine</th>
                            <th>Dose</th>
                            <th>Date Administered</th>
                            <th>Batch #</th>
                            <th>Hospital Facility</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($records)): ?>
                            <?php foreach ($records as $r): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($r['vaccine_name']) ?></td>
                                    <td>Dose <?= $r['dose_number'] ?></td>
                                    <td><?= date('d M Y', strtotime($r['administered_date'])) ?></td>
                                    <td class="font-monospace small"><?= htmlspecialchars($r['batch_number']) ?></td>
                                    <td><?= htmlspecialchars($r['hospital_name']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-3 text-muted">No completed vaccination records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-4" style="font-size: 11px;">
                <span class="text-muted"><i class="bi bi-clock me-1"></i>Verification Timestamp: <?= date('d M Y, h:i A') ?></span>
                <span class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i>Certified WHO-EPI Compliant</span>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="bi bi-shield-x text-danger fs-1 mb-2 d-block"></i>
                <h5 class="fw-bold text-danger">Invalid Verification Request</h5>
                <p class="text-muted small mb-0">The immunization credentials or verification token could not be cryptographically authenticated against our central registry.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
