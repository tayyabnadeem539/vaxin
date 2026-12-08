<?php
/**
 * VAXIN Admin Panel — Hospital Management
 * Authorize, review and monitor registered vaccination centers
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

// Handle Hospital Actions (Strictly Preserved Backend Logic)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($user_id > 0) {
        if ($action === 'approve') {
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'hospital'");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            set_flash('success', 'Hospital account approved and activated on clinical network.');
        } elseif ($action === 'suspend') {
            $stmt = $conn->prepare("UPDATE users SET status = 'suspended' WHERE id = ? AND role = 'hospital'");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            set_flash('warning', 'Hospital facility authorization has been suspended.');
        } elseif ($action === 'activate') {
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'hospital'");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            set_flash('success', 'Hospital facility account reactivated successfully.');
        } elseif ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'hospital'");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            set_flash('danger', 'Hospital account and credentials deleted from system.');
        }
    }
    redirect('/admin/hospitals.php');
}

// Filters
$filter_status = clean_input($_GET['status'] ?? '');
$filter_search = clean_input($_GET['search'] ?? '');

$query = "
    SELECT h.*, u.email, u.status, u.created_at AS registered_on,
           (SELECT COUNT(*) FROM appointments a WHERE a.hospital_id = h.id) AS total_appointments,
           (SELECT COUNT(*) FROM hospital_vaccine_stock s WHERE s.hospital_id = h.id) AS stocked_vaccines
    FROM hospitals h
    JOIN users u ON h.user_id = u.id
    WHERE 1=1
";
$types = "";
$params = [];

if (!empty($filter_status)) {
    $query .= " AND u.status = ?";
    $types .= "s";
    $params[] = $filter_status;
}

if (!empty($filter_search)) {
    $query .= " AND (h.hospital_name LIKE ? OR h.city LIKE ? OR h.license_number LIKE ? OR u.email LIKE ?)";
    $types .= "ssss";
    $search_term = "%" . $filter_search . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY u.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$hospitals = $stmt->get_result();

// Summary Metrics for Facilities
$m_total = (int)($conn->query("SELECT COUNT(*) AS c FROM hospitals")->fetch_assoc()['c'] ?? 0);
$m_active = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'hospital' AND status = 'active'")->fetch_assoc()['c'] ?? 0);
$m_pending = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'hospital' AND status = 'pending_approval'")->fetch_assoc()['c'] ?? 0);
$m_suspended = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'hospital' AND status = 'suspended'")->fetch_assoc()['c'] ?? 0);

$page_title = 'Manage Hospitals — VAXIN Central Admin';
$page_heading = 'Hospital Management';
require_once __DIR__ . '/header.php';
?>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Facilities</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-hospital"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($m_total) ?></h3>
            <div class="admin-stat-subtext">Registered medical centers</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Active & Authorized</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-patch-check"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($m_active) ?></h3>
            <div class="admin-stat-subtext text-success">
                <i class="bi bi-check2-circle me-1"></i> Ready for appointment booking
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Pending Approval</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-clock-history"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($m_pending) ?></h3>
            <div class="admin-stat-subtext <?= $m_pending > 0 ? 'text-warning' : 'text-muted' ?>">
                <i class="bi bi-exclamation-triangle me-1"></i> Awaiting license verification
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Suspended</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-slash-circle"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($m_suspended) ?></h3>
            <div class="admin-stat-subtext text-muted">Revoked or halted centers</div>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="admin-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" name="search" class="form-control admin-input border-start-0" placeholder="Search facility name, city, license or email..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select admin-select">
                <option value="">All Statuses</option>
                <option value="active" <?= $filter_status === 'active' ? 'selected' : '' ?>>Active / Authorized</option>
                <option value="pending_approval" <?= $filter_status === 'pending_approval' ? 'selected' : '' ?>>Pending Approval</option>
                <option value="suspended" <?= $filter_status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-teal w-100">
                <i class="bi bi-funnel me-1"></i> Apply Filter
            </button>
        </div>
        <div class="col-md-2">
            <a href="<?= BASE_URL ?>/admin/hospitals.php" class="btn btn-outline-teal w-100">Reset</a>
        </div>
    </form>
</div>

<!-- Hospitals Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">Registered Healthcare Centers</h6>
            <small class="text-muted">Review credentials, monitor activity and authorize clinical operations.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $hospitals ? $hospitals->num_rows : 0 ?> Facilities Listed</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th>Hospital & License</th>
                    <th>Contact Person</th>
                    <th>Location & Address</th>
                    <th>Activity & Stock</th>
                    <th>Authorization</th>
                    <th class="text-end">Administrative Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($hospitals && $hospitals->num_rows > 0): ?>
                    <?php while ($h = $hospitals->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">
                                    <?= htmlspecialchars($h['hospital_name']) ?>
                                    <?php if (str_starts_with($h['hospital_name'], '[DEMO]')): ?>
                                        <span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">DEMO TEST</span>
                                    <?php endif; ?>
                                </div>
                                <span class="badge badge-dark-neutral font-monospace mt-1">
                                    <i class="bi bi-card-text me-1 text-muted"></i> Lic: <?= htmlspecialchars($h['license_number']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($h['contact_person'] ?? 'Primary Admin') ?></div>
                                <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($h['phone']) ?></div>
                                <div class="small text-muted"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($h['email']) ?></div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="badge badge-teal"><?= htmlspecialchars($h['city']) ?></span>
                                    <?php if (!empty($h['latitude']) && !empty($h['longitude'])): ?>
                                        <span class="badge bg-light text-teal border" title="Lat: <?= $h['latitude'] ?>, Lng: <?= $h['longitude'] ?>" style="font-size: 0.72rem;">
                                            <i class="bi bi-geo-alt-fill text-teal"></i> 3D Pinned
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border" style="font-size: 0.72rem;">
                                            <i class="bi bi-geo"></i> No GPS
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted d-block mt-1" style="max-width: 220px; line-height: 1.35;">
                                    <?= htmlspecialchars($h['address']) ?>
                                </small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= number_format($h['total_appointments']) ?> Bookings</div>
                                <div class="small text-muted"><?= number_format($h['stocked_vaccines']) ?> Antigens in Stock</div>
                            </td>
                            <td>
                                <?php if ($h['status'] === 'pending_approval'): ?>
                                    <span class="badge badge-warning-soft">
                                        <i class="bi bi-hourglass-split me-1"></i> Pending Approval
                                    </span>
                                <?php elseif ($h['status'] === 'active'): ?>
                                    <span class="badge badge-success-soft">
                                        <i class="bi bi-check-circle-fill me-1"></i> Authorized Active
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-danger-soft">
                                        <i class="bi bi-slash-circle me-1"></i> Suspended
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form method="POST" class="d-inline-flex gap-1 align-items-center" onsubmit="return confirm('Confirm administrative action for this healthcare facility?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= $h['user_id'] ?>">
                                    <?php if ($h['status'] === 'pending_approval'): ?>
                                        <button type="submit" name="action" value="approve" class="btn btn-teal btn-sm" title="Approve Facility">
                                            <i class="bi bi-check-lg me-1"></i> Approve
                                        </button>
                                    <?php elseif ($h['status'] === 'active'): ?>
                                        <button type="submit" name="action" value="suspend" class="btn btn-outline-teal btn-sm" title="Suspend Facility">
                                            <i class="bi bi-pause-circle me-1"></i> Suspend
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="activate" class="btn btn-teal btn-sm" title="Reactivate Facility">
                                            <i class="bi bi-play-circle me-1"></i> Activate
                                        </button>
                                    <?php endif; ?>
                                    <button type="submit" name="action" value="delete" class="btn btn-outline-danger btn-sm" title="Delete Facility Account">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-hospital fs-1 d-block mb-2 text-muted"></i>
                            No healthcare facilities found matching your criteria.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
