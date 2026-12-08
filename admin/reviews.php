<?php
/**
 * VAXIN Admin Panel — Review & Feedback Moderation
 * Review, moderate, approve and reject parent-submitted clinical feedback
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

$admin_user_id = $_SESSION['user_id'] ?? 0;
$error = '';

// Handle Moderation Actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $review_id = (int)($_POST['review_id'] ?? 0);

    if ($review_id > 0) {
        if ($action === 'approve') {
            $stmt = $conn->prepare("
                UPDATE reviews 
                SET status = 'approved', moderated_by = ?, moderated_at = NOW(), rejection_reason = NULL 
                WHERE id = ?
            ");
            $stmt->bind_param("ii", $admin_user_id, $review_id);
            if ($stmt->execute()) {
                set_flash('success', "Review #{$review_id} has been APPROVED and is now live on the public website.");
            } else {
                set_flash('danger', 'Failed to approve review: ' . $conn->error);
            }
            $stmt->close();
            redirect('/admin/reviews.php');
        } elseif ($action === 'reject') {
            $reason = clean_input($_POST['rejection_reason'] ?? '');
            $stmt = $conn->prepare("
                UPDATE reviews 
                SET status = 'rejected', moderated_by = ?, moderated_at = NOW(), rejection_reason = ? 
                WHERE id = ?
            ");
            $stmt->bind_param("isi", $admin_user_id, $reason, $review_id);
            if ($stmt->execute()) {
                set_flash('warning', "Review #{$review_id} has been REJECTED. It remains hidden from public view.");
            } else {
                set_flash('danger', 'Failed to reject review: ' . $conn->error);
            }
            $stmt->close();
            redirect('/admin/reviews.php');
        }
    }
}

// Filters
$filter_status   = clean_input($_GET['status'] ?? 'all');
$filter_hospital = (int)($_GET['hospital_id'] ?? 0);
$filter_rating   = (int)($_GET['rating'] ?? 0);
$filter_search   = clean_input($_GET['q'] ?? '');

// Metrics Counters
$count_all_res = $conn->query("SELECT COUNT(*) AS c FROM reviews");
$count_all = (int)($count_all_res ? $count_all_res->fetch_assoc()['c'] : 0);

$count_pending_res = $conn->query("SELECT COUNT(*) AS c FROM reviews WHERE status = 'pending'");
$count_pending = (int)($count_pending_res ? $count_pending_res->fetch_assoc()['c'] : 0);

$count_approved_res = $conn->query("SELECT COUNT(*) AS c FROM reviews WHERE status = 'approved'");
$count_approved = (int)($count_approved_res ? $count_approved_res->fetch_assoc()['c'] : 0);

$count_rejected_res = $conn->query("SELECT COUNT(*) AS c FROM reviews WHERE status = 'rejected'");
$count_rejected = (int)($count_rejected_res ? $count_rejected_res->fetch_assoc()['c'] : 0);

// Hospitals for Filter Dropdown
$hospitals_list = $conn->query("SELECT id, hospital_name, city FROM hospitals ORDER BY hospital_name ASC");

// Build Query
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (in_array($filter_status, ['pending', 'approved', 'rejected'], true)) {
    $where_clauses[] = "r.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if ($filter_hospital > 0) {
    $where_clauses[] = "r.hospital_id = ?";
    $params[] = $filter_hospital;
    $types .= "i";
}

if ($filter_rating >= 1 && $filter_rating <= 5) {
    $where_clauses[] = "r.rating = ?";
    $params[] = $filter_rating;
    $types .= "i";
}

if (!empty($filter_search)) {
    $where_clauses[] = "(p.full_name LIKE ? OR u.email LIKE ? OR h.hospital_name LIKE ? OR r.feedback LIKE ?)";
    $sp = "%" . $filter_search . "%";
    $params[] = $sp;
    $params[] = $sp;
    $params[] = $sp;
    $params[] = $sp;
    $types .= "ssss";
}

$where_sql = implode(" AND ", $where_clauses);

$query_sql = "
    SELECT 
        r.*,
        p.full_name AS parent_name,
        p.phone AS parent_phone,
        p.city AS parent_city,
        u.email AS parent_email,
        h.hospital_name,
        h.city AS hospital_city,
        a.appointment_code,
        v.vaccine_name,
        m.email AS moderator_email
    FROM reviews r
    JOIN parents p ON r.parent_id = p.id
    JOIN users u ON p.user_id = u.id
    LEFT JOIN hospitals h ON r.hospital_id = h.id
    LEFT JOIN appointments a ON r.appointment_id = a.id
    LEFT JOIN vaccines v ON a.vaccine_id = v.id
    LEFT JOIN users m ON r.moderated_by = m.id
    WHERE {$where_sql}
    ORDER BY 
        CASE WHEN r.status = 'pending' THEN 1 ELSE 2 END,
        r.created_at DESC
";

$stmt = $conn->prepare($query_sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reviews_res = $stmt->get_result();

$page_title = 'Review Moderation — VAXIN Central Admin';
$page_heading = 'Review Moderation';
require_once __DIR__ . '/header.php';
?>

<!-- Header Action Bar -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-muted small mb-0">Inspect parent-submitted feedback, verify clinical authenticity, and approve reviews for public publication.</p>
    </div>
</div>

<?php display_flash(); ?>

<!-- Summary Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <a href="reviews.php" class="text-decoration-none">
            <div class="admin-stat-card <?= $filter_status === 'all' ? 'border-teal' : '' ?>">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Total Submissions</span>
                    <div class="admin-stat-icon-box">
                        <i class="bi bi-chat-square-text"></i>
                    </div>
                </div>
                <h3 class="admin-stat-value"><?= number_format($count_all) ?></h3>
                <div class="admin-stat-subtext">All submitted reviews</div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="reviews.php?status=pending" class="text-decoration-none">
            <div class="admin-stat-card <?= $filter_status === 'pending' ? 'border-warning' : '' ?>">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Pending Moderation</span>
                    <div class="admin-stat-icon-box" style="background: #fff8e6; color: #f59e0b;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
                <h3 class="admin-stat-value text-warning"><?= number_format($count_pending) ?></h3>
                <div class="admin-stat-subtext text-warning">Awaiting admin review</div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="reviews.php?status=approved" class="text-decoration-none">
            <div class="admin-stat-card <?= $filter_status === 'approved' ? 'border-teal' : '' ?>">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Approved &amp; Live</span>
                    <div class="admin-stat-icon-box" style="background: #eaf5f6; color: #147d8a;">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>
                </div>
                <h3 class="admin-stat-value text-teal"><?= number_format($count_approved) ?></h3>
                <div class="admin-stat-subtext text-teal">Published on public site</div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="reviews.php?status=rejected" class="text-decoration-none">
            <div class="admin-stat-card <?= $filter_status === 'rejected' ? 'border-danger' : '' ?>">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Rejected Reviews</span>
                    <div class="admin-stat-icon-box" style="background: #fee2e2; color: #dc2626;">
                        <i class="bi bi-x-circle-fill"></i>
                    </div>
                </div>
                <h3 class="admin-stat-value text-danger"><?= number_format($count_rejected) ?></h3>
                <div class="admin-stat-subtext text-muted">Excluded from public site</div>
            </div>
        </a>
    </div>
</div>

<!-- Filter Bar Card -->
<div class="admin-card mb-4">
    <div class="p-3">
        <form method="GET" action="" class="row g-2 align-items-end">
            <div class="col-md-3 col-lg-2">
                <label class="admin-form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending (<?= $count_pending ?>)</option>
                    <option value="approved" <?= $filter_status === 'approved' ? 'selected' : '' ?>>Approved (<?= $count_approved ?>)</option>
                    <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>Rejected (<?= $count_rejected ?>)</option>
                </select>
            </div>

            <div class="col-md-3 col-lg-3">
                <label class="admin-form-label small text-muted mb-1">Hospital Facility</label>
                <select name="hospital_id" class="form-select form-select-sm">
                    <option value="0">All Healthcare Facilities</option>
                    <?php if ($hospitals_list): ?>
                        <?php while ($h = $hospitals_list->fetch_assoc()): ?>
                            <option value="<?= $h['id'] ?>" <?= $filter_hospital === (int)$h['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($h['hospital_name']) ?> (<?= htmlspecialchars($h['city']) ?>)
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="col-md-2 col-lg-2">
                <label class="admin-form-label small text-muted mb-1">Rating</label>
                <select name="rating" class="form-select form-select-sm">
                    <option value="0">All Ratings</option>
                    <option value="5" <?= $filter_rating === 5 ? 'selected' : '' ?>>5 Stars (&#9733;&#9733;&#9733;&#9733;&#9733;)</option>
                    <option value="4" <?= $filter_rating === 4 ? 'selected' : '' ?>>4 Stars (&#9733;&#9733;&#9733;&#9733;)</option>
                    <option value="3" <?= $filter_rating === 3 ? 'selected' : '' ?>>3 Stars (&#9733;&#9733;&#9733;)</option>
                    <option value="2" <?= $filter_rating === 2 ? 'selected' : '' ?>>2 Stars (&#9733;&#9733;)</option>
                    <option value="1" <?= $filter_rating === 1 ? 'selected' : '' ?>>1 Star (&#9733;)</option>
                </select>
            </div>

            <div class="col-md-4 col-lg-3">
                <label class="admin-form-label small text-muted mb-1">Search Keywords</label>
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Parent name, email, feedback..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>

            <div class="col-md-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-teal btn-sm w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <?php if ($filter_status !== 'all' || $filter_hospital > 0 || $filter_rating > 0 || !empty($filter_search)): ?>
                    <a href="reviews.php" class="btn btn-outline-secondary btn-sm" title="Clear Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Reviews Table Card -->
<div class="admin-card">
    <div class="admin-card-header d-flex justify-content-between align-items-center">
        <div>
            <h6 class="admin-card-title mb-0">Parent Feedback Registry</h6>
            <small class="text-muted">Showing <?= $reviews_res->num_rows ?> moderated and pending review submissions.</small>
        </div>
        <div class="small text-muted">
            <span class="badge bg-warning text-dark me-1"><?= $count_pending ?> Pending</span>
            <span class="badge bg-success text-white me-1"><?= $count_approved ?> Live</span>
            <span class="badge bg-danger text-white"><?= $count_rejected ?> Rejected</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Parent / User</th>
                    <th>Facility &amp; Appointment</th>
                    <th>Rating</th>
                    <th>Written Feedback</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th class="text-end" style="min-width: 150px;">Moderation</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($reviews_res && $reviews_res->num_rows > 0): ?>
                    <?php while ($r = $reviews_res->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="badge badge-dark-neutral font-monospace"><?= $r['id'] ?></span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($r['parent_name']) ?></div>
                                <div class="small text-muted text-truncate" style="max-width: 170px;">
                                    <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($r['parent_email']) ?>
                                </div>
                                <?php if (!empty($r['parent_city'])): ?>
                                    <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($r['parent_city']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">
                                    <i class="bi bi-hospital me-1 text-teal"></i><?= htmlspecialchars($r['hospital_name'] ?: 'General Service') ?>
                                </div>
                                <?php if (!empty($r['appointment_code'])): ?>
                                    <div class="small font-monospace text-teal">
                                        <i class="bi bi-calendar2-check me-1"></i><?= htmlspecialchars($r['appointment_code']) ?>
                                        <?php if (!empty($r['vaccine_name'])): ?>
                                            (<?= htmlspecialchars($r['vaccine_name']) ?>)
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="small text-muted">General Platform Review</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="text-warning d-flex align-items-center">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi <?= $i <= (int)$r['rating'] ? 'bi-star-fill' : 'bi-star' ?> me-0.5"></i>
                                    <?php endfor; ?>
                                    <span class="ms-1 fw-bold text-dark small">(<?= (int)$r['rating'] ?>)</span>
                                </div>
                            </td>
                            <td style="max-width: 320px;">
                                <div class="text-dark small lh-sm mb-1" style="word-break: break-word;">
                                    &ldquo;<?= htmlspecialchars($r['feedback']) ?>&rdquo;
                                </div>
                                <?php if ($r['status'] === 'rejected' && !empty($r['rejection_reason'])): ?>
                                    <div class="p-1 px-2 rounded bg-light border border-danger small text-danger" style="font-size: 0.78rem;">
                                        <strong>Rejection note:</strong> <?= htmlspecialchars($r['rejection_reason']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['status'] === 'pending'): ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-clock-history me-1"></i> Pending
                                    </span>
                                <?php elseif ($r['status'] === 'approved'): ?>
                                    <span class="badge bg-success text-white">
                                        <i class="bi bi-check-circle-fill me-1"></i> Approved (Live)
                                    </span>
                                <?php elseif ($r['status'] === 'rejected'): ?>
                                    <span class="badge bg-danger text-white">
                                        <i class="bi bi-x-circle-fill me-1"></i> Rejected
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="small text-dark fw-semibold"><?= date('d M Y', strtotime($r['created_at'])) ?></div>
                                <div class="small text-muted" style="font-size: 0.75rem;"><?= date('h:i A', strtotime($r['created_at'])) ?></div>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <?php if ($r['status'] !== 'approved'): ?>
                                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Approve this review for live publication on the public website?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-teal py-1 px-2" title="Approve Review">
                                                <i class="bi bi-check-lg me-1"></i> Approve
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($r['status'] !== 'rejected'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $r['id'] ?>" title="Reject Review">
                                            <i class="bi bi-x-lg me-1"></i> Reject
                                        </button>

                                        <!-- Reject Review Modal -->
                                        <div class="modal fade admin-modal text-start" id="rejectModal<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <form method="POST" action="">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="reject">
                                                        <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                                                        <div class="modal-header">
                                                            <h6 class="modal-title fw-bold text-danger">
                                                                <i class="bi bi-shield-x me-1"></i> Reject Feedback #<?= $r['id'] ?>
                                                            </h6>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p class="small text-muted mb-3">
                                                                Rejecting this feedback will immediately prevent it from appearing on the public website. The record is preserved for moderation history.
                                                            </p>
                                                            <div class="p-2 mb-3 bg-light rounded border small">
                                                                <strong>Review from:</strong> <?= htmlspecialchars($r['parent_name']) ?><br>
                                                                <strong>Comment:</strong> &ldquo;<?= htmlspecialchars($r['feedback']) ?>&rdquo;
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="admin-form-label">Internal Reason for Rejection (Optional)</label>
                                                                <textarea name="rejection_reason" class="form-control" rows="3" placeholder="e.g. Non-medical advertising, abusive language, spam..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger btn-sm">Confirm Rejection</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-chat-square-dots fs-1 text-teal d-block mb-2"></i>
                            <h6 class="fw-bold text-dark">No Review Submissions Found</h6>
                            <p class="small text-muted mb-0">No parent reviews match the selected filter criteria.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
