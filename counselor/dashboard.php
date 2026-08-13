<?php
$pathPrefix = '../';
$activePage = 'dashboard';
require_once __DIR__ . '/../includes/header.php';

require_role('counselor');

$counselorId = $_SESSION['user_id'];
$counselorDept = $_SESSION['department'];

// 1. Pending Requests in Department
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE s.department = ? AND lr.counselor_status = 'Pending' AND lr.final_status != 'Cancelled'");
$stmt->execute([$counselorDept]);
$pendingCount = $stmt->fetchColumn();

// 2. Approved Today by Counselor
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests 
    WHERE counselor_id = ? AND counselor_status = 'Approved' AND DATE(counselor_action_at) = CURDATE()");
$stmt->execute([$counselorId]);
$approvedToday = $stmt->fetchColumn();

// 3. Rejected Today by Counselor
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests 
    WHERE counselor_id = ? AND counselor_status = 'Rejected' AND DATE(counselor_action_at) = CURDATE()");
$stmt->execute([$counselorId]);
$rejectedToday = $stmt->fetchColumn();

// 4. Urgent Requests Pending in Department
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE s.department = ? AND lr.counselor_status = 'Pending' AND lr.priority = 'Urgent' AND lr.final_status != 'Cancelled'");
$stmt->execute([$counselorDept]);
$urgentCount = $stmt->fetchColumn();

// 5. Total Students in Department
$stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE department = ? AND status = 'Active'");
$stmt->execute([$counselorDept]);
$studentCount = $stmt->fetchColumn();

// Get counts for Chart (Reviewed by this counselor)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE counselor_id = ? AND counselor_status = 'Approved'");
$stmt->execute([$counselorId]);
$counselorApproved = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE counselor_id = ? AND counselor_status = 'Rejected'");
$stmt->execute([$counselorId]);
$counselorRejected = $stmt->fetchColumn();

// Fetch 5 recent pending department leaves
$stmt = $pdo->prepare("SELECT lr.*, s.name as student_name, s.student_id as student_code 
    FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE s.department = ? AND lr.counselor_status = 'Pending' AND lr.final_status != 'Cancelled'
    ORDER BY lr.id DESC LIMIT 5");
$stmt->execute([$counselorDept]);
$recentPending = $stmt->fetchAll();
?>

<div class="container-fluid py-2 animate-fade-in">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold">Counselor Workspace</h2>
            <p class="text-muted">Department: <span class="badge bg-primary fs-6"><?php echo sanitize($counselorDept); ?></span></p>
        </div>
    </div>

    <!-- Alert for Urgent Leaves -->
    <?php if ($urgentCount > 0): ?>
        <div class="alert alert-danger border-0 shadow-sm badge-urgent mb-4 d-flex align-items-center gap-2 p-3 text-white rounded-3">
            <i class="bi bi-exclamation-triangle-fill fs-4"></i>
            <div>
                <strong class="d-block">Urgent Review Action Required!</strong>
                <span>There are <b><?php echo $urgentCount; ?></b> urgent leave request(s) waiting for your review.</span>
            </div>
            <a href="pending.php?priority=Urgent" class="btn btn-sm btn-light ms-auto text-danger fw-bold">Review Now</a>
        </div>
    <?php endif; ?>

    <!-- KPI Cards Row -->
    <div class="row g-3 mb-4">
        <!-- Pending Leaves -->
        <div class="col-md-2.4 col-sm-6 col-lg-3">
            <div class="card card-stats p-3 h-100 border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Pending Review</span>
                    <i class="bi bi-clock-history text-warning fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-warning"><?php echo $pendingCount; ?></h3>
            </div>
        </div>

        <!-- Approved Today -->
        <div class="col-md-2.4 col-sm-6 col-lg-2">
            <div class="card card-stats p-3 h-100 border-start border-4 border-success">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Approved Today</span>
                    <i class="bi bi-check-circle-fill text-success fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-success"><?php echo $approvedToday; ?></h3>
            </div>
        </div>

        <!-- Rejected Today -->
        <div class="col-md-2.4 col-sm-6 col-lg-2">
            <div class="card card-stats p-3 h-100 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Rejected Today</span>
                    <i class="bi bi-x-circle-fill text-danger fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-danger"><?php echo $rejectedToday; ?></h3>
            </div>
        </div>

        <!-- Urgent pending -->
        <div class="col-md-2.4 col-sm-6 col-lg-3">
            <div class="card card-stats p-3 h-100 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Urgent Requests</span>
                    <i class="bi bi-exclamation-octagon-fill text-danger fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-danger"><?php echo $urgentCount; ?></h3>
            </div>
        </div>

        <!-- Total Students -->
        <div class="col-md-2.4 col-sm-6 col-lg-2">
            <div class="card card-stats p-3 h-100 border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fs-7 fw-medium">Active Students</span>
                    <i class="bi bi-people-fill text-primary fs-4"></i>
                </div>
                <h3 class="fw-bold mb-0 text-primary"><?php echo $studentCount; ?></h3>
            </div>
        </div>
    </div>

    <!-- Analytics Graph & Recent Pendings -->
    <div class="row g-4">
        <!-- Chart.js -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <h5 class="fw-bold mb-3">Your Decisions Statistics</h5>
                <div class="d-flex justify-content-center align-items-center" style="position: relative; height: 260px;">
                    <?php if (($counselorApproved + $counselorRejected + $pendingCount) > 0): ?>
                        <canvas id="counselorChart"></canvas>
                    <?php else: ?>
                        <div class="text-center text-muted">
                            <i class="bi bi-graph-up-arrow fs-1 d-block mb-2"></i>
                            <span>No decision data logged yet.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Review List -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Recent Pending Requests</h5>
                    <a href="pending.php" class="btn btn-sm btn-light rounded-pill">View All</a>
                </div>

                <div class="list-group list-group-flush">
                    <?php if (!empty($recentPending)): ?>
                        <?php foreach ($recentPending as $req): ?>
                            <div class="list-group-item bg-transparent px-0 py-3 border-bottom d-flex align-items-center justify-content-between gap-3">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="fw-bold text-dark-emphasis fs-7"><?php echo sanitize($req['leave_code']); ?></span>
                                        <?php if ($req['priority'] === 'Urgent'): ?>
                                            <span class="badge badge-urgent fs-9">Urgent</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="fs-7 text-muted d-block"><?php echo sanitize($req['student_name']); ?> (<?php echo sanitize($req['student_code']); ?>)</span>
                                    <small class="text-muted fs-8">Duration: <?php echo $req['total_days']; ?> Day(s) (<?php echo date('d M', strtotime($req['from_date'])); ?> to <?php echo date('d M', strtotime($req['to_date'])); ?>)</small>
                                </div>
                                <a href="review.php?id=<?php echo $req['id']; ?>" class="btn btn-sm btn-primary px-3 rounded-pill">Review <i class="bi bi-arrow-right-short"></i></a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-check2-circle fs-2 d-block mb-2 text-success animate-pulse"></i>
                            <span>Inbox clean! All pending requests reviewed.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (($counselorApproved + $counselorRejected + $pendingCount) > 0): ?>
<script>
    // Counselor decision statistics chart
    const ctx = document.getElementById('counselorChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Approved By You', 'Rejected By You', 'Pending Review'],
            datasets: [{
                data: [<?php echo $counselorApproved; ?>, <?php echo $counselorRejected; ?>, <?php echo $pendingCount; ?>],
                backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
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
            }
        }
    });
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
