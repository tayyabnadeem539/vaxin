<?php
/**
 * VAXIN — Official Child Immunization Certificate
 * Certified clinical health record and verification ledger
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/mail.php';

$child_id   = (int)($_GET['child_id'] ?? 0);
$auth_token = clean_input($_GET['auth_token'] ?? '');
$auto_download = (isset($_GET['download']) && $_GET['download'] === '1');

if ($child_id <= 0) {
    die("Invalid child ID specified.");
}

// Fetch child + parent profile
$c_stmt = $conn->prepare("
    SELECT c.*, p.id AS parent_id, p.full_name AS parent_name, p.phone AS parent_phone, p.city, p.address
    FROM children c
    JOIN parents p ON c.parent_id = p.id
    WHERE c.id = ?
");
$c_stmt->bind_param("i", $child_id);
$c_stmt->execute();
$child = $c_stmt->get_result()->fetch_assoc();
$c_stmt->close();

if (!$child) {
    die("Child record not found in national immunization database.");
}

// Cryptographic / Session Authorization Verification
$is_authorized = false;

// 1. Verify Signed Cryptographic Token (from automated email download link)
if (!empty($auth_token)) {
    if (verify_cert_token($child_id, $child['parent_id'], $auth_token)) {
        $is_authorized = true;
    } else {
        die("Security Error: The certificate authorization signature is invalid or expired.");
    }
}

// 2. If no token, verify Active Authenticated Session
if (!$is_authorized) {
    if (!isset($_SESSION['user_id'])) {
        $redirect_dest = BASE_URL . '/parent/certificate.php?child_id=' . $child_id . ($auto_download ? '&download=1' : '');
        redirect('/auth/login.php?redirect_to=' . urlencode($redirect_dest));
    }

    $role = $_SESSION['role'] ?? '';
    if ($role === 'parent') {
        $session_parent_id = $_SESSION['parent_id'] ?? 0;
        if ((int)$child['parent_id'] === (int)$session_parent_id) {
            $is_authorized = true;
        } else {
            // Check family sharing authorized delegation
            $fs_stmt = $conn->prepare("SELECT id FROM family_shares WHERE parent_id = ? AND guardian_email = ? AND status = 'active'");
            $user_email = $_SESSION['email'] ?? '';
            $fs_stmt->bind_param("is", $child['parent_id'], $user_email);
            $fs_stmt->execute();
            if ($fs_stmt->get_result()->num_rows > 0) {
                $is_authorized = true;
            }
            $fs_stmt->close();
        }
    } elseif (in_array($role, ['admin', 'hospital'], true)) {
        $is_authorized = true;
    }

    if (!$is_authorized) {
        die("Access Denied: You do not have permission to access or download this child's health record.");
    }
}

// Load Certified Records
$r_stmt = $conn->prepare("
    SELECT r.*, v.vaccine_name, v.target_disease, h.hospital_name, h.city AS hospital_city
    FROM vaccination_records r
    JOIN vaccines v ON r.vaccine_id = v.id
    JOIN hospitals h ON r.hospital_id = h.id
    WHERE r.child_id = ?
    ORDER BY r.administered_date ASC
");
$r_stmt->bind_param("i", $child_id);
$r_stmt->execute();
$records = $r_stmt->get_result();

$cert_hash = strtoupper(substr(hash('sha256', $child['id'] . $child['dob'] . 'VAXIN_SECRET'), 0, 12));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Immunization Certificate — <?= htmlspecialchars($child['full_name']) ?></title>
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
            padding: 40px 16px;
            margin: 0;
            -webkit-font-smoothing: antialiased;
        }

        .cert-container {
            max-width: 900px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 16px 40px -10px rgba(23, 34, 56, 0.12);
            border: 1px solid var(--vax-border);
        }

        .cert-header {
            background: linear-gradient(135deg, var(--vax-navy) 0%, #22314E 100%);
            color: #FFFFFF;
            padding: 34px 40px;
            position: relative;
            border-bottom: 3px solid var(--vax-teal);
        }

        .cert-brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: var(--vax-teal);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .cert-body {
            padding: 38px 40px;
        }

        .cert-meta-box {
            background-color: #F8FAFC;
            border: 1px solid var(--vax-border);
            border-radius: 12px;
            padding: 22px 24px;
            margin-bottom: 30px;
        }

        .cert-table th {
            background-color: #F8FAFC;
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #687589;
            padding: 12px 14px;
            border-bottom: 2px solid var(--vax-border);
        }

        .cert-table td {
            padding: 14px;
            vertical-align: middle;
            font-size: 0.88rem;
            border-bottom: 1px solid var(--vax-border);
        }

        .cert-seal {
            border: 2px dashed var(--vax-teal);
            border-radius: 12px;
            padding: 16px;
            background-color: #EAF5F6;
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        @media print {
            body {
                background: #FFFFFF !important;
                padding: 0 !important;
            }
            .cert-container {
                box-shadow: none !important;
                border: 1px solid #CBD5E1 !important;
                border-radius: 0 !important;
                max-width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<!-- Print Controls -->
<div class="text-center no-print mb-4 d-flex justify-content-center align-items-center gap-2">
    <button onclick="window.print()" class="btn btn-primary px-4 py-2 fw-bold" style="background-color: var(--vax-teal); border: none;">
        <i class="bi bi-file-earmark-arrow-down-fill me-1"></i> Download PDF / Print Certificate
    </button>
    <a href="<?= BASE_URL ?>/parent/downloads.php?child_id=<?= (int)$child_id ?>" class="btn btn-outline-teal px-3 py-2 fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Return to Parent Portal
    </a>
</div>

<!-- Certificate Document -->
<div class="cert-container">
    <!-- Header -->
    <div class="cert-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <span class="cert-brand-mark"><i class="bi bi-shield-check"></i></span>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-4 fw-bold" style="letter-spacing: -0.02em;">VAXIN<span style="color: #43D1E5;">.</span></span>
                    <span class="badge" style="background: rgba(67, 209, 229, 0.2); color: #43D1E5; border: 1px solid rgba(67, 209, 229, 0.4);">CERTIFIED IMMUNIZATION RECORD</span>
                </div>
                <div class="small text-white-50 mt-1">Official WHO-EPI Compliant Childhood Vaccination Ledger</div>
            </div>
        </div>
        <div class="text-end">
            <span class="badge bg-white text-dark font-monospace d-block px-3 py-2" style="font-size: 0.82rem;">
                VERIFICATION ID: <?= $cert_hash ?>
            </span>
            <small class="text-white-50 mt-1 d-block">Issued: <?= date('d F Y') ?></small>
        </div>
    </div>

    <!-- Body -->
    <div class="cert-body">
        <!-- Child and Guardian Metadata -->
        <div class="cert-meta-box">
            <div class="row g-3">
                <div class="col-md-6 border-end">
                    <div class="mb-2">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 11px;">Child Full Name</small>
                        <strong class="fs-5 text-dark"><?= htmlspecialchars($child['full_name']) ?></strong>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <small class="text-muted d-block" style="font-size: 11px;">Date of Birth</small>
                            <strong class="text-dark"><?= date('d F Y', strtotime($child['dob'])) ?></strong>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block" style="font-size: 11px;">Gender / Blood Group</small>
                            <strong class="text-dark"><?= ucfirst($child['gender']) ?> &middot; <?= htmlspecialchars($child['blood_group'] ?: 'N/A') ?></strong>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 ps-md-4">
                    <div class="mb-2">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 11px;">Parent / Legal Guardian</small>
                        <strong class="fs-5 text-dark"><?= htmlspecialchars($child['parent_name']) ?></strong>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <small class="text-muted d-block" style="font-size: 11px;">Contact Phone</small>
                            <strong class="text-dark"><?= htmlspecialchars($child['parent_phone']) ?></strong>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block" style="font-size: 11px;">City / District</small>
                            <strong class="text-dark"><?= htmlspecialchars($child['city'] ?: 'Registered') ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ledger Table Heading -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold text-dark text-uppercase mb-0">
                <i class="bi bi-patch-check-fill text-teal me-1"></i> Certified Immunization Ledger
            </h6>
            <small class="text-muted font-monospace">EPI Schedule Traceable</small>
        </div>

        <!-- Records Table -->
        <table class="table cert-table table-bordered mb-4">
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>Vaccine Name</th>
                    <th>Target Disease</th>
                    <th>Dose</th>
                    <th>Date Administered</th>
                    <th>Batch Number</th>
                    <th>Accredited Facility</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($records && $records->num_rows > 0): ?>
                    <?php $i = 1; while ($r = $records->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($r['vaccine_name']) ?></td>
                            <td><?= htmlspecialchars($r['target_disease']) ?></td>
                            <td><span class="badge bg-light text-dark border">Dose <?= $r['dose_number'] ?></span></td>
                            <td class="fw-semibold text-dark"><?= date('d M Y', strtotime($r['administered_date'])) ?></td>
                            <td class="font-monospace small"><?= htmlspecialchars($r['batch_number']) ?></td>
                            <td>
                                <div class="small fw-bold text-dark"><?= htmlspecialchars($r['hospital_name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($r['hospital_city']) ?></small>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-clock-history fs-3 d-block mb-1 text-muted"></i>
                            No administered vaccination records certified yet for this child profile.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Sign-off & Verification Seal -->
        <div class="row align-items-center pt-4 border-top mt-4">
            <div class="col-md-7">
                <div class="cert-seal">
                    <i class="bi bi-patch-check-fill fs-2" style="color: var(--vax-teal);"></i>
                    <div>
                        <div class="fw-bold" style="color: var(--vax-teal); font-size: 0.88rem;">CERTIFIED CLINICAL RECORD</div>
                        <small class="text-muted" style="font-size: 11px;">Validated against the central VAXIN health immunization repository. All batch lots certified.</small>
                    </div>
                </div>
            </div>
            <div class="col-md-5 text-md-end mt-3 mt-md-0">
                <small class="text-muted d-block" style="font-size: 11px;">CENTRAL HEALTH AUTHORITY</small>
                <div class="fw-bold text-dark mt-1">Authorized Immunization Registry</div>
                <div class="text-muted font-monospace" style="font-size: 10px;">SHA256: <?= $cert_hash ?></div>
            </div>
        </div>
    </div>
</div>

<?php if ($auto_download): ?>
<script>
window.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        window.print();
    }, 600);
});
</script>
<?php endif; ?>
</body>
</html>
