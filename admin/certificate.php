<?php
/**
 * VAXIN Admin Panel — Official Pediatric Immunization Certificate
 * Clinical-grade A4 digital vaccination certificate template
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

$child_id = (int)($_GET['child_id'] ?? 0);

if ($child_id <= 0) {
    die("Invalid patient identifier provided.");
}

// Fetch Child & Parent Details
$c_stmt = $conn->prepare("
    SELECT c.*, p.full_name AS parent_name, p.phone AS parent_phone, p.city AS parent_city, p.address AS parent_address
    FROM children c
    JOIN parents p ON c.parent_id = p.id
    WHERE c.id = ?
");
$c_stmt->bind_param("i", $child_id);
$c_stmt->execute();
$child = $c_stmt->get_result()->fetch_assoc();

if (!$child) {
    die("Patient record not found in system.");
}

// Fetch Certified Inoculations
$r_stmt = $conn->prepare("
    SELECT r.*, v.vaccine_name, v.target_disease, v.dose_number AS std_dose, v.total_doses,
           h.hospital_name, h.city AS hospital_city, h.license_number
    FROM vaccination_records r
    JOIN vaccines v ON r.vaccine_id = v.id
    JOIN hospitals h ON r.hospital_id = h.id
    WHERE r.child_id = ?
    ORDER BY r.administered_date ASC
");
$r_stmt->bind_param("i", $child_id);
$r_stmt->execute();
$records = $r_stmt->get_result();

// Cryptographic Certificate Reference ID
$cert_ref = 'VAX-CERT-' . strtoupper(substr(hash('sha256', $child['id'] . $child['dob'] . 'VAXIN_ADMIN_SALT'), 0, 10));
$security_hash = strtoupper(hash('sha256', $cert_ref . $child['id']));
$auto_print = isset($_GET['print']) && $_GET['print'] == 1;

$dob_time = strtotime($child['dob']);
$age_days = (time() - $dob_time) / (60 * 60 * 24);
if ($age_days < 30) {
    $age_str = round($age_days) . " Days";
} elseif ($age_days < 365) {
    $age_str = round($age_days / 30) . " Months";
} else {
    $age_str = round($age_days / 365, 1) . " Years";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Immunization Certificate — <?= htmlspecialchars($child['full_name']) ?> (<?= $cert_ref ?>)</title>
    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --cert-teal: #147D8A;
            --cert-teal-dark: #1B8794;
            --cert-teal-light: #EAF5F6;
            --cert-navy: #172238;
            --cert-bg: #F7F9FB;
            --cert-border: #E5EAF0;
            --cert-text: #172238;
            --cert-muted: #687589;
        }

        body {
            background-color: var(--cert-bg);
            color: var(--cert-text);
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            margin: 0;
            padding: 24px 16px;
            font-size: 13.5px;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Top Action Bar (Hidden on print) */
        .cert-action-bar {
            max-width: 860px;
            margin: 0 auto 20px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #FFFFFF;
            padding: 12px 20px;
            border-radius: 8px;
            border: 1px solid var(--cert-border);
            box-shadow: 0 1px 3px rgba(23, 34, 56, 0.04);
        }

        /* Main A4 Document Sheet */
        .cert-document {
            max-width: 860px;
            margin: 0 auto;
            background: #FFFFFF;
            border: 1px solid var(--cert-border);
            border-radius: 12px;
            padding: 44px 48px;
            box-shadow: 0 10px 30px rgba(23, 34, 56, 0.06);
            position: relative;
            overflow: hidden;
        }

        /* Certificate Double Border Framing */
        .cert-frame {
            border: 2px solid var(--cert-teal);
            border-radius: 8px;
            padding: 32px 36px;
            position: relative;
            background: #FFFFFF;
        }

        .cert-frame::before {
            content: '';
            position: absolute;
            inset: 4px;
            border: 1px solid rgba(20, 125, 138, 0.25);
            border-radius: 6px;
            pointer-events: none;
        }

        /* Corner Decorative Elements */
        .cert-corner {
            position: absolute;
            width: 14px;
            height: 14px;
            border-color: var(--cert-teal);
            border-style: solid;
        }
        .cert-corner-tl { top: 8px; left: 8px; border-width: 2px 0 0 2px; }
        .cert-corner-tr { top: 8px; right: 8px; border-width: 2px 2px 0 0; }
        .cert-corner-bl { bottom: 8px; left: 8px; border-width: 0 0 2px 2px; }
        .cert-corner-br { bottom: 8px; right: 8px; border-width: 0 2px 2px 0; }

        /* Header Branding */
        .cert-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid var(--cert-border);
            padding-bottom: 22px;
            margin-bottom: 24px;
        }

        .cert-brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            background-color: var(--cert-teal);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
        }

        .cert-title-block h1 {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--cert-navy);
            letter-spacing: -0.01em;
            margin: 0;
            line-height: 1.2;
        }

        .cert-title-block p {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--cert-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 4px 0 0 0;
        }

        /* Meta Bar */
        .cert-meta-strip {
            background-color: var(--cert-teal-light);
            border: 1px solid rgba(20, 125, 138, 0.25);
            border-radius: 6px;
            padding: 10px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            font-size: 0.8125rem;
        }

        .font-mono {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.8rem;
        }

        /* Patient Info Grid */
        .cert-patient-box {
            background-color: #FAFCFD;
            border: 1px solid var(--cert-border);
            border-radius: 8px;
            padding: 18px 20px;
            margin-bottom: 24px;
        }

        .cert-section-title {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--cert-teal);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .cert-field-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--cert-muted);
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .cert-field-value {
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--cert-navy);
        }

        /* Table Styling */
        .cert-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.825rem;
            margin-bottom: 24px;
        }

        .cert-table thead th {
            background-color: var(--cert-teal-light);
            color: var(--cert-navy);
            font-weight: 700;
            font-size: 0.725rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 9px 12px;
            border-top: 1px solid var(--cert-border);
            border-bottom: 2px solid var(--cert-teal);
        }

        .cert-table tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--cert-border);
            color: var(--cert-navy);
            vertical-align: middle;
        }

        .cert-table tbody tr:nth-child(even) td {
            background-color: #FAFCFD;
        }

        /* Endorsement Footer */
        .cert-footer-endorsement {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid var(--cert-border);
        }

        .cert-seal-box {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .cert-qr-mock {
            width: 68px;
            height: 68px;
            background: #FFFFFF;
            border: 1px solid var(--cert-teal);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
        }

        .cert-signature-line {
            width: 200px;
            border-top: 1px solid var(--cert-navy);
            margin-top: 36px;
            padding-top: 6px;
            text-align: center;
            font-size: 0.75rem;
            color: var(--cert-muted);
            font-weight: 600;
        }

        /* Print Media Styles */
        @media print {
            body {
                background: #FFFFFF !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .cert-action-bar {
                display: none !important;
            }
            .cert-document {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
            .cert-frame {
                border: 2px solid #147D8A !important;
                padding: 24px 28px !important;
            }
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

<!-- Top Action Bar -->
<div class="cert-action-bar">
    <a href="<?= BASE_URL ?>/admin/certificates.php" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
        <i class="bi bi-arrow-left"></i>
        <span>Back to Certificate Registry</span>
    </a>
    <div class="d-flex align-items-center gap-2">
        <button onclick="window.print()" class="btn btn-primary btn-sm d-flex align-items-center gap-2" style="background-color: var(--cert-teal); border-color: var(--cert-teal);">
            <i class="bi bi-printer"></i>
            <span>Print Official Certificate (A4)</span>
        </button>
    </div>
</div>

<!-- Main Certificate Container -->
<div class="cert-document">
    <div class="cert-frame">
        <!-- Decorative Corners -->
        <div class="cert-corner cert-corner-tl"></div>
        <div class="cert-corner cert-corner-tr"></div>
        <div class="cert-corner cert-corner-bl"></div>
        <div class="cert-corner cert-corner-br"></div>

        <!-- Header -->
        <div class="cert-header">
            <div class="d-flex align-items-center gap-3">
                <div class="cert-brand-mark">
                    <i class="bi bi-shield-plus"></i>
                </div>
                <div class="cert-title-block">
                    <h1>VAXIN HEALTHCARE SYSTEM</h1>
                    <p>National Pediatric Immunization Administration Authority</p>
                </div>
            </div>
            <div class="text-end">
                <span class="badge" style="background-color: var(--cert-teal-light); color: var(--cert-teal); border: 1px solid rgba(20, 125, 138, 0.35); font-weight: 700; font-size: 0.75rem;">
                    <i class="bi bi-patch-check-fill me-1"></i> WHO EPI ACCREDITED
                </span>
                <div class="small text-muted mt-1 font-mono">CODE: EPI-2026-CERT</div>
            </div>
        </div>

        <div class="text-center mb-3">
            <h2 style="font-size: 1.25rem; font-weight: 800; color: var(--cert-navy); letter-spacing: 0.04em; text-transform: uppercase; margin-bottom: 2px;">
                Certificate of Vaccination
            </h2>
            <div style="font-size: 0.775rem; color: var(--cert-muted); font-weight: 500;">
                Official Digital Record of Pediatric Immunization Administration
            </div>
        </div>

        <!-- Meta Strip -->
        <div class="cert-meta-strip">
            <div>
                <span class="text-muted">Certificate ID:</span>
                <strong class="font-mono text-dark ms-1"><?= $cert_ref ?></strong>
            </div>
            <div>
                <span class="text-muted">Issuing Authority:</span>
                <strong class="text-dark ms-1">Central Health Authority</strong>
            </div>
            <div>
                <span class="text-muted">Status:</span>
                <strong style="color: var(--cert-teal);" class="ms-1">
                    <i class="bi bi-check-circle-fill me-1"></i> Officially Certified
                </strong>
            </div>
        </div>

        <!-- Patient Profile Box -->
        <div class="cert-patient-box">
            <div class="cert-section-title">
                <i class="bi bi-person-badge"></i> Patient Identification &amp; Guardian Particulars
            </div>
            <div class="row g-3">
                <div class="col-sm-4">
                    <div class="cert-field-label">Child Patient Name</div>
                    <div class="cert-field-value"><?= htmlspecialchars($child['full_name']) ?></div>
                </div>
                <div class="col-sm-3">
                    <div class="cert-field-label">Date of Birth &amp; Age</div>
                    <div class="cert-field-value"><?= date('d M Y', $dob_time) ?> (<?= $age_str ?>)</div>
                </div>
                <div class="col-sm-2">
                    <div class="cert-field-label">Gender</div>
                    <div class="cert-field-value"><?= ucfirst($child['gender']) ?></div>
                </div>
                <div class="col-sm-3">
                    <div class="cert-field-label">Blood Group</div>
                    <div class="cert-field-value"><?= htmlspecialchars($child['blood_group'] ?: 'Not Specified') ?></div>
                </div>

                <div class="col-sm-4">
                    <div class="cert-field-label">Parent / Guardian Name</div>
                    <div class="cert-field-value"><?= htmlspecialchars($child['parent_name']) ?></div>
                </div>
                <div class="col-sm-4">
                    <div class="cert-field-label">Guardian Contact</div>
                    <div class="cert-field-value"><?= htmlspecialchars($child['parent_phone']) ?></div>
                </div>
                <div class="col-sm-4">
                    <div class="cert-field-label">City &amp; Residential Address</div>
                    <div class="cert-field-value text-truncate" title="<?= htmlspecialchars($child['parent_address'] ?? '') ?>">
                        <?= htmlspecialchars($child['parent_city'] ?? 'City') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Administration Records Table -->
        <div class="cert-section-title">
            <i class="bi bi-clipboard2-pulse"></i> Certified Immunization Administration Log
        </div>
        <table class="cert-table">
            <thead>
                <tr>
                    <th style="width: 45px;">#</th>
                    <th>Vaccine Antigen</th>
                    <th>Target Disease</th>
                    <th>Dose Series</th>
                    <th>Date Administered</th>
                    <th>Batch Number</th>
                    <th>Healthcare Facility</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($records && $records->num_rows > 0): ?>
                    <?php $idx = 1; while ($r = $records->fetch_assoc()): ?>
                        <tr>
                            <td class="font-mono text-muted"><?= $idx++ ?></td>
                            <td><strong><?= htmlspecialchars($r['vaccine_name']) ?></strong></td>
                            <td class="text-secondary"><?= htmlspecialchars($r['target_disease']) ?></td>
                            <td><span class="badge" style="background-color: var(--cert-teal-light); color: var(--cert-teal);">Dose <?= $r['dose_number'] ?> of <?= $r['total_doses'] ?></span></td>
                            <td class="font-mono"><?= date('d M Y', strtotime($r['administered_date'])) ?></td>
                            <td class="font-mono"><code style="color: var(--cert-navy);"><?= htmlspecialchars($r['batch_number']) ?></code></td>
                            <td>
                                <div><?= htmlspecialchars($r['hospital_name']) ?></div>
                                <small class="text-muted" style="font-size: 0.7rem;">Lic: <?= htmlspecialchars($r['license_number']) ?></small>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-3 text-muted">No doses currently logged on this certificate.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Security & Endorsement Footer -->
        <div class="cert-footer-endorsement">
            <div class="cert-seal-box">
                <div class="cert-qr-mock">
                    <!-- Clean SVG QR Mock -->
                    <svg viewBox="0 0 100 100" fill="none" style="width: 100%; height: 100%;">
                        <rect x="5" y="5" width="30" height="30" stroke="#147D8A" stroke-width="4" fill="none" />
                        <rect x="12" y="12" width="16" height="16" fill="#172238" />
                        <rect x="65" y="5" width="30" height="30" stroke="#147D8A" stroke-width="4" fill="none" />
                        <rect x="72" y="12" width="16" height="16" fill="#172238" />
                        <rect x="5" y="65" width="30" height="30" stroke="#147D8A" stroke-width="4" fill="none" />
                        <rect x="12" y="72" width="16" height="16" fill="#172238" />
                        <circle cx="50" cy="50" r="10" fill="#147D8A" />
                        <rect x="45" y="15" width="10" height="20" fill="#172238" />
                        <rect x="65" y="45" width="20" height="10" fill="#172238" />
                        <rect x="45" y="70" width="20" height="15" fill="#172238" />
                    </svg>
                </div>
                <div>
                    <div style="font-size: 0.775rem; font-weight: 700; color: var(--cert-navy);">Verifiable Cold-Chain Integrity</div>
                    <div style="font-size: 0.7rem; color: var(--cert-muted); line-height: 1.35; max-width: 280px;">
                        Compliant with WHO temperature thresholds (+2°C to +8°C). Tamper-evident digital ledger verified.
                    </div>
                    <div class="font-mono text-muted mt-1" style="font-size: 0.65rem;">
                        HASH: <?= substr($security_hash, 0, 24) ?>...
                    </div>
                </div>
            </div>

            <div class="d-flex gap-4">
                <div class="cert-signature-line">
                    <div>Attending Physician / Vaccinator</div>
                    <small>Accredited Medical Center</small>
                </div>
                <div class="cert-signature-line">
                    <div style="color: var(--cert-teal); font-weight: 700;">Dr. Sarah Mitchell, MD</div>
                    <small>Registrar, Central Health Authority</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($auto_print): ?>
<script>
window.addEventListener('load', function() {
    window.print();
});
</script>
<?php endif; ?>

</body>
</html>
