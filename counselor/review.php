<?php
$pathPrefix = '../';
$activePage = 'pending';
require_once __DIR__ . '/../includes/header.php';

require_role('counselor');

$counselorId = $_SESSION['user_id'];
$counselorDept = $_SESSION['department'];
$counselorName = $_SESSION['name'];

$leaveId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch leave details with student info
$stmt = $pdo->prepare("SELECT lr.*, s.name as student_name, s.student_id as student_code, s.email as student_email, s.mobile as student_mobile, s.semester, s.profile_photo as student_photo 
    FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE lr.id = ? AND s.department = ? AND lr.final_status != 'Cancelled'");
$stmt->execute([$leaveId, $counselorDept]);
$leave = $stmt->fetch();

if (!$leave) {
    $_SESSION['error_message'] = "Leave application not found or unauthorized.";
    header("Location: pending.php");
    exit;
}

// Check if already reviewed
if ($leave['counselor_status'] !== 'Pending') {
    $_SESSION['error_message'] = "This leave application has already been reviewed.";
    header("Location: pending.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $remarks = sanitize($_POST['remarks'] ?? '');

    if ($action !== 'approve' && $action !== 'reject') {
        $error = "Invalid action chosen.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($action === 'approve') {
                // Counselor Approved, Forward to Admin
                $updateStmt = $pdo->prepare("UPDATE leave_requests 
                    SET counselor_status = 'Approved', counselor_remark = ?, counselor_id = ?, counselor_action_at = NOW(), admin_status = 'Pending', final_status = 'Pending' 
                    WHERE id = ?");
                $updateStmt->execute([$remarks, $counselorId, $leaveId]);

                // Log into history
                log_leave_history($pdo, $leaveId, $counselorId, 'counselor', 'Approved by Counselor', $remarks);

                // Audit Log
                log_activity($pdo, $counselorId, 'counselor', 'Approve Leave', "Approved student leave request: " . $leave['leave_code'] . ". Forwarded to Admin.");

                // Notify Student
                create_notification($pdo, $leave['student_id'], 'student', "Your leave request " . $leave['leave_code'] . " was approved by Counselor " . $counselorName . " and sent to Admin for final approval.");

                // Notify Admin
                $adminStmt = $pdo->query("SELECT id FROM admins");
                $admins = $adminStmt->fetchAll();
                $adminNotif = "Counselor Approved Leave " . $leave['leave_code'] . " is waiting for final review (Student: " . $leave['student_name'] . ").";
                foreach ($admins as $admin) {
                    create_notification($pdo, $admin['id'], 'admin', $adminNotif);
                }

                $_SESSION['success_message'] = "Leave request " . $leave['leave_code'] . " approved and forwarded to Admin.";

            } elseif ($action === 'reject') {
                // Counselor Rejected, request terminates
                $updateStmt = $pdo->prepare("UPDATE leave_requests 
                    SET counselor_status = 'Rejected', counselor_remark = ?, counselor_id = ?, counselor_action_at = NOW(), admin_status = 'Not Required', final_status = 'Rejected' 
                    WHERE id = ?");
                $updateStmt->execute([$remarks, $counselorId, $leaveId]);

                // Log history
                log_leave_history($pdo, $leaveId, $counselorId, 'counselor', 'Rejected by Counselor', $remarks);

                // Audit Log
                log_activity($pdo, $counselorId, 'counselor', 'Reject Leave', "Rejected student leave request: " . $leave['leave_code']);

                // Notify Student
                create_notification($pdo, $leave['student_id'], 'student', "Your leave request " . $leave['leave_code'] . " was rejected by Counselor " . $counselorName . ". Remarks: " . $remarks);

                $_SESSION['success_message'] = "Leave request " . $leave['leave_code'] . " rejected.";
            }

            $pdo->commit();
            header("Location: pending.php");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Operation failed: " . $e->getMessage();
        }
    }
}

// Student profile image
$studentAvatar = !empty($leave['student_photo']) ? $pathPrefix . 'assets/uploads/' . $leave['student_photo'] : $pathPrefix . 'assets/images/default-avatar.svg';
?>

<div class="container-fluid py-2 animate-fade-in">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold">Review Leave Request</h2>
            <p class="text-muted">Review leave code: <b><?php echo sanitize($leave['leave_code']); ?></b></p>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger border-0 shadow-sm glass-card mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Student Details Card -->
        <div class="col-lg-4">
            <div class="card glass-card p-4 text-center h-100">
                <h5 class="fw-bold mb-4">Applicant Profile</h5>
                <img src="<?php echo $studentAvatar; ?>" alt="Student Photo" class="profile-pic mx-auto mb-3" style="width: 120px; height: 120px;">
                
                <h4 class="fw-bold mb-1"><?php echo sanitize($leave['student_name']); ?></h4>
                <p class="text-muted mb-2"><?php echo sanitize($leave['student_code']); ?></p>
                
                <span class="badge bg-indigo-100 text-indigo-800 px-3 py-2 rounded-pill mb-3"><?php echo sanitize($counselorDept); ?></span>
                
                <div class="text-start border-top pt-3 fs-7">
                    <div class="mb-2">
                        <span class="text-muted d-block">Semester</span>
                        <span class="fw-semibold"><?php echo sanitize($leave['semester']); ?></span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">Email Address</span>
                        <span class="fw-semibold"><?php echo sanitize($leave['student_email']); ?></span>
                    </div>
                    <div class="mb-0">
                        <span class="text-muted d-block">Mobile Number</span>
                        <span class="fw-semibold"><?php echo sanitize($leave['student_mobile']); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Leave Details & Decision Card -->
        <div class="col-lg-8">
            <div class="card glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Leave Specifications</h5>
                    <?php if ($leave['priority'] === 'Urgent'): ?>
                        <span class="badge badge-urgent px-3 py-2">Urgent Leave Request</span>
                    <?php else: ?>
                        <span class="badge bg-secondary px-3 py-2">Normal</span>
                    <?php endif; ?>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <small class="text-muted d-block">Leave Type</small>
                        <span class="fw-semibold fs-5"><?php echo sanitize($leave['leave_type']); ?></span>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Requested Duration</small>
                        <span class="fw-semibold fs-5 text-indigo-500"><?php echo $leave['total_days']; ?> Day(s)</span>
                        <span class="text-muted fs-7 d-block"><?php echo date('d M Y', strtotime($leave['from_date'])); ?> to <?php echo date('d M Y', strtotime($leave['to_date'])); ?></span>
                    </div>
                    <div class="col-12">
                        <small class="text-muted d-block">Reason for requesting leave</small>
                        <div class="bg-light text-dark-emphasis p-3 rounded mt-1 border fs-7">
                            <?php echo nl2br(sanitize($leave['reason'])); ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($leave['attachment'])): ?>
                        <div class="col-12">
                            <small class="text-muted d-block">Medical Certificate / Invite Attachment</small>
                            <a href="<?php echo $pathPrefix . 'assets/uploads/' . $leave['attachment']; ?>" target="_blank" class="btn btn-sm btn-outline-indigo mt-2">
                                <i class="bi bi-file-earmark-arrow-down-fill me-1"></i>Download/View Attachment File
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Action Form -->
                <form action="review.php?id=<?php echo $leaveId; ?>" method="POST" class="border-top pt-4">
                    <div class="mb-3">
                        <label for="remarks" class="form-label fw-bold">Review Remarks <span class="text-danger">*</span></label>
                        <textarea name="remarks" id="remarks" class="form-control" rows="3" placeholder="Provide remarks for your decision..." required></textarea>
                    </div>

                    <div class="d-flex gap-3">
                        <button type="submit" name="action" value="approve" class="btn btn-success px-4 py-2" onclick="return confirm('Confirm Approval and forward to Admin?');">
                            <i class="bi bi-check-lg me-1"></i> Approve & Forward
                        </button>
                        <button type="submit" name="action" value="reject" class="btn btn-danger px-4 py-2" onclick="return confirm('Confirm Rejection? This terminates the leave request.');">
                            <i class="bi bi-x-lg me-1"></i> Reject Request
                        </button>
                        <a href="pending.php" class="btn btn-light px-4 py-2">Back</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
