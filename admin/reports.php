<?php
/**
 * VAXIN Admin Panel — Reports & Analytics
 * Vaccine uptake rates, antigen coverage, and healthcare facility performance
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

// Antigen Uptake Coverage Query
$vaccine_coverage = $conn->query("
    SELECT v.vaccine_name, v.target_disease, COUNT(r.id) AS total_administered
    FROM vaccines v
    LEFT JOIN vaccination_records r ON v.id = r.vaccine_id
    GROUP BY v.id, v.vaccine_name, v.target_disease
    ORDER BY total_administered DESC, v.vaccine_name ASC
");

// Hospital Facility Performance Query
$hospital_performance = $conn->query("
    SELECT h.hospital_name, h.city, h.license_number,
           COUNT(DISTINCT a.id) AS total_bookings,
           COUNT(DISTINCT r.id) AS completed_doses
    FROM hospitals h
    LEFT JOIN appointments a ON h.id = a.hospital_id
    LEFT JOIN vaccination_records r ON h.id = r.hospital_id
    GROUP BY h.id, h.hospital_name, h.city, h.license_number
    ORDER BY completed_doses DESC, total_bookings DESC
");

// Aggregated Summary Data
$total_records = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);
$total_centers = (int)($conn->query("SELECT COUNT(*) AS c FROM hospitals WHERE user_id IN (SELECT id FROM users WHERE status = 'active')")->fetch_assoc()['c'] ?? 0);
$total_apts    = (int)($conn->query("SELECT COUNT(*) AS c FROM appointments")->fetch_assoc()['c'] ?? 0);
$total_children = (int)($conn->query("SELECT COUNT(*) AS c FROM children")->fetch_assoc()['c'] ?? 0);

$page_title = 'Reports & Analytics — VAXIN Central Admin';
$page_heading = 'Reports & Analytics';
require_once __DIR__ . '/header.php';
?>

<!-- Header Action Bar -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-muted small mb-0">National immunization coverage metrics, antigen volume logs, and facility operational efficacy.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-teal btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Official Report
        </button>
    </div>
</div>

<!-- Executive Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Doses Given</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-check2-circle"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_records) ?></h3>
            <div class="admin-stat-subtext teal">
                <i class="bi bi-shield-check me-1"></i> Certified administrations
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Active Centers</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-hospital"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_centers) ?></h3>
            <div class="admin-stat-subtext">Operating vaccine hubs</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Bookings Processed</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-calendar2-check"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_apts) ?></h3>
            <div class="admin-stat-subtext">Cumulative appointments</div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Enrolled Children</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-person-heart"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_children) ?></h3>
            <div class="admin-stat-subtext">Pediatric recipient pool</div>
        </div>
    </div>
</div>

<!-- Two-Column Analytics Report -->
<div class="row g-4">
    <!-- Doses Administered by Vaccine -->
    <div class="col-lg-6">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <div>
                    <h6 class="admin-card-title">Doses Administered by Antigen</h6>
                    <small class="text-muted">Breakdown of completed immunizations per vaccine.</small>
                </div>
                <span class="badge badge-teal"><?= number_format($total_records) ?> Total</span>
            </div>
            <div class="table-responsive">
                <table class="table admin-table mb-0">
                    <thead>
                        <tr>
                            <th>Antigen / Vaccine</th>
                            <th>Target Disease</th>
                            <th class="text-end">Doses Administered</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($vaccine_coverage && $vaccine_coverage->num_rows > 0): ?>
                            <?php while ($row = $vaccine_coverage->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($row['vaccine_name']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-dark-neutral"><?= htmlspecialchars($row['target_disease'] ?? 'Pediatric') ?></span>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge badge-teal fs-6 px-3">
                                            <?= number_format($row['total_administered']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No vaccination records logged yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Hospital Performance Breakdown -->
    <div class="col-lg-6">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <div>
                    <h6 class="admin-card-title">Healthcare Facility Performance</h6>
                    <small class="text-muted">Total patient bookings vs completed doses administered.</small>
                </div>
                <span class="badge badge-dark-neutral"><?= $hospital_performance ? $hospital_performance->num_rows : 0 ?> Centers</span>
            </div>
            <div class="table-responsive">
                <table class="table admin-table mb-0">
                    <thead>
                        <tr>
                            <th>Hospital</th>
                            <th>City</th>
                            <th class="text-center">Bookings</th>
                            <th class="text-end">Completed Doses</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($hospital_performance && $hospital_performance->num_rows > 0): ?>
                            <?php while ($hp = $hospital_performance->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($hp['hospital_name']) ?></div>
                                        <small class="text-muted font-monospace">Lic: <?= htmlspecialchars($hp['license_number']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge badge-teal"><?= htmlspecialchars($hp['city']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-semibold text-dark"><?= number_format($hp['total_bookings']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge badge-success-soft fs-6 px-3">
                                            <?= number_format($hp['completed_doses']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No facility activity recorded.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
