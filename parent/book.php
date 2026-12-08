<?php
/**
 * VAXIN — Parent Portal: Book Vaccination
 * Schedule childhood immunization appointments with accredited medical facilities
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;
$preset_child_id = (int)($_GET['child_id'] ?? 0);
$preset_vaccine_id = (int)($_GET['vaccine_id'] ?? 0);
$preset_hospital_id = (int)($_GET['hospital_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $child_id = (int)($_POST['child_id'] ?? 0);
    $hospital_id = (int)($_POST['hospital_id'] ?? 0);
    $vaccine_id = (int)($_POST['vaccine_id'] ?? 0);
    $appointment_date = clean_input($_POST['appointment_date'] ?? '');
    $appointment_time = clean_input($_POST['appointment_time'] ?? '');
    $remarks = clean_input($_POST['remarks'] ?? '');

    if ($child_id <= 0 || $hospital_id <= 0 || $vaccine_id <= 0 || empty($appointment_date) || empty($appointment_time)) {
        $error = 'Please complete all required appointment fields.';
    } elseif (strtotime($appointment_date) < strtotime(date('Y-m-d'))) {
        $error = 'Appointment date cannot be in the past.';
    } else {
        $c_chk = $conn->prepare("SELECT id FROM children WHERE id = ? AND parent_id = ?");
        $c_chk->bind_param("ii", $child_id, $parent_id);
        $c_chk->execute();
        if ($c_chk->get_result()->num_rows === 0) {
            $error = 'Invalid child selected.';
        } else {
            // Check hospital accreditation & active status
            $h_chk = $conn->prepare("
                SELECT h.id, h.hospital_name, u.status 
                FROM hospitals h 
                JOIN users u ON h.user_id = u.id 
                WHERE h.id = ?
            ");
            $h_chk->bind_param("i", $hospital_id);
            $h_chk->execute();
            $h_row = $h_chk->get_result()->fetch_assoc();

            if (!$h_row || $h_row['status'] !== 'active') {
                $error = 'The selected medical center is currently inactive or unaccredited for appointments.';
            } else {
                // Check slot saturation (maximum 10 simultaneous appointments per hour)
                $slot_chk = $conn->prepare("
                    SELECT COUNT(*) AS slot_count 
                    FROM appointments 
                    WHERE hospital_id = ? AND appointment_date = ? AND appointment_time = ? AND status IN ('pending', 'confirmed')
                ");
                $slot_chk->bind_param("iss", $hospital_id, $appointment_date, $appointment_time);
                $slot_chk->execute();
                $slot_count = (int)($slot_chk->get_result()->fetch_assoc()['slot_count'] ?? 0);

                if ($slot_count >= 10) {
                    $error = 'The selected appointment time slot is fully booked at this center. Please select an alternative hour or date.';
                } else {
                    $dup_stmt = $conn->prepare("SELECT id FROM appointments WHERE child_id = ? AND vaccine_id = ? AND status IN ('pending', 'confirmed')");
                    $dup_stmt->bind_param("ii", $child_id, $vaccine_id);
                    $dup_stmt->execute();
                    if ($dup_stmt->get_result()->num_rows > 0) {
                        $error = 'An active appointment for this vaccine is already scheduled.';
                    } else {
                        // Real-time stock verification & transaction lock
                        $conn->begin_transaction();
                        try {
                            $stock_stmt = $conn->prepare("SELECT available_doses FROM hospital_vaccine_stock WHERE hospital_id = ? AND vaccine_id = ? FOR UPDATE");
                            $stock_stmt->bind_param("ii", $hospital_id, $vaccine_id);
                            $stock_stmt->execute();
                            $stock_res = $stock_stmt->get_result();
                            $stock_row = $stock_res->fetch_assoc();
                            $available_doses = $stock_row ? (int)$stock_row['available_doses'] : 0;

                            if ($available_doses <= 0) {
                                $conn->rollback();
                                $error = 'Booking unavailable: The selected hospital currently has 0 available doses in stock for this vaccine. Please check Live Availability to select a center with available stock.';
                            } else {
                                $apt_code = generate_booking_code('VAX');
                                $ins_stmt = $conn->prepare("
                                    INSERT INTO appointments (appointment_code, child_id, hospital_id, vaccine_id, appointment_date, appointment_time, remarks, status)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                                ");
                                $ins_stmt->bind_param("siissss", $apt_code, $child_id, $hospital_id, $vaccine_id, $appointment_date, $appointment_time, $remarks);
                                
                                if ($ins_stmt->execute()) {
                                    $conn->commit();
                                    set_flash('success', "Appointment scheduled successfully! Reference Code: {$apt_code}");
                                    redirect('/parent/my_appointments.php');
                                } else {
                                    $conn->rollback();
                                    $error = 'Scheduling failed: ' . $conn->error;
                                }
                            }
                        } catch (Exception $e) {
                            $conn->rollback();
                            $error = 'A database error occurred while scheduling your appointment: ' . $e->getMessage();
                        }
                    }
                }
            }
        }
    }
}

$children_res = $conn->prepare("SELECT id, full_name, dob FROM children WHERE parent_id = ? ORDER BY full_name ASC");
$children_res->bind_param("i", $parent_id);
$children_res->execute();
$my_children = $children_res->get_result();

$hospitals_res = $conn->query("
    SELECT h.id, h.hospital_name, h.city, h.address, h.operating_hours
    FROM hospitals h
    JOIN users u ON h.user_id = u.id
    WHERE u.status = 'active'
    ORDER BY h.hospital_name ASC
");

$vaccines_res = $conn->query("SELECT id, vaccine_name, target_disease FROM vaccines ORDER BY recommended_age_days ASC");

$page_title = 'Book Appointment — VAXIN';
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="vx-card p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4 border-bottom pb-3">
                <div class="vx-ico">
                    <i class="bi bi-calendar2-plus"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-1">Book Vaccination Appointment</h3>
                    <p class="text-muted small mb-0">Select your child, target vaccine, accredited hospital facility, and preferred time slot.</p>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($my_children->num_rows === 0): ?>
                <div class="p-5 rounded-4 text-center bg-light border">
                    <i class="bi bi-people text-teal fs-1 d-block mb-3"></i>
                    <h5 class="fw-bold text-dark">No Child Profiles Registered</h5>
                    <p class="text-muted small mb-4">Please add a child profile before scheduling a vaccination appointment.</p>
                    <a href="<?= BASE_URL ?>/parent/children.php" class="btn btn-teal btn-sm">
                        <i class="bi bi-person-plus me-1"></i> Add Child Profile
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <?= csrf_field() ?>

                    <!-- Row 1: Child & Vaccine Selection -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="vx-label">Select Child <span class="text-danger">*</span></label>
                            <select name="child_id" class="vx-select" required>
                                <option value="">-- Choose Child Profile --</option>
                                <?php while ($c = $my_children->fetch_assoc()): ?>
                                    <option value="<?= $c['id'] ?>" <?= $preset_child_id === (int)$c['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['full_name']) ?> (DOB: <?= date('d M Y', strtotime($c['dob'])) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="vx-label">Target Vaccine Dose <span class="text-danger">*</span></label>
                            <select name="vaccine_id" class="vx-select" required>
                                <option value="">-- Choose Vaccine --</option>
                                <?php while ($v = $vaccines_res->fetch_assoc()): ?>
                                    <option value="<?= $v['id'] ?>" <?= $preset_vaccine_id === (int)$v['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($v['vaccine_name']) ?> — (<?= htmlspecialchars($v['target_disease']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Row 2: Hospital / Clinic Selection -->
                    <div class="mb-3">
                        <label class="vx-label">Accredited Healthcare Facility <span class="text-danger">*</span></label>
                        <select name="hospital_id" class="vx-select" required>
                            <option value="">-- Choose Clinic or Hospital Center --</option>
                            <?php while ($h = $hospitals_res->fetch_assoc()): ?>
                                <option value="<?= $h['id'] ?>" <?= $preset_hospital_id === (int)$h['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($h['hospital_name']) ?> &middot; <?= htmlspecialchars($h['city']) ?> (Hours: <?= htmlspecialchars($h['operating_hours']) ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Row 3: Date & Time Slot -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="vx-label">Appointment Date <span class="text-danger">*</span></label>
                            <input type="date" 
                                   name="appointment_date" 
                                   class="vx-input" 
                                   required 
                                   min="<?= date('Y-m-d') ?>" 
                                   value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="vx-label">Preferred Time Slot <span class="text-danger">*</span></label>
                            <select name="appointment_time" class="vx-select" required>
                                <option value="09:00:00">09:00 AM - 10:00 AM</option>
                                <option value="10:00:00">10:00 AM - 11:00 AM</option>
                                <option value="11:00:00">11:00 AM - 12:00 PM</option>
                                <option value="12:00:00">12:00 PM - 01:00 PM</option>
                                <option value="14:00:00">02:00 PM - 03:00 PM</option>
                                <option value="15:00:00">03:00 PM - 04:00 PM</option>
                                <option value="16:00:00">04:00 PM - 05:00 PM</option>
                            </select>
                        </div>
                    </div>

                    <!-- Clinical Remarks -->
                    <div class="mb-4">
                        <label class="vx-label">Clinical Remarks or Notes (Optional)</label>
                        <textarea name="remarks" 
                                  class="vx-input" 
                                  rows="2" 
                                  placeholder="e.g. Mild fever last week, preferred arm, or special instructions..."></textarea>
                        <small class="text-muted">Notes will be provided to the attending healthcare professional.</small>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="<?= BASE_URL ?>/parent/index.php" class="btn btn-outline-teal">
                            <i class="bi bi-arrow-left me-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-teal px-4 fw-bold">
                            <i class="bi bi-calendar-check me-1"></i> Confirm Appointment
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
