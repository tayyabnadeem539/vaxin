<?php
/**
 * VAXIN — Parent Portal: Feedback & Reviews
 * Submit clinical experience reviews with administrative moderation workflow
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;
$error = '';

$preset_apt_id = (int)($_GET['appointment_id'] ?? 0);
$preset_hosp_id = (int)($_GET['hospital_id'] ?? 0);

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $rating = (int)($_POST['rating'] ?? 5);
    $hospital_id = (int)($_POST['hospital_id'] ?? 0);
    $appointment_id = (int)($_POST['appointment_id'] ?? 0);
    $feedback = clean_input($_POST['feedback'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a valid rating between 1 and 5 stars.';
    } elseif (empty($feedback)) {
        $error = 'Please provide written feedback describing your experience.';
    } else {
        // Validate appointment if provided
        if ($appointment_id > 0) {
            $chk_apt = $conn->prepare("
                SELECT a.id, a.hospital_id 
                FROM appointments a 
                JOIN children c ON a.child_id = c.id 
                WHERE a.id = ? AND c.parent_id = ?
            ");
            $chk_apt->bind_param("ii", $appointment_id, $parent_id);
            $chk_apt->execute();
            $apt_row = $chk_apt->get_result()->fetch_assoc();
            $chk_apt->close();

            if ($apt_row) {
                if ($hospital_id <= 0) {
                    $hospital_id = (int)$apt_row['hospital_id'];
                }
            } else {
                $appointment_id = null;
            }
        } else {
            $appointment_id = null;
        }

        if ($hospital_id <= 0) {
            $hospital_id = null;
        }

        // Insert review with PENDING status
        $ins = $conn->prepare("
            INSERT INTO reviews (parent_id, hospital_id, appointment_id, rating, feedback, status, created_at)
            VALUES (?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $ins->bind_param("iiiis", $parent_id, $hospital_id, $appointment_id, $rating, $feedback);

        if ($ins->execute()) {
            set_flash('success', 'Thank you! Your feedback has been submitted for administrative verification and will appear on the public website once approved.');
            redirect('/parent/reviews.php');
        } else {
            $error = 'Failed to submit feedback: ' . $conn->error;
        }
        $ins->close();
    }
}

// Fetch Completed Appointments for Dropdown
$apts_stmt = $conn->prepare("
    SELECT a.id, a.appointment_code, a.appointment_date, v.vaccine_name, h.hospital_name, h.id AS hospital_id
    FROM appointments a
    JOIN children c ON a.child_id = c.id
    JOIN vaccines v ON a.vaccine_id = v.id
    JOIN hospitals h ON a.hospital_id = h.id
    WHERE c.parent_id = ?
    ORDER BY a.appointment_date DESC
");
$apts_stmt->bind_param("i", $parent_id);
$apts_stmt->execute();
$my_appointments = $apts_stmt->get_result();

// Fetch Hospitals for Dropdown
$hosp_res = $conn->query("
    SELECT h.id, h.hospital_name, h.city 
    FROM hospitals h 
    JOIN users u ON h.user_id = u.id 
    WHERE u.status = 'active' 
    ORDER BY h.hospital_name ASC
");

// Fetch Previous Reviews Submitted by this Parent
$rev_stmt = $conn->prepare("
    SELECT r.*, h.hospital_name, h.city AS hospital_city, a.appointment_code, v.vaccine_name
    FROM reviews r
    LEFT JOIN hospitals h ON r.hospital_id = h.id
    LEFT JOIN appointments a ON r.appointment_id = a.id
    LEFT JOIN vaccines v ON a.vaccine_id = v.id
    WHERE r.parent_id = ?
    ORDER BY r.created_at DESC
");
$rev_stmt->bind_param("i", $parent_id);
$rev_stmt->execute();
$my_reviews = $rev_stmt->get_result();

$page_title = 'Feedback & Reviews — VAXIN';
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge badge-teal px-2 py-1"><i class="bi bi-star-half me-1"></i> Public Voices</span>
            <span class="badge badge-outline-teal px-2 py-1"><i class="bi bi-shield-check me-1"></i> Admin Moderated</span>
        </div>
        <h3 class="fw-bold mb-1 mt-2">Healthcare Feedback &amp; Reviews</h3>
        <p class="text-muted small mb-0">Share your clinical experience to help other families. All feedback is verified by administration before appearing publicly.</p>
    </div>
</div>

<?php display_flash(); ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small mb-4">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Workflow Explainer Banner -->
<div class="vx-card p-3 p-md-4 mb-4" style="background: linear-gradient(135deg, #ffffff 0%, #eaf5f6 100%); border-left: 4px solid #147d8a !important;">
    <div class="d-flex gap-3 align-items-start">
        <div class="vx-ico" style="background:#eaf5f6; color:#147d8a; width:44px; height:44px; font-size:1.3rem;">
            <i class="bi bi-shield-check"></i>
        </div>
        <div>
            <h6 class="fw-bold text-dark mb-1">Administrative Moderation &amp; Authenticity Protocol</h6>
            <p class="text-muted small mb-0">
                To guarantee genuine clinical integrity and prevent misinformation, all submitted feedback is saved with <strong>Pending</strong> status. 
                Our central healthcare administrators verify the review details before it is published on the public VAXIN homepage.
            </p>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Submit Review Form Card -->
    <div class="col-lg-5">
        <div class="vx-card p-4">
            <h5 class="fw-bold text-dark mb-1"><i class="bi bi-pencil-square me-2 text-teal"></i>Submit Your Experience</h5>
            <p class="text-muted small mb-3">Rate your facility, vaccination visit, or overall service quality.</p>

            <form method="POST" action="">
                <?= csrf_field() ?>

                <!-- Rating Stars Input -->
                <div class="mb-3">
                    <label class="vx-label">Overall Rating <span class="text-danger">*</span></label>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <select name="rating" id="ratingSelect" class="vx-select fw-bold text-teal" style="font-size: 1rem;" required>
                            <option value="5" selected>&#9733;&#9733;&#9733;&#9733;&#9733; (5 Stars — Excellent Experience)</option>
                            <option value="4">&#9733;&#9733;&#9733;&#9733;&#9734; (4 Stars — Very Good Service)</option>
                            <option value="3">&#9733;&#9733;&#9733;&#9734;&#9734; (3 Stars — Average / Satisfactory)</option>
                            <option value="2">&#9733;&#9733;&#9734;&#9734;&#9734; (2 Stars — Needs Improvement)</option>
                            <option value="1">&#9733;&#9734;&#9734;&#9734;&#9734; (1 Star — Poor Experience)</option>
                        </select>
                    </div>
                </div>

                <!-- Hospital Facility Selection -->
                <div class="mb-3">
                    <label class="vx-label">Healthcare Facility (Optional)</label>
                    <select name="hospital_id" class="vx-select">
                        <option value="">-- General Platform Feedback / Any Facility --</option>
                        <?php if ($hosp_res): ?>
                            <?php while ($h = $hosp_res->fetch_assoc()): ?>
                                <option value="<?= $h['id'] ?>" <?= $preset_hosp_id === (int)$h['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($h['hospital_name']) ?> (<?= htmlspecialchars($h['city']) ?>)
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Associated Appointment Selection -->
                <div class="mb-3">
                    <label class="vx-label">Link to Appointment (Optional)</label>
                    <select name="appointment_id" class="vx-select">
                        <option value="">-- None (General Experience) --</option>
                        <?php if ($my_appointments): ?>
                            <?php while ($a = $my_appointments->fetch_assoc()): ?>
                                <option value="<?= $a['id'] ?>" <?= $preset_apt_id === (int)$a['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($a['appointment_code']) ?> &middot; <?= htmlspecialchars($a['vaccine_name']) ?> (<?= date('d M Y', strtotime($a['appointment_date'])) ?>)
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                    <small class="text-muted" style="font-size:0.75rem;">Linking your verified visit adds a verified patient trust mark.</small>
                </div>

                <!-- Written Feedback -->
                <div class="mb-3">
                    <label class="vx-label">Written Feedback &amp; Comments <span class="text-danger">*</span></label>
                    <textarea name="feedback" 
                              class="form-control vx-input" 
                              rows="4" 
                              placeholder="Describe your vaccination experience, staff professionalism, clinic cleanliness, or platform convenience..." 
                              required></textarea>
                </div>

                <button type="submit" class="btn btn-teal w-100 py-2">
                    <i class="bi bi-send-fill me-1"></i> Submit for Verification
                </button>
            </form>
        </div>
    </div>

    <!-- My Submitted Reviews List -->
    <div class="col-lg-7">
        <div class="vx-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history me-2 text-teal"></i>My Submissions &amp; Status</h5>
                <span class="badge badge-teal"><?= $my_reviews ? $my_reviews->num_rows : 0 ?> Total</span>
            </div>

            <?php if ($my_reviews && $my_reviews->num_rows > 0): ?>
                <div class="d-flex flex-column gap-3">
                    <?php while ($rev = $my_reviews->fetch_assoc()): ?>
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="text-warning mb-1">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi <?= $i <= (int)$rev['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                        <?php endfor; ?>
                                        <span class="fw-bold text-dark small ms-1">(<?= (int)$rev['rating'] ?>/5)</span>
                                    </div>
                                    <strong class="text-dark d-block">
                                        <i class="bi bi-hospital me-1 text-teal"></i><?= htmlspecialchars($rev['hospital_name'] ?: 'VAXIN Platform Service') ?>
                                    </strong>
                                </div>

                                <!-- Status Badge -->
                                <div>
                                    <?php if ($rev['status'] === 'pending'): ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-clock-history me-1"></i> Pending Moderation
                                        </span>
                                    <?php elseif ($rev['status'] === 'approved'): ?>
                                        <span class="badge bg-success text-white">
                                            <i class="bi bi-check-circle-fill me-1"></i> Approved &amp; Live
                                        </span>
                                    <?php elseif ($rev['status'] === 'rejected'): ?>
                                        <span class="badge bg-danger text-white">
                                            <i class="bi bi-x-circle-fill me-1"></i> Not Approved
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <p class="small text-muted mb-2 fst-italic" style="line-height: 1.6;">
                                &ldquo;<?= htmlspecialchars($rev['feedback']) ?>&rdquo;
                            </p>

                            <?php if ($rev['status'] === 'rejected' && !empty($rev['rejection_reason'])): ?>
                                <div class="p-2 mb-2 rounded bg-white border border-danger small text-danger" style="font-size:0.78rem;">
                                    <strong>Admin moderation notice:</strong> <?= htmlspecialchars($rev['rejection_reason']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center small text-muted border-top pt-2" style="font-size:0.78rem;">
                                <span>
                                    <?php if (!empty($rev['appointment_code'])): ?>
                                        <i class="bi bi-shield-check text-teal me-1"></i> Verified Visit: <code><?= htmlspecialchars($rev['appointment_code']) ?></code>
                                    <?php else: ?>
                                        <i class="bi bi-chat-left-heart me-1 text-teal"></i> General Review
                                    <?php endif; ?>
                                </span>
                                <span>Submitted on <?= date('d M Y', strtotime($rev['created_at'])) ?></span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="p-5 text-center text-muted">
                    <i class="bi bi-chat-square-heart fs-1 text-teal d-block mb-2"></i>
                    <h6 class="fw-bold text-dark">No Feedback Submitted Yet</h6>
                    <p class="small text-muted mb-0">Use the form on the left to share your review after any clinic visit.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
