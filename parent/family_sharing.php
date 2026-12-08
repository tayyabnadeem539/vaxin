<?php
/**
 * VAXIN — Parent Portal: Family Sharing & Guardian Access
 * Authorized additional caregiver access with strict permission controls and ownership verification
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;
$error = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $guardian_name  = clean_input($_POST['guardian_name'] ?? '');
        $guardian_email = clean_input($_POST['guardian_email'] ?? '');
        $guardian_phone = clean_input($_POST['guardian_phone'] ?? '');
        $relationship   = clean_input($_POST['relationship'] ?? 'Co-Parent');
        $access_level   = clean_input($_POST['access_level'] ?? 'view_only');

        if (empty($guardian_name) || empty($guardian_email)) {
            $error = 'Guardian name and email address are required.';
        } elseif (!filter_var($guardian_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } else {
            // Check for duplicate active share
            $chk = $conn->prepare("SELECT id FROM family_shares WHERE parent_id = ? AND guardian_email = ?");
            $chk->bind_param("is", $parent_id, $guardian_email);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $error = 'An authorized access invitation already exists for this email address.';
            } else {
                $ins = $conn->prepare("
                    INSERT INTO family_shares (parent_id, guardian_name, guardian_email, guardian_phone, relationship, access_level, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'active')
                ");
                $ins->bind_param("isssss", $parent_id, $guardian_name, $guardian_email, $guardian_phone, $relationship, $access_level);
                if ($ins->execute()) {
                    set_flash('success', "Guardian access granted to {$guardian_name} successfully.");
                    redirect('/parent/family_sharing.php');
                } else {
                    $error = 'Failed to grant guardian access: ' . $conn->error;
                }
            }
        }
    } elseif ($action === 'toggle_status') {
        $share_id = (int)($_POST['share_id'] ?? 0);
        $new_status = clean_input($_POST['new_status'] ?? 'active');
        if (!in_array($new_status, ['active', 'paused'])) {
            $new_status = 'active';
        }

        $upd = $conn->prepare("UPDATE family_shares SET status = ? WHERE id = ? AND parent_id = ?");
        $upd->bind_param("sii", $new_status, $share_id, $parent_id);
        $upd->execute();
        set_flash('success', 'Guardian permission status updated.');
        redirect('/parent/family_sharing.php');
    } elseif ($action === 'revoke') {
        $share_id = (int)($_POST['share_id'] ?? 0);
        $del = $conn->prepare("DELETE FROM family_shares WHERE id = ? AND parent_id = ?");
        $del->bind_param("ii", $share_id, $parent_id);
        $del->execute();
        set_flash('danger', 'Guardian authorization revoked. Access has been immediately terminated.');
        redirect('/parent/family_sharing.php');
    }
}

// Fetch all authorized guardians
$stmt = $conn->prepare("SELECT * FROM family_shares WHERE parent_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $parent_id);
$stmt->execute();
$guardians = $stmt->get_result();

$page_title = 'Family Sharing & Guardians — VAXIN';
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge badge-teal px-2 py-1"><i class="bi bi-people me-1"></i> Multi-Caregiver Access</span>
            <span class="badge badge-outline-teal px-2 py-1"><i class="bi bi-shield-lock me-1"></i> Role-Based Permissions</span>
        </div>
        <h3 class="fw-bold mb-1 mt-2">Family Sharing &amp; Caregiver Access</h3>
        <p class="text-muted small mb-0">Authorize trusted spouses, grandparents, or legal guardians to view and track your children's vaccination status.</p>
    </div>
    <div>
        <button class="btn btn-teal" data-bs-toggle="modal" data-bs-target="#inviteGuardianModal">
            <i class="bi bi-person-plus me-1"></i> Add Authorized Guardian
        </button>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small mb-4">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Privacy & Security Assurance Box -->
<div class="vx-card p-3 p-md-4 mb-4" style="background: linear-gradient(135deg, #ffffff 0%, #f7f9fb 100%); border-left: 4px solid #147d8a !important;">
    <div class="d-flex gap-3 align-items-start">
        <div class="vx-ico" style="background:#eaf5f6; color:#147d8a; width:44px; height:44px; font-size:1.3rem;">
            <i class="bi bi-shield-check"></i>
        </div>
        <div>
            <h6 class="fw-bold text-dark mb-1">Strict Caregiver Access Controls</h6>
            <p class="text-muted small mb-0">
                You maintain absolute control over who has access to your family's health profile. 
                Guardians with <strong>View Only</strong> permission can review schedules, certificates, and emergency cards. 
                Guardians with <strong>Full Access</strong> can also schedule appointments. You may pause or revoke permissions at any moment with immediate effect.
            </p>
        </div>
    </div>
</div>

<!-- Guardians Roster List -->
<div class="row g-3">
    <?php if ($guardians && $guardians->num_rows > 0): ?>
        <?php while ($g = $guardians->fetch_assoc()): ?>
            <div class="col-md-6 col-xl-4">
                <div class="vx-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <!-- Header with Status Badge -->
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="vx-ico" style="width:40px;height:40px;font-size:1.1rem;background:#eaf5f6;color:#147d8a;">
                                    <i class="bi bi-person-check-fill"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-0 lh-sm"><?= htmlspecialchars($g['guardian_name']) ?></h6>
                                    <span class="badge badge-dark-neutral small"><?= htmlspecialchars($g['relationship']) ?></span>
                                </div>
                            </div>
                            <?php if ($g['status'] === 'active'): ?>
                                <span class="badge bg-success text-white">Active Access</span>
                            <?php else: ?>
                                <span class="badge bg-secondary text-white">Paused</span>
                            <?php endif; ?>
                        </div>

                        <!-- Guardian Contact Info -->
                        <div class="p-3 rounded-3 my-3 small text-muted" style="background:#f7f9fb; border:1px solid #e5eaf0;">
                            <div class="mb-1 text-truncate">
                                <i class="bi bi-envelope me-2 text-teal"></i><strong>Email:</strong> <?= htmlspecialchars($g['guardian_email']) ?>
                            </div>
                            <?php if (!empty($g['guardian_phone'])): ?>
                                <div class="mb-1">
                                    <i class="bi bi-telephone me-2 text-teal"></i><strong>Phone:</strong> <?= htmlspecialchars($g['guardian_phone']) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <i class="bi bi-shield-shaded me-2 text-teal"></i><strong>Permission:</strong> 
                                <?php if ($g['access_level'] === 'full_access'): ?>
                                    <span class="badge badge-teal ms-1">Full Management</span>
                                <?php else: ?>
                                    <span class="badge badge-outline-teal ms-1">Read &amp; View Only</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="small text-muted" style="font-size:0.78rem;">
                            <i class="bi bi-calendar-event me-1"></i> Authorized on <?= date('d M Y, h:i A', strtotime($g['created_at'])) ?>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="border-top pt-3 d-flex gap-2">
                        <!-- Pause / Unpause Form -->
                        <form method="POST" action="" class="flex-grow-1 m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="share_id" value="<?= $g['id'] ?>">
                            <input type="hidden" name="new_status" value="<?= $g['status'] === 'active' ? 'paused' : 'active' ?>">
                            <?php if ($g['status'] === 'active'): ?>
                                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                                    <i class="bi bi-pause-circle me-1"></i> Pause Access
                                </button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-outline-teal btn-sm w-100">
                                    <i class="bi bi-play-circle me-1"></i> Resume Access
                                </button>
                            <?php endif; ?>
                        </form>

                        <!-- Revoke Form -->
                        <form method="POST" action="" onsubmit="return confirm('Are you sure you want to permanently revoke access for this guardian?');" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="revoke">
                            <input type="hidden" name="share_id" value="<?= $g['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Revoke Permission">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="vx-card p-5 text-center text-muted">
                <i class="bi bi-people fs-1 text-teal d-block mb-3"></i>
                <h5 class="fw-bold text-dark">No Authorized Guardians Added Yet</h5>
                <p class="small text-muted mb-4">Invite your spouse, co-parent, or family caregivers to share childhood immunization visibility.</p>
                <button class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#inviteGuardianModal">
                    <i class="bi bi-person-plus me-1"></i> Add First Guardian
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Add / Invite Authorized Guardian -->
<div class="modal fade" id="inviteGuardianModal" tabindex="-1" aria-labelledby="inviteGuardianModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <div class="vx-ico" style="width:34px;height:34px;font-size:1.1rem;background:#eaf5f6;color:#147d8a;">
                            <i class="bi bi-person-plus"></i>
                        </div>
                        <h5 class="modal-title" id="inviteGuardianModalLabel">Add Authorized Guardian</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="vx-label">Guardian Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="guardian_name" class="vx-input" placeholder="e.g. Sarah Jenkins" required>
                    </div>

                    <div class="mb-3">
                        <label class="vx-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="guardian_email" class="vx-input" placeholder="e.g. sarah.jenkins@example.com" required>
                    </div>

                    <div class="mb-3">
                        <label class="vx-label">Contact Phone Number</label>
                        <input type="tel" name="guardian_phone" class="vx-input" placeholder="e.g. +1 555-019-2834">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="vx-label">Relationship <span class="text-danger">*</span></label>
                            <select name="relationship" class="vx-select" required>
                                <option value="Co-Parent">Co-Parent</option>
                                <option value="Father">Father</option>
                                <option value="Mother">Mother</option>
                                <option value="Grandparent">Grandparent</option>
                                <option value="Legal Guardian">Legal Guardian</option>
                                <option value="Aunt / Uncle">Aunt / Uncle</option>
                                <option value="Babysitter / Nanny">Babysitter / Nanny</option>
                                <option value="Pediatric Nurse">Pediatric Nurse</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="vx-label">Access Level <span class="text-danger">*</span></label>
                            <select name="access_level" class="vx-select" required>
                                <option value="view_only">View Only</option>
                                <option value="full_access">Full Access (Bookings)</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-2 rounded bg-light border small text-muted">
                        <i class="bi bi-info-circle me-1 text-teal"></i> Authorized members receive access to view immunization passports, vaccination history, and emergency cards.
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal">Grant Caregiver Access</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
