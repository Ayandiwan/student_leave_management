<?php
$pathPrefix = '../';
$activePage = 'dashboard';
require_once __DIR__ . '/../includes/header.php';

require_role('student');

// Fetch counts
$studentId = $_SESSION['user_id'];

// Total Leave Requests
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE student_id = ?");
$stmt->execute([$studentId]);
$totalLeaves = $stmt->fetchColumn();

// Pending Leaves
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE student_id = ? AND final_status = 'Pending'");
$stmt->execute([$studentId]);
$pendingLeaves = $stmt->fetchColumn();

// Approved Leaves
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE student_id = ? AND final_status = 'Approved'");
$stmt->execute([$studentId]);
$approvedLeaves = $stmt->fetchColumn();

// Rejected Leaves
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE student_id = ? AND final_status = 'Rejected'");
$stmt->execute([$studentId]);
$rejectedLeaves = $stmt->fetchColumn();

// Urgent Leaves
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE student_id = ? AND priority = 'Urgent'");
$stmt->execute([$studentId]);
$urgentLeaves = $stmt->fetchColumn();

// Recent Notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND role = 'student' ORDER BY id DESC LIMIT 5");
$stmt->execute([$studentId]);
$recentNotificationsList = $stmt->fetchAll();

// Recent Leaves Applied
$stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE student_id = ? ORDER BY id DESC LIMIT 5");
$stmt->execute([$studentId]);
$recentRequests = $stmt->fetchAll();
?>

<div class="container-fluid py-2 animate-fade-in">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold">Welcome Back, <?php echo sanitize($_SESSION['name']); ?>!</h2>
            <p class="text-muted">Track and manage your leave requests easily from your dashboard.</p>
        </div>
    </div>

    <!-- Stats Cards Row -->
    <div class="row g-3 mb-4">
        <!-- Total Requests -->
        <div class="col-md-2.4 col-sm-6 col-lg-2">
            <div class="card card-stats p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Total Applied</span>
                    <i class="bi bi-folder-fill text-primary fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0"><?php echo $totalLeaves; ?></h3>
            </div>
        </div>

        <!-- Pending Requests -->
        <div class="col-md-2.4 col-sm-6 col-lg-2">
            <div class="card card-stats p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Pending Review</span>
                    <i class="bi bi-clock-history text-warning fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-warning"><?php echo $pendingLeaves; ?></h3>
            </div>
        </div>

        <!-- Approved Requests -->
        <div class="col-md-2.4 col-sm-6 col-lg-3">
            <div class="card card-stats p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Approved Leaves</span>
                    <i class="bi bi-check-circle-fill text-success fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-success"><?php echo $approvedLeaves; ?></h3>
            </div>
        </div>

        <!-- Rejected Requests -->
        <div class="col-md-2.4 col-sm-6 col-lg-3">
            <div class="card card-stats p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Rejected Leaves</span>
                    <i class="bi bi-x-circle-fill text-danger fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-danger"><?php echo $rejectedLeaves; ?></h3>
            </div>
        </div>

        <!-- Urgent Requests -->
        <div class="col-md-2.4 col-sm-6 col-lg-2">
            <div class="card card-stats p-3 h-100 <?php echo ($urgentLeaves > 0) ? 'border-danger' : ''; ?>">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Urgent Applied</span>
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-4 <?php echo ($urgentLeaves > 0) ? 'animate-pulse' : ''; ?>"></i>
                </div>
                <h3 class="fw-bold mb-0 text-danger"><?php echo $urgentLeaves; ?></h3>
                <?php if ($urgentLeaves > 0): ?>
                    <span class="badge badge-urgent fs-8 mt-1">Action Pending</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Visual Dashboard Analytics & Recent Notifications -->
    <div class="row g-4 mb-4">
        <!-- Leaves Doughnut Analytics -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill me-2 text-primary"></i>My Leave Statistics</h5>
                <div class="d-flex justify-content-center align-items-center" style="position: relative; height: 260px;">
                    <?php if ($totalLeaves > 0): ?>
                        <canvas id="leaveStatusChart"></canvas>
                    <?php else: ?>
                        <div class="text-center text-muted">
                            <i class="bi bi-bar-chart-steps fs-1 d-block mb-2"></i>
                            <span>No leave application data available.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent System Notifications -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-bell-fill me-2 text-warning"></i>Recent Notifications</h5>
                    <a href="notifications.php" class="btn btn-sm btn-light rounded-pill">View All</a>
                </div>
                <div class="list-group list-group-flush">
                    <?php if (!empty($recentNotificationsList)): ?>
                        <?php foreach ($recentNotificationsList as $notif): ?>
                            <div class="list-group-item bg-transparent px-0 py-3 border-bottom d-flex align-items-start gap-3">
                                <span class="badge rounded-circle p-2 <?php echo $notif['is_read'] ? 'bg-light text-muted' : 'bg-primary-subtle text-primary'; ?>">
                                    <i class="bi bi-info-circle-fill"></i>
                                </span>
                                <div>
                                    <p class="mb-1 fs-7 <?php echo $notif['is_read'] ? 'text-muted' : 'fw-medium'; ?>">
                                        <?php echo sanitize($notif['message']); ?>
                                    </p>
                                    <small class="text-muted fs-8"><?php echo date('d M Y, h:i A', strtotime($notif['created_at'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-bell-slash fs-2 d-block mb-2"></i>
                            <span>No recent notifications.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Leave Requests Table -->
    <div class="row">
        <div class="col-12">
            <div class="card glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-list-task me-2 text-success"></i>Recent Leave Applications</h5>
                    <a href="history.php" class="btn btn-sm btn-light rounded-pill">View History</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Leave ID</th>
                                <th>Leave Type</th>
                                <th>Duration</th>
                                <th>Total Days</th>
                                <th>Priority</th>
                                <th>Counselor Status</th>
                                <th>Admin Status</th>
                                <th>Final Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentRequests)): ?>
                                <?php foreach ($recentRequests as $request): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo sanitize($request['leave_code']); ?></td>
                                        <td><?php echo sanitize($request['leave_type']); ?></td>
                                        <td>
                                            <span class="fs-7 text-muted">
                                                <?php echo date('d M Y', strtotime($request['from_date'])); ?> to <?php echo date('d M Y', strtotime($request['to_date'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $request['total_days']; ?> Day(s)</td>
                                        <td>
                                            <?php if ($request['priority'] === 'Urgent'): ?>
                                                <span class="badge badge-urgent">Urgent</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Normal</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $cStatus = $request['counselor_status'];
                                            $badge = ($cStatus === 'Approved') ? 'bg-success' : (($cStatus === 'Rejected') ? 'bg-danger' : 'bg-warning text-dark');
                                            echo "<span class='badge $badge'>$cStatus</span>";
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $aStatus = $request['admin_status'];
                                            $badge = ($aStatus === 'Approved') ? 'bg-success' : (($aStatus === 'Rejected') ? 'bg-danger' : 'bg-warning text-dark');
                                            echo "<span class='badge $badge'>$aStatus</span>";
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $fStatus = $request['final_status'];
                                            $badge = ($fStatus === 'Approved') ? 'bg-success-subtle text-success border border-success' : (($fStatus === 'Rejected') ? 'bg-danger-subtle text-danger border border-danger' : 'bg-warning-subtle text-warning-emphasis border border-warning');
                                            echo "<span class='badge $badge px-3 py-2'>$fStatus</span>";
                                            ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="timeline.php?id=<?php echo $request['id']; ?>" class="btn btn-sm btn-light text-primary" title="View Timeline"><i class="bi bi-eye-fill"></i></a>
                                                <?php if ($request['counselor_status'] === 'Pending'): ?>
                                                    <a href="edit.php?id=<?php echo $request['id']; ?>" class="btn btn-sm btn-light text-warning" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                                                    <a href="cancel.php?id=<?php echo $request['id']; ?>" class="btn btn-sm btn-light text-danger" title="Cancel" onclick="return confirm('Are you sure you want to cancel this leave application?');"><i class="bi bi-trash-fill"></i></a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">No recent leave requests found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($totalLeaves > 0): ?>
<script>
    // Status Chart
    const ctx = document.getElementById('leaveStatusChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Approved', 'Pending', 'Rejected'],
            datasets: [{
                data: [<?php echo $approvedLeaves; ?>, <?php echo $pendingLeaves; ?>, <?php echo $rejectedLeaves; ?>],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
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
                    labels: {
                        color: 'var(--sidebar-text)',
                        font: { family: 'Outfit', size: 12 }
                    }
                }
            },
            cutout: '70%'
        }
    });
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
