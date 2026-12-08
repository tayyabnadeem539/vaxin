<?php
/**
 * VAXIN Admin Panel — Manage Parents & Guardians
 * View and monitor registered parent accounts and family profiles
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

$filter_search = clean_input($_GET['search'] ?? '');

$query = "
    SELECT p.*, u.email, u.status, u.created_at AS registered_at,
           (SELECT COUNT(*) FROM children c WHERE c.parent_id = p.id) AS total_children,
           (SELECT COUNT(*) FROM appointments a JOIN children c ON a.child_id = c.id WHERE c.parent_id = p.id) AS total_appointments
    FROM parents p
    JOIN users u ON p.user_id = u.id
    WHERE 1=1
";
$types = "";
$params = [];

if (!empty($filter_search)) {
    $query .= " AND (p.full_name LIKE ? OR p.phone LIKE ? OR p.city LIKE ? OR u.email LIKE ?)";
    $types .= "ssss";
    $st = "%" . $filter_search . "%";
    $params[] = $st;
    $params[] = $st;
    $params[] = $st;
    $params[] = $st;
}

$query .= " ORDER BY u.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$parents = $stmt->get_result();

// Summary Metrics
$total_parents_count = (int)($conn->query("SELECT COUNT(*) AS c FROM parents")->fetch_assoc()['c'] ?? 0);
$total_children_count = (int)($conn->query("SELECT COUNT(*) AS c FROM children")->fetch_assoc()['c'] ?? 0);
$active_users_count = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'parent' AND status = 'active'")->fetch_assoc()['c'] ?? 0);

$page_title = 'Manage Parents & Users — VAXIN Central Admin';
$page_heading = 'Manage Parents & Users';
require_once __DIR__ . '/header.php';
?>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Registered Parents</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_parents_count) ?></h3>
            <div class="admin-stat-subtext">Verified guardian user profiles</div>
        </div>
    </div>

    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Enrolled Children</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-person-heart"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_children_count) ?></h3>
            <div class="admin-stat-subtext teal">Pediatric profiles linked to parents</div>
        </div>
    </div>

    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Active Portals</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-shield-check"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($active_users_count) ?></h3>
            <div class="admin-stat-subtext text-success">Good standing authentication</div>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="admin-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" name="search" class="form-control admin-input border-start-0" placeholder="Search by parent name, phone, city or email..." value="<?= htmlspecialchars($filter_search) ?>">
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-teal w-100">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
        <div class="col-md-1">
            <a href="<?= BASE_URL ?>/admin/parents.php" class="btn btn-outline-teal w-100" title="Reset Search">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Parents Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h6 class="admin-card-title">Parent Account Directory</h6>
            <small class="text-muted">Guardian records, registered children and contact info.</small>
        </div>
        <span class="badge badge-dark-neutral"><?= $parents ? $parents->num_rows : 0 ?> Accounts</span>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th>Parent / Guardian</th>
                    <th>Contact Information</th>
                    <th>City & Address</th>
                    <th>Children</th>
                    <th>Bookings</th>
                    <th>Status</th>
                    <th>Registered On</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($parents && $parents->num_rows > 0): ?>
                    <?php while ($p = $parents->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($p['full_name']) ?></div>
                                <small class="text-muted font-monospace">UID: #<?= $p['user_id'] ?></small>
                            </td>
                            <td>
                                <div><i class="bi bi-telephone me-1 text-muted"></i><?= htmlspecialchars($p['phone']) ?></div>
                                <small class="text-muted"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($p['email']) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-teal"><?= htmlspecialchars($p['city'] ?? 'Unspecified') ?></span>
                                <small class="text-muted d-block mt-1" style="max-width: 200px;"><?= htmlspecialchars($p['address'] ?? 'No address logged') ?></small>
                            </td>
                            <td>
                                <span class="badge badge-dark-neutral fs-6">
                                    <i class="bi bi-person-heart me-1 text-teal"></i> <?= $p['total_children'] ?>
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark"><?= $p['total_appointments'] ?></span>
                            </td>
                            <td>
                                <?php if ($p['status'] === 'active'): ?>
                                    <span class="badge badge-success-soft">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger-soft">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= date('d M Y', strtotime($p['registered_at'])) ?></div>
                                <small class="text-muted"><?= date('h:i A', strtotime($p['registered_at'])) ?></small>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-1 d-block mb-2 text-muted"></i>
                            No parent accounts found matching your query.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
