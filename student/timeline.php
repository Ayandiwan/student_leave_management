<?php
$pathPrefix = '../';
$activePage = 'history';
require_once __DIR__ . '/../includes/header.php';

require_role('student');

$studentId = $_SESSION['user_id'];
$leaveId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch leave request details with student details
$stmt = $pdo->prepare("SELECT lr.*, s.name as student_name, s.student_id as student_code, s.department, s.semester 
    FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE lr.id = ? AND lr.student_id = ?");
$stmt->execute([$leaveId, $studentId]);
$leave = $stmt->fetch();

if (!$leave) {
    $_SESSION['error_message'] = "Leave application not found.";
    header("Location: dashboard.php");
    exit;
}

// Fetch leave history records
$histStmt = $pdo->prepare("SELECT lh.*, 
    CASE 
        WHEN lh.role = 'student' THEN s.name 
        WHEN lh.role = 'counselor' THEN c.name 
        WHEN lh.role = 'admin' THEN a.name 
    END as actor_name 
    FROM leave_history lh
    LEFT JOIN students s ON lh.action_by = s.id AND lh.role = 'student'
    LEFT JOIN counselors c ON lh.action_by = c.id AND lh.role = 'counselor'
    LEFT JOIN admins a ON lh.action_by = a.id AND lh.role = 'admin'
    WHERE lh.leave_id = ? 
    ORDER BY lh.action_time ASC");
$histStmt->execute([$leaveId]);
$history = $histStmt->fetchAll();
?>

<div class="container-fluid py-2 animate-fade-in print-container">
    <!-- Header Controls -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold"><i class="bi bi-eye-fill text-primary me-2"></i>Track Leave Status</h2>
                <p class="text-muted mb-0">Detailed timeline and remarks for Leave Code: <b><?php echo sanitize($leave['leave_code']); ?></b></p>
            </div>
            <div class="d-flex gap-2">
                <button onclick="window.print()" class="btn btn-light"><i class="bi bi-printer-fill me-1"></i>Print PDF</button>
                <a href="history.php" class="btn btn-secondary">Back to History</a>
            </div>
        </div>
    </div>

    <!-- Print Title (Only visible during printing) -->
    <div class="d-none d-print-block text-center mb-5">
        <h2>Smart Student Leave Application Details</h2>
        <h5><?php echo sanitize($_SESSION['name']); ?> - <?php echo sanitize($leave['leave_code']); ?></h5>
        <hr>
    </div>

    <div class="row g-4">
        <!-- Leave Card Summary -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Application Summary</h5>
                    <?php if ($leave['priority'] === 'Urgent'): ?>
                        <span class="badge badge-urgent">Urgent</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Normal</span>
                    <?php endif; ?>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Leave Code</small>
                        <span class="fw-semibold text-primary"><?php echo sanitize($leave['leave_code']); ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Leave Type</small>
                        <span class="fw-semibold"><?php echo sanitize($leave['leave_type']); ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">From - To Date</small>
                        <span><?php echo date('d M Y', strtotime($leave['from_date'])); ?> to <?php echo date('d M Y', strtotime($leave['to_date'])); ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Total Duration</small>
                        <span class="fw-semibold"><?php echo $leave['total_days']; ?> Day(s)</span>
                    </div>
                    <div class="col-12">
                        <small class="text-muted d-block">Reason for Leave</small>
                        <p class="mb-0 bg-light p-3 rounded-3 mt-1 border fs-7 text-dark-emphasis"><?php echo nl2br(sanitize($leave['reason'])); ?></p>
                    </div>

                    <?php if (!empty($leave['attachment'])): ?>
                        <div class="col-12 d-print-none">
                            <small class="text-muted d-block">Attachment</small>
                            <a href="<?php echo $pathPrefix . 'assets/uploads/' . $leave['attachment']; ?>" target="_blank" class="btn btn-sm btn-outline-indigo mt-2">
                                <i class="bi bi-file-earmark-arrow-down-fill me-1"></i>View Attachment Certificate
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Final Stamp Decision -->
                <div class="mt-4 border-top pt-4 text-center">
                    <small class="text-muted d-block">Current Status Decision</small>
                    <?php 
                    $fStatus = $leave['final_status'];
                    $badge = ($fStatus === 'Approved') ? 'bg-success text-white' : (($fStatus === 'Rejected') ? 'bg-danger text-white' : 'bg-warning text-dark');
                    if ($fStatus === 'Cancelled') $badge = 'bg-secondary text-white';
                    ?>
                    <div class="display-6 fw-bold mt-2 d-inline-block px-4 py-2 rounded-3 <?php echo $badge; ?>">
                        <?php echo $fStatus; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress Timeline Graph -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <h5 class="fw-bold mb-4">Process Timeline</h5>
                
                <div class="timeline-container">
                    <?php if (!empty($history)): ?>
                        <?php foreach ($history as $step): ?>
                            <?php 
                            // Determine style based on action keyword
                            $actionKeyword = strtolower($step['action']);
                            $badgeColor = 'info';
                            if (strpos($actionKeyword, 'approve') !== false) {
                                $badgeColor = 'success';
                            } elseif (strpos($actionKeyword, 'reject') !== false || strpos($actionKeyword, 'cancel') !== false) {
                                $badgeColor = 'danger';
                            }
                            ?>
                            <div class="timeline-item">
                                <div class="timeline-badge <?php echo $badgeColor; ?>"></div>
                                <div class="ms-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-capitalize"><?php echo sanitize($step['action']); ?></h6>
                                        <span class="fs-8 text-muted"><?php echo date('d M Y, h:i A', strtotime($step['action_time'])); ?></span>
                                    </div>
                                    <div class="fs-7 text-muted mb-1">
                                        By: <b><?php echo sanitize($step['actor_name'] ?? 'System'); ?></b> 
                                        (<span class="text-capitalize text-indigo-500 fw-semibold"><?php echo $step['role']; ?></span>)
                                    </div>
                                    <?php if (!empty($step['remarks'])): ?>
                                        <div class="fs-7 text-dark-emphasis bg-light p-2 rounded border border-light-subtle">
                                            <b>Remarks:</b> <?php echo sanitize($step['remarks']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-muted text-center py-5">
                            <i class="bi bi-clock-fill fs-2 d-block mb-2"></i>
                            <span>No timeline logs found.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* CSS Printing layout rules */
@media print {
    body {
        background: white !important;
        color: black !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .sidebar, .top-navbar, .d-print-none, #themeToggle, .dropdown {
        display: none !important;
    }
    .glass-card {
        background: white !important;
        border: none !important;
        box-shadow: none !important;
        backdrop-filter: none !important;
    }
    .print-container {
        padding: 0 !important;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
