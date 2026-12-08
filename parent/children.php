<?php
/**
 * VAXIN — Parent Portal: My Children
 * Manage child profiles and individual vaccination schedules
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = clean_input($_POST['full_name'] ?? '');
        $dob = clean_input($_POST['dob'] ?? '');
        $gender = clean_input($_POST['gender'] ?? 'male');
        $blood = clean_input($_POST['blood_group'] ?? '');
        $allergies = clean_input($_POST['allergies'] ?? '');

        if (empty($name) || empty($dob) || empty($gender)) {
            $error = 'Child full name, date of birth and gender are required.';
        } elseif (strtotime($dob) > time()) {
            $error = 'Date of birth cannot be in the future.';
        } else {
            $stmt = $conn->prepare("INSERT INTO children (parent_id, full_name, dob, gender, blood_group, allergies) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $parent_id, $name, $dob, $gender, $blood, $allergies);
            $stmt->execute();
            set_flash('success', 'Child profile registered successfully.');
            redirect('/parent/children.php');
        }
    } elseif ($action === 'delete') {
        $child_id = (int)($_POST['child_id'] ?? 0);
        $d_stmt = $conn->prepare("DELETE FROM children WHERE id = ? AND parent_id = ?");
        $d_stmt->bind_param("ii", $child_id, $parent_id);
        $d_stmt->execute();
        set_flash('danger', 'Child profile removed from your account.');
        redirect('/parent/children.php');
    }
}

$c_stmt = $conn->prepare("SELECT * FROM children WHERE parent_id = ? ORDER BY created_at DESC");
$c_stmt->bind_param("i", $parent_id);
$c_stmt->execute();
$children = $c_stmt->get_result();

$page_title = 'My Children — VAXIN';
$user_id = $_SESSION['user_id'] ?? 0;
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">My Children</h3>
        <p class="text-muted small mb-0">Manage your family's health profiles and track individual vaccination timelines.</p>
    </div>
    <button class="btn btn-teal" data-bs-toggle="modal" data-bs-target="#addChildModal">
        <i class="bi bi-person-plus me-1"></i> Register New Child
    </button>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small mb-4">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php if ($children && $children->num_rows > 0): ?>
        <?php while ($ch = $children->fetch_assoc()): ?>
            <?php
            $dob_date = new DateTime($ch['dob']);
            $now = new DateTime();
            $age_diff = $now->diff($dob_date);
            $age_str = ($age_diff->y > 0) ? "{$age_diff->y} yrs, {$age_diff->m} mos" : "{$age_diff->m} mos, {$age_diff->d} days";
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($ch['full_name']) ?></h5>
                                <div class="d-flex gap-1">
                                    <span class="badge badge-dark-neutral"><?= ucfirst($ch['gender']) ?></span>
                                    <span class="badge badge-teal">Blood: <?= htmlspecialchars($ch['blood_group'] ?: 'N/A') ?></span>
                                </div>
                            </div>
                            <span class="badge badge-teal"><?= $age_str ?></span>
                        </div>

                        <div class="small text-muted mb-4 border-top pt-3">
                            <div class="mb-1">
                                <i class="bi bi-calendar-event me-2 text-teal"></i><strong>Date of Birth:</strong> <?= date('d M Y', strtotime($ch['dob'])) ?>
                            </div>
                            <div>
                                <i class="bi bi-shield-exclamation me-2 text-teal"></i><strong>Allergies:</strong> <?= !empty($ch['allergies']) ? htmlspecialchars($ch['allergies']) : 'None recorded' ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 border-top pt-3">
                        <div class="row g-2">
                            <div class="col-6">
                                <a href="<?= BASE_URL ?>/parent/schedule.php?child_id=<?= $ch['id'] ?>" class="btn btn-teal btn-sm w-100">
                                    <i class="bi bi-calendar3 me-1"></i> Timeline
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="<?= BASE_URL ?>/parent/milestones.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm w-100">
                                    <i class="bi bi-trophy me-1"></i> Milestones
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="<?= BASE_URL ?>/parent/qr_card.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm w-100">
                                    <i class="bi bi-qr-code me-1"></i> QR Pass
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="<?= BASE_URL ?>/parent/emergency_card.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm w-100">
                                    <i class="bi bi-heart-pulse me-1"></i> Emergency
                                </a>
                            </div>
                        </div>
                        <a href="<?= BASE_URL ?>/parent/book.php?child_id=<?= $ch['id'] ?>" class="btn btn-teal btn-sm">
                            <i class="bi bi-calendar2-plus me-1"></i> Book Appointment
                        </a>
                        <div class="d-flex gap-2">
                            <a href="<?= BASE_URL ?>/parent/certificate.php?child_id=<?= $ch['id'] ?>" class="btn btn-outline-teal btn-sm flex-grow-1" target="_blank">
                                <i class="bi bi-patch-check me-1"></i> Certificate
                            </a>
                            <form method="POST" onsubmit="return confirm('Are you sure you want to remove this child profile?');" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="child_id" value="<?= $ch['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove Profile">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="vx-card p-5 text-center text-muted">
                <i class="bi bi-people fs-1 text-teal d-block mb-3"></i>
                <h5 class="fw-bold text-dark">No Child Profiles Found</h5>
                <p class="small text-muted mb-4">Click below to register your child's profile and begin tracking their immunization.</p>
                <button class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#addChildModal">
                    <i class="bi bi-person-plus me-1"></i> Register New Child
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Add Child Profile -->
<div class="modal fade" id="addChildModal" tabindex="-1" aria-labelledby="addChildModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <div class="vx-ico" style="width:34px;height:34px;font-size:1.1rem;"><i class="bi bi-person-plus"></i></div>
                        <h5 class="modal-title" id="addChildModalLabel">Register Child Profile</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="vx-label">Child Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="vx-input" required placeholder="e.g. Liam Smith" autofocus>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="vx-label">Date of Birth <span class="text-danger">*</span></label>
                            <input type="date" name="dob" class="vx-input" required max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="vx-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="vx-select" required>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="vx-label">Blood Group</label>
                            <select name="blood_group" class="vx-select">
                                <option value="">Unknown</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="vx-label">Allergies (if any)</label>
                            <input type="text" name="allergies" class="vx-input" placeholder="e.g. Eggs, Penicillin">
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal btn-sm">
                        <i class="bi bi-check2 me-1"></i> Save Child Profile
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
