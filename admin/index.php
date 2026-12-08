<?php
/**
 * VAXIN Admin Panel — Dashboard Overview
 * Healthcare Administrative Platform Summary
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('admin');

// Real Database Metrics Aggregation
$total_hospitals = (int)($conn->query("SELECT COUNT(*) AS c FROM hospitals")->fetch_assoc()['c'] ?? 0);
$pending_hospitals = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'hospital' AND status = 'pending_approval'")->fetch_assoc()['c'] ?? 0);
$total_parents = (int)($conn->query("SELECT COUNT(*) AS c FROM parents")->fetch_assoc()['c'] ?? 0);
$total_children = (int)($conn->query("SELECT COUNT(*) AS c FROM children")->fetch_assoc()['c'] ?? 0);
$total_vaccines = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccines")->fetch_assoc()['c'] ?? 0);
$total_appointments = (int)($conn->query("SELECT COUNT(*) AS c FROM appointments")->fetch_assoc()['c'] ?? 0);
$pending_appointments = (int)($conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status = 'pending'")->fetch_assoc()['c'] ?? 0);
$completed_vaccinations = (int)($conn->query("SELECT COUNT(*) AS c FROM vaccination_records")->fetch_assoc()['c'] ?? 0);

// Recent Appointments Query
$recent_appointments = $conn->query("
    SELECT a.id, a.appointment_code, a.appointment_date, a.appointment_time, a.status,
           c.full_name AS child_name, h.hospital_name, v.vaccine_name
    FROM appointments a
    JOIN children c ON a.child_id = c.id
    JOIN hospitals h ON a.hospital_id = h.id
    JOIN vaccines v ON a.vaccine_id = v.id
    ORDER BY a.created_at DESC LIMIT 6
");

// Recent Hospitals Query
$recent_hospitals = $conn->query("
    SELECT h.hospital_name, h.city, h.license_number, u.status, u.created_at
    FROM hospitals h
    JOIN users u ON h.user_id = u.id
    ORDER BY u.created_at DESC LIMIT 4
");

$page_title = 'Dashboard Overview — VAXIN Central Admin';
$page_heading = 'System Overview';
require_once __DIR__ . '/header.php';
?>

<!-- Header Action Bar -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-muted small mb-0">Platform summary of hospitals, parents, pediatric patients, and immunization metrics.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($pending_hospitals > 0): ?>
            <a href="<?= BASE_URL ?>/admin/hospitals.php" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-hospital me-1"></i> Review Hospitals (<?= $pending_hospitals ?>)
            </a>
        <?php endif; ?>
        <?php if ($pending_appointments > 0): ?>
            <a href="<?= BASE_URL ?>/admin/appointments.php?status=pending" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-clock-history me-1"></i> Pending Bookings (<?= $pending_appointments ?>)
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/admin/vaccines.php" class="btn btn-teal btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Add Vaccine
        </a>
    </div>
</div>

<!-- Primary Healthcare Metric Cards (Real Database Data) -->
<div class="row g-3 mb-4">
    <!-- Total Hospitals -->
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Hospitals</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-hospital"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_hospitals) ?></h3>
            <div class="admin-stat-subtext <?= $pending_hospitals > 0 ? 'teal' : '' ?>">
                <?php if ($pending_hospitals > 0): ?>
                    <i class="bi bi-exclamation-circle me-1"></i> <?= $pending_hospitals ?> pending approval
                <?php else: ?>
                    <i class="bi bi-check-circle me-1"></i> All facilities authorized
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Total Parents -->
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Parents</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_parents) ?></h3>
            <div class="admin-stat-subtext">
                <i class="bi bi-shield-check me-1"></i> Registered guardian accounts
            </div>
        </div>
    </div>

    <!-- Total Children -->
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Children</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-person-heart"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_children) ?></h3>
            <div class="admin-stat-subtext">
                <i class="bi bi-file-medical me-1"></i> Active pediatric profiles
            </div>
        </div>
    </div>

    <!-- Total Vaccines -->
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Vaccines</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-capsule"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_vaccines) ?></h3>
            <div class="admin-stat-subtext">
                <i class="bi bi-calendar3 me-1"></i> Standard EPI master antigens
            </div>
        </div>
    </div>

    <!-- Total Appointments -->
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total Appointments</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-calendar-event"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($total_appointments) ?></h3>
            <div class="admin-stat-subtext <?= $pending_appointments > 0 ? 'text-warning' : '' ?>">
                <i class="bi bi-clock me-1"></i> <?= $pending_appointments ?> pending clinical review
            </div>
        </div>
    </div>

    <!-- Completed Doses -->
    <div class="col-xl-4 col-sm-6">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Completed Doses</span>
                <div class="admin-stat-icon-box">
                    <i class="bi bi-check2-circle"></i>
                </div>
            </div>
            <h3 class="admin-stat-value"><?= number_format($completed_vaccinations) ?></h3>
            <div class="admin-stat-subtext teal">
                <i class="bi bi-patch-check-fill me-1"></i> Verified administrations logged
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Appointments Table Card -->
    <div class="col-xl-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h6 class="admin-card-title">Recent Appointment Bookings</h6>
                    <small class="text-muted">Latest vaccination bookings across all healthcare centers.</small>
                </div>
                <a href="<?= BASE_URL ?>/admin/appointments.php" class="btn btn-outline-teal btn-sm">
                    View All Registry <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table mb-0">
                    <thead>
                        <tr>
                            <th>Ref Code</th>
                            <th>Child Patient</th>
                            <th>Vaccine</th>
                            <th>Healthcare Center</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_appointments && $recent_appointments->num_rows > 0): ?>
                            <?php while ($r = $recent_appointments->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-dark-neutral font-monospace"><?= htmlspecialchars($r['appointment_code']) ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($r['child_name']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-teal"><?= htmlspecialchars($r['vaccine_name']) ?></span>
                                    </td>
                                    <td>
                                        <span class="text-secondary"><?= htmlspecialchars($r['hospital_name']) ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= date('d M Y', strtotime($r['appointment_date'])) ?></div>
                                        <small class="text-muted"><?= date('h:i A', strtotime($r['appointment_time'])) ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        $badge = match($r['status']) {
                                            'confirmed' => 'badge-success-soft',
                                            'pending'   => 'badge-warning-soft',
                                            'completed' => 'badge-success-soft',
                                            'cancelled' => 'badge-danger-soft',
                                            default     => 'badge-dark-neutral'
                                        };
                                        ?>
                                        <span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="bi bi-calendar-x fs-3 d-block mb-1 text-muted"></i>
                                    No appointment records currently in the system.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Quick Management & Recent Facilities -->
    <div class="col-xl-4">
        <!-- Quick System Access -->
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <h6 class="admin-card-title">Administrative Actions</h6>
            </div>
            <div class="admin-card-body d-flex flex-column gap-2">
                <a href="<?= BASE_URL ?>/admin/hospitals.php" class="btn btn-outline-teal d-flex align-items-center justify-content-between py-2">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-hospital"></i> Manage Hospital Facilities
                    </span>
                    <?php if ($pending_hospitals > 0): ?>
                        <span class="badge badge-warning-soft"><?= $pending_hospitals ?></span>
                    <?php else: ?>
                        <i class="bi bi-chevron-right text-muted"></i>
                    <?php endif; ?>
                </a>

                <a href="<?= BASE_URL ?>/admin/appointments.php" class="btn btn-outline-teal d-flex align-items-center justify-content-between py-2">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-calendar-check"></i> Manage Appointments
                    </span>
                    <?php if ($pending_appointments > 0): ?>
                        <span class="badge badge-warning-soft"><?= $pending_appointments ?></span>
                    <?php else: ?>
                        <i class="bi bi-chevron-right text-muted"></i>
                    <?php endif; ?>
                </a>

                <a href="<?= BASE_URL ?>/admin/parents.php" class="btn btn-outline-teal d-flex align-items-center justify-content-between py-2">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-people"></i> Manage Parents & Users
                    </span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>

                <a href="<?= BASE_URL ?>/admin/children.php" class="btn btn-outline-teal d-flex align-items-center justify-content-between py-2">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-heart"></i> Pediatric Patient Directory
                    </span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>

                <a href="<?= BASE_URL ?>/admin/records.php" class="btn btn-outline-teal d-flex align-items-center justify-content-between py-2">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-clipboard2-pulse"></i> Central Immunization Registry
                    </span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>

                <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-teal d-flex align-items-center justify-content-between py-2">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-bar-graph"></i> National Analytics & Reports
                    </span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            </div>
        </div>

        <!-- Recent Registered Hospitals -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title">Hospital Partners</h6>
                <a href="<?= BASE_URL ?>/admin/hospitals.php" class="small card-link fw-semibold">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table mb-0">
                    <tbody>
                        <?php if ($recent_hospitals && $recent_hospitals->num_rows > 0): ?>
                            <?php while ($rh = $recent_hospitals->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($rh['hospital_name']) ?></div>
                                        <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($rh['city']) ?></small>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($rh['status'] === 'active'): ?>
                                            <span class="badge badge-success-soft">Active</span>
                                        <?php elseif ($rh['status'] === 'pending_approval'): ?>
                                            <span class="badge badge-warning-soft">Pending</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger-soft">Suspended</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" class="text-center py-3 text-muted">No hospitals registered yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
