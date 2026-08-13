<?php
$pathPrefix = '../';
$activePage = 'dashboard';
require_once __DIR__ . '/../includes/header.php';

require_role('admin');

// 1. Total Students
$totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

// 2. Total Counselors
$totalCounselors = $pdo->query("SELECT COUNT(*) FROM counselors")->fetchColumn();

// 3. Pending Final Approval
$pendingFinal = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE counselor_status = 'Approved' AND admin_status = 'Pending' AND final_status = 'Pending'")->fetchColumn();

// 4. Approved Leaves (Final)
$approvedLeaves = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE final_status = 'Approved'")->fetchColumn();

// 5. Rejected Leaves (Final)
$rejectedLeaves = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE final_status = 'Rejected'")->fetchColumn();

// 6. Urgent Leaves
$urgentLeaves = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE priority = 'Urgent'")->fetchColumn();

// --- FETCH DATA FOR CHART 1: Monthly Stats ---
$monthlyStmt = $pdo->query("SELECT MONTHNAME(created_at) as month, COUNT(*) as count 
    FROM leave_requests 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY MONTH(created_at) 
    ORDER BY MONTH(created_at) ASC");
$monthlyData = $monthlyStmt->fetchAll();
$months = [];
$monthlyCounts = [];
foreach ($monthlyData as $row) {
    $months[] = $row['month'];
    $monthlyCounts[] = $row['count'];
}

// --- FETCH DATA FOR CHART 2: Department-wise Count ---
$deptStmt = $pdo->query("SELECT s.department, COUNT(lr.id) as count 
    FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    GROUP BY s.department");
$deptData = $deptStmt->fetchAll();
$depts = [];
$deptCounts = [];
foreach ($deptData as $row) {
    $depts[] = $row['department'];
    $deptCounts[] = $row['count'];
}

// --- FETCH DATA FOR CHART 3: Final Status Distribution ---
$statusPending = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE final_status = 'Pending'")->fetchColumn();
$statusApproved = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE final_status = 'Approved'")->fetchColumn();
$statusRejected = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE final_status = 'Rejected'")->fetchColumn();
$statusCancelled = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE final_status = 'Cancelled'")->fetchColumn();

// Fetch 5 recent counselor-approved pending final decision
$pendingStmt = $pdo->query("SELECT lr.*, s.name as student_name, s.student_id as student_code, s.department 
    FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE lr.counselor_status = 'Approved' AND lr.admin_status = 'Pending' AND lr.final_status = 'Pending'
    ORDER BY lr.priority DESC, lr.id DESC LIMIT 5");
$pendingLeavesList = $pendingStmt->fetchAll();
?>

<div class="container-fluid py-2 animate-fade-in">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold">Administrator Dashboard</h2>
            <p class="text-muted">Global overview and analytics of the leave management system.</p>
        </div>
    </div>

    <!-- Stats Cards Grid -->
    <div class="row g-3 mb-4">
        <!-- Total Students -->
        <div class="col-md-2 col-sm-6">
            <div class="card card-stats p-3 h-100 border-start border-4 border-indigo-500">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted fs-7 fw-medium">Students</span>
                    <i class="bi bi-people-fill text-indigo-500 fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-indigo-900 dark-text-white"><?php echo $totalStudents; ?></h3>
            </div>
        </div>

        <!-- Total Counselors -->
        <div class="col-md-2 col-sm-6">
            <div class="card card-stats p-3 h-100 border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted fs-7 fw-medium">Counselors</span>
                    <i class="bi bi-person-badge-fill text-primary fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-primary"><?php echo $totalCounselors; ?></h3>
            </div>
        </div>

        <!-- Pending Final Approval -->
        <div class="col-md-2.5 col-sm-6">
            <div class="card card-stats p-3 h-100 border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted fs-7 fw-medium">Pending Final</span>
                    <i class="bi bi-shield-lock-fill text-warning fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-warning"><?php echo $pendingFinal; ?></h3>
            </div>
        </div>

        <!-- Approved Leaves -->
        <div class="col-md-2 col-sm-6">
            <div class="card card-stats p-3 h-100 border-start border-4 border-success">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted fs-7 fw-medium">Approved</span>
                    <i class="bi bi-check-circle-fill text-success fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-success"><?php echo $approvedLeaves; ?></h3>
            </div>
        </div>

        <!-- Rejected Leaves -->
        <div class="col-md-2 col-sm-6">
            <div class="card card-stats p-3 h-100 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted fs-7 fw-medium">Rejected</span>
                    <i class="bi bi-x-circle-fill text-danger fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-danger"><?php echo $rejectedLeaves; ?></h3>
            </div>
        </div>

        <!-- Urgent Leaves -->
        <div class="col-md-1.5 col-sm-6">
            <div class="card card-stats p-3 h-100 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted fs-7 fw-medium">Urgent</span>
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-danger"><?php echo $urgentLeaves; ?></h3>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <!-- Monthly Statistics (Line/Bar Chart) -->
        <div class="col-lg-8 col-md-12">
            <div class="card glass-card p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-calendar-event me-2 text-primary"></i>Monthly Leave Statistics</h5>
                <div style="position: relative; height: 280px;">
                    <?php if (!empty($months)): ?>
                        <canvas id="monthlyChart"></canvas>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">No monthly statistics available.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Leave Status Pie Chart -->
        <div class="col-lg-4 col-md-12">
            <div class="card glass-card p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill me-2 text-success"></i>Leave Status Chart</h5>
                <div class="d-flex justify-content-center align-items-center" style="position: relative; height: 280px;">
                    <?php if (($statusApproved + $statusPending + $statusRejected + $statusCancelled) > 0): ?>
                        <canvas id="statusPieChart"></canvas>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">No status records to display.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Department-wise Leaves (Horizontal Bar) -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-building me-2 text-indigo-500"></i>Department-wise Leave Count</h5>
                <div style="position: relative; height: 280px;">
                    <?php if (!empty($depts)): ?>
                        <canvas id="deptChart"></canvas>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">No department data recorded yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Counselor Approved Requests Waiting Review -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-shield-check me-2 text-warning"></i>Awaiting Final Decision</h5>
                    <a href="review.php" class="btn btn-sm btn-light rounded-pill">View All</a>
                </div>

                <div class="list-group list-group-flush">
                    <?php if (!empty($pendingLeavesList)): ?>
                        <?php foreach ($pendingLeavesList as $req): ?>
                            <div class="list-group-item bg-transparent px-0 py-3 border-bottom d-flex align-items-center justify-content-between gap-3">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="fw-bold text-dark-emphasis fs-7"><?php echo sanitize($req['leave_code']); ?></span>
                                        <?php if ($req['priority'] === 'Urgent'): ?>
                                            <span class="badge badge-urgent fs-9">Urgent</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="fs-7 text-muted d-block"><?php echo sanitize($req['student_name']); ?> (<?php echo sanitize($req['student_code']); ?>)</span>
                                    <small class="text-muted fs-8">Department: <?php echo sanitize($req['department']); ?> | Days: <?php echo $req['total_days']; ?></small>
                                </div>
                                <a href="review.php?id=<?php echo $req['id']; ?>" class="btn btn-sm btn-warning px-3 rounded-pill text-dark-emphasis fw-semibold">Final Review <i class="bi bi-arrow-right-short"></i></a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-check2-all fs-1 d-block mb-2 text-success"></i>
                            <span>All counselor-approved requests have been finalized.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // 1. Monthly statistics Line Chart
    <?php if (!empty($months)): ?>
    new Chart(document.getElementById('monthlyChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                label: 'Leave Applications Count',
                data: <?php echo json_encode($monthlyCounts); ?>,
                backgroundColor: 'rgba(79, 70, 229, 0.65)',
                borderColor: '#4f46e5',
                borderWidth: 1.5,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: 'var(--sidebar-text)' } },
                x: { ticks: { color: 'var(--sidebar-text)' } }
            }
        }
    });
    <?php endif; ?>

    // 2. Department bar chart
    <?php if (!empty($depts)): ?>
    new Chart(document.getElementById('deptChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($depts); ?>,
            datasets: [{
                label: 'Leaves',
                data: <?php echo json_encode($deptCounts); ?>,
                backgroundColor: 'rgba(16, 185, 129, 0.65)',
                borderColor: '#10b981',
                borderWidth: 1.5,
                borderRadius: 4
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: 'var(--sidebar-text)' } },
                y: { ticks: { color: 'var(--sidebar-text)' } }
            }
        }
    });
    <?php endif; ?>

    // 3. Status Pie Chart
    <?php if (($statusApproved + $statusPending + $statusRejected + $statusCancelled) > 0): ?>
    new Chart(document.getElementById('statusPieChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Approved', 'Pending', 'Rejected', 'Cancelled'],
            datasets: [{
                data: [<?php echo $statusApproved; ?>, <?php echo $statusPending; ?>, <?php echo $statusRejected; ?>, <?php echo $statusCancelled; ?>],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#64748b'],
                borderWidth: 2,
                borderColor: 'var(--glass-bg)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: 'var(--sidebar-text)', font: { family: 'Outfit', size: 11 } }
                }
            },
            cutout: '60%'
        }
    });
    <?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
