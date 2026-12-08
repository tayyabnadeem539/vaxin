<?php
/**
 * VAXIN — Hospital Management Portal: Record Vaccine Administration
 * Clinical verification, batch allocation, and parent notification issuance
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('hospital');

$hospital_id = $_SESSION['hospital_id'] ?? 0;
$apt_id = (int)($_GET['appointment_id'] ?? 0);
$error = '';

if ($apt_id <= 0) {
    redirect('/hospital/appointments.php');
}

$stmt = $conn->prepare("
    SELECT a.*, c.full_name AS child_name, c.dob, c.gender, c.blood_group, c.allergies, c.parent_id,
           p.full_name AS parent_name, p.phone AS parent_phone, p.user_id AS parent_user_id, p.id AS parent_id,
           u.email AS parent_email,
           v.vaccine_name, v.target_disease, v.dose_number,
           h.hospital_name
    FROM appointments a
    JOIN children c ON a.child_id = c.id
    JOIN parents p ON c.parent_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN vaccines v ON a.vaccine_id = v.id
    JOIN hospitals h ON a.hospital_id = h.id
    WHERE a.id = ? AND a.hospital_id = ?
");
$stmt->bind_param("ii", $apt_id, $hospital_id);
$stmt->execute();
$appointment = $stmt->get_result()->fetch_assoc();

if (!$appointment) {
    set_flash('danger', 'Appointment not found.');
    redirect('/hospital/appointments.php');
}

if ($appointment['status'] === 'completed') {
    set_flash('info', 'This vaccination administration has already been completed.');
    redirect('/hospital/appointments.php');
}

$stock_stmt = $conn->prepare("SELECT available_doses, batch_number FROM hospital_vaccine_stock WHERE hospital_id = ? AND vaccine_id = ?");
$stock_stmt->bind_param("ii", $hospital_id, $appointment['vaccine_id']);
$stock_stmt->execute();
$current_stock = $stock_stmt->get_result()->fetch_assoc();
$available_qty = $current_stock['available_doses'] ?? 0;
$suggested_batch = $current_stock['batch_number'] ?? 'LOT-' . date('Ymd');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $administered_date = clean_input($_POST['administered_date'] ?? date('Y-m-d'));
    $batch_number = clean_input($_POST['batch_number'] ?? '');
    $administered_by = clean_input($_POST['administered_by'] ?? '');
    $notes = clean_input($_POST['notes'] ?? '');

    if (empty($batch_number)) {
        $error = 'Vaccine lot/batch number is required.';
    } else {
        $conn->begin_transaction();
        try {
            $rec_stmt = $conn->prepare("
                INSERT INTO vaccination_records (appointment_id, child_id, hospital_id, vaccine_id, dose_number, administered_date, batch_number, administered_by, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $rec_stmt->bind_param("iiiiissss", 
                $apt_id, 
                $appointment['child_id'], 
                $hospital_id, 
                $appointment['vaccine_id'], 
                $appointment['dose_number'], 
                $administered_date, 
                $batch_number, 
                $administered_by, 
                $notes
            );
            $rec_stmt->execute();
            $rec_stmt->close();

            $upd_stmt = $conn->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
            $upd_stmt->bind_param("i", $apt_id);
            $upd_stmt->execute();
            $upd_stmt->close();

            if ($available_qty > 0) {
                $dec_stmt = $conn->prepare("UPDATE hospital_vaccine_stock SET available_doses = available_doses - 1 WHERE hospital_id = ? AND vaccine_id = ? AND available_doses > 0");
                $dec_stmt->bind_param("ii", $hospital_id, $appointment['vaccine_id']);
                $dec_stmt->execute();
                $dec_stmt->close();
            }

            $conn->commit();

            require_once __DIR__ . '/../config/mail.php';
            require_once __DIR__ . '/../includes/mail_templates.php';

            // Notify parent in-app
            $cert_token = generate_cert_token($appointment['child_id'], $appointment['parent_id']);
            $cert_url = BASE_URL . '/parent/certificate.php?child_id=' . $appointment['child_id'];
            $subject_notif = "Vaccination Successfully Completed — {$appointment['child_name']} ({$appointment['vaccine_name']}) ✓";
            $msg_notif = "
                <strong>{$appointment['child_name']}</strong> has been successfully vaccinated with
                <strong>{$appointment['vaccine_name']} (Dose {$appointment['dose_number']})</strong>
                at <strong>{$appointment['hospital_name']}</strong> on " . date('d M Y', strtotime($administered_date)) . ".
                <br><br>
                You can now <a href='{$cert_url}' target='_blank'>download the official certificate</a> from your Parent Portal.
            ";
            send_notification($conn, $appointment['parent_user_id'], 'vaccination_done', $subject_notif, $msg_notif);

            // Send Automated Email Notification with Anti-duplicate Protection
            $email_note = '';
            if (!is_email_already_sent($conn, $apt_id, 'vaccination_completed')) {
                $email_payload = [
                    'guardian_name'     => $appointment['parent_name'],
                    'child_name'        => $appointment['child_name'],
                    'vaccine_name'      => $appointment['vaccine_name'],
                    'dose_number'       => $appointment['dose_number'],
                    'target_disease'    => $appointment['target_disease'],
                    'administered_date' => $administered_date,
                    'hospital_name'     => $appointment['hospital_name'],
                    'doctor_name'       => $administered_by,
                    'batch_number'      => $batch_number,
                    'appointment_code'  => $appointment['appointment_code'],
                    'child_id'          => $appointment['child_id'],
                    'parent_id'         => $appointment['parent_id']
                ];
                $tpl = build_vaccination_completed_email($email_payload);
                $mail_res = send_vaxin_email(
                    $conn,
                    $appointment['parent_email'],
                    $appointment['parent_name'],
                    $tpl['subject'],
                    $tpl['html'],
                    $tpl['text'],
                    $apt_id,
                    'vaccination_completed'
                );

                if ($mail_res['success']) {
                    $email_note = " Completion email & certificate download link dispatched to {$appointment['parent_email']}.";
                } else {
                    $email_note = " (Note: Email delivery notice: " . htmlspecialchars($mail_res['message']) . ")";
                }
            }

            set_flash('success', "Vaccine administered and recorded successfully. Certificate issued to parent.{$email_note}");
            redirect('/hospital/appointments.php');
            redirect('/hospital/appointments.php');
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Administration failed: ' . $e->getMessage();
        }
    }
}

$page_title = 'Record Vaccine Administration — VAXIN';
require_once __DIR__ . '/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="hosp-card p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4 border-bottom pb-3">
                <div class="hosp-ico" style="width: 44px; height: 44px; font-size: 1.3rem;">
                    <i class="bi bi-syringe"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-1">Record Vaccine Administration</h3>
                    <p class="text-muted small mb-0">Record clinical lot details, decrement facility inventory, and finalize the patient's record.</p>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Patient & Vaccine Verification Card -->
            <div class="hosp-card hosp-inner p-3 mb-4">
                <div class="row g-3">
                    <div class="col-md-6 border-end">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 11px;">Child Patient</small>
                        <strong class="fs-5 text-dark d-block"><?= htmlspecialchars($appointment['child_name']) ?></strong>
                        <div class="d-flex gap-1 mt-1">
                            <span class="badge badge-dark-neutral"><?= ucfirst($appointment['gender']) ?></span>
                            <span class="badge badge-teal">Blood: <?= htmlspecialchars($appointment['blood_group'] ?: 'N/A') ?></span>
                        </div>
                        <?php if (!empty($appointment['allergies'])): ?>
                            <div class="mt-2">
                                <span class="badge badge-danger-soft">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Allergy: <?= htmlspecialchars($appointment['allergies']) ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6 ps-md-4">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 11px;">Target Vaccine Dose</small>
                        <strong class="fs-5 text-teal d-block"><?= htmlspecialchars($appointment['vaccine_name']) ?></strong>
                        <span class="badge badge-teal mt-1">Dose <?= $appointment['dose_number'] ?> &middot; <?= htmlspecialchars($appointment['target_disease']) ?></span>
                        <div class="small text-muted mt-2">
                            <i class="bi bi-person me-1"></i>Parent: <?= htmlspecialchars($appointment['parent_name']) ?> (<?= htmlspecialchars($appointment['parent_phone']) ?>)
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stock Verification Notice -->
            <div class="p-3 rounded-3 mb-4 d-flex align-items-center gap-2" style="background-color: var(--hosp-teal-light); border: 1px solid var(--hosp-teal-border);">
                <i class="bi bi-boxes text-teal fs-5 flex-shrink-0"></i>
                <div class="small text-teal">
                    Current Facility Stock: <strong><?= $available_qty ?> dose(s)</strong> available. Saving this record will automatically decrement 1 dose from your inventory.
                </div>
            </div>

            <!-- Administration Form -->
            <form method="POST" action="">
                <?= csrf_field() ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="hosp-label">Administration Date <span class="text-danger">*</span></label>
                        <input type="date" 
                               name="administered_date" 
                               class="hosp-input" 
                               required 
                               value="<?= date('Y-m-d') ?>" 
                               max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="hosp-label">Vaccine Lot / Batch # <span class="text-danger">*</span></label>
                        <input type="text" 
                               name="batch_number" 
                               class="hosp-input font-monospace" 
                               required 
                               value="<?= htmlspecialchars($suggested_batch) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="hosp-label">Administering Clinician Name</label>
                    <input type="text" 
                           name="administered_by" 
                           class="hosp-input" 
                           value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" 
                           placeholder="e.g. Dr. Jane Smith, MD">
                </div>

                <div class="mb-4">
                    <label class="hosp-label">Clinical Remarks / Reaction Notes (Optional)</label>
                    <textarea name="notes" 
                              class="hosp-input" 
                              rows="2" 
                              placeholder="e.g. Administered in left deltoid, patient tolerated dose well without adverse reaction."></textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <a href="<?= BASE_URL ?>/hospital/appointments.php" class="btn btn-outline-teal">
                        <i class="bi bi-arrow-left me-1"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-teal px-4 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Save &amp; Finalize Administration
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
