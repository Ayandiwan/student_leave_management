<?php
$pathPrefix = '../';
$activePage = 'history';
require_once __DIR__ . '/../includes/header.php';

require_role('student');

$studentId = $_SESSION['user_id'];
$leaveId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch leave details and verify student ownership
$stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE id = ? AND student_id = ?");
$stmt->execute([$leaveId, $studentId]);
$leave = $stmt->fetch();

if (!$leave) {
    $_SESSION['error_message'] = "Leave application not found.";
    header("Location: dashboard.php");
    exit;
}

// Security: Check if Counselor has already reviewed it
if ($leave['counselor_status'] !== 'Pending') {
    $_SESSION['error_message'] = "You cannot edit this leave request as it has already been reviewed by the counselor.";
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leaveType = sanitize($_POST['leave_type'] ?? '');
    $priority = sanitize($_POST['priority'] ?? 'Normal');
    $fromDate = sanitize($_POST['from_date'] ?? '');
    $toDate = sanitize($_POST['to_date'] ?? '');
    $totalDays = (int)($_POST['total_days'] ?? 0);
    $reason = sanitize($_POST['reason'] ?? '');
    $attachmentName = $leave['attachment']; // retain old attachment by default

    // Validate
    if (empty($leaveType) || empty($fromDate) || empty($toDate) || empty($reason)) {
        $error = "All fields are required.";
    } elseif ($totalDays <= 0) {
        $error = "Invalid date range. Total days must be greater than 0.";
    } else {
        // Handle new attachment file if uploaded
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = upload_file($_FILES['attachment'], 'uploads/');
            if ($uploadResult['status']) {
                // Delete previous file from disk
                if (!empty($leave['attachment'])) {
                    $oldFilePath = __DIR__ . '/../assets/uploads/' . $leave['attachment'];
                    if (file_exists($oldFilePath)) {
                        unlink($oldFilePath);
                    }
                }
                $attachmentName = $uploadResult['fileName'];
            } else {
                $error = $uploadResult['message'];
            }
        }

        if (empty($error)) {
            try {
                $pdo->beginTransaction();

                // Update database
                $updateStmt = $pdo->prepare("UPDATE leave_requests 
                    SET leave_type = ?, priority = ?, from_date = ?, to_date = ?, total_days = ?, reason = ?, attachment = ? 
                    WHERE id = ?");
                
                $updateStmt->execute([
                    $leaveType,
                    $priority,
                    $fromDate,
                    $toDate,
                    $totalDays,
                    $reason,
                    $attachmentName,
                    $leaveId
                ]);

                // Log into history
                log_leave_history($pdo, $leaveId, $studentId, 'student', 'Leave Request Edited', "Updated leave details. Priority: $priority, Total Days: $totalDays");

                // Audit Log
                log_activity($pdo, $studentId, 'student', 'Edit Leave', "Edited leave application: " . $leave['leave_code']);

                $pdo->commit();

                $_SESSION['success_message'] = "Leave request updated successfully.";
                header("Location: dashboard.php");
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Failed to update leave request: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="container-fluid py-2 animate-fade-in">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card glass-card p-4">
                <div class="d-flex align-items-center mb-4">
                    <i class="bi bi-pencil-fill text-warning fs-3 me-2"></i>
                    <h3 class="fw-bold mb-0">Edit Leave Application (<?php echo sanitize($leave['leave_code']); ?>)</h3>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="edit.php?id=<?php echo $leaveId; ?>" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <!-- Leave Type -->
                        <div class="col-md-6">
                            <label for="leave_type" class="form-label fw-medium">Leave Type</label>
                            <select name="leave_type" id="leave_type" class="form-select" required>
                                <option value="Sick Leave" <?php echo ($leave['leave_type'] === 'Sick Leave') ? 'selected' : ''; ?>>Sick Leave</option>
                                <option value="Medical Leave" <?php echo ($leave['leave_type'] === 'Medical Leave') ? 'selected' : ''; ?>>Medical Leave</option>
                                <option value="Casual Leave" <?php echo ($leave['leave_type'] === 'Casual Leave') ? 'selected' : ''; ?>>Casual Leave</option>
                                <option value="Emergency Leave" <?php echo ($leave['leave_type'] === 'Emergency Leave') ? 'selected' : ''; ?>>Emergency Leave</option>
                                <option value="Sports Leave" <?php echo ($leave['leave_type'] === 'Sports Leave') ? 'selected' : ''; ?>>Sports Leave</option>
                                <option value="Festival Leave" <?php echo ($leave['leave_type'] === 'Festival Leave') ? 'selected' : ''; ?>>Festival Leave</option>
                                <option value="Family Function" <?php echo ($leave['leave_type'] === 'Family Function') ? 'selected' : ''; ?>>Family Function</option>
                                <option value="Other" <?php echo ($leave['leave_type'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>

                        <!-- Priority -->
                        <div class="col-md-6">
                            <label for="priority" class="form-label fw-medium">Priority</label>
                            <select name="priority" id="priority" class="form-select" required>
                                <option value="Normal" <?php echo ($leave['priority'] === 'Normal') ? 'selected' : ''; ?>>Normal</option>
                                <option value="Urgent" <?php echo ($leave['priority'] === 'Urgent') ? 'selected' : ''; ?>>Urgent</option>
                            </select>
                        </div>

                        <!-- From Date -->
                        <div class="col-md-4">
                            <label for="from_date" class="form-label fw-medium">From Date</label>
                            <input type="date" name="from_date" id="from_date" class="form-control" required value="<?php echo $leave['from_date']; ?>" min="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <!-- To Date -->
                        <div class="col-md-4">
                            <label for="to_date" class="form-label fw-medium">To Date</label>
                            <input type="date" name="to_date" id="to_date" class="form-control" required value="<?php echo $leave['to_date']; ?>" min="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <!-- Total Days (Auto-calculated) -->
                        <div class="col-md-4">
                            <label for="total_days" class="form-label fw-medium">Total Days</label>
                            <input type="text" name="total_days" id="total_days" class="form-control" readonly value="<?php echo $leave['total_days']; ?>">
                        </div>

                        <!-- Reason -->
                        <div class="col-12">
                            <label for="reason" class="form-label fw-medium">Reason for Leave</label>
                            <textarea name="reason" id="reason" class="form-control" rows="4" required><?php echo sanitize($leave['reason']); ?></textarea>
                        </div>

                        <!-- Attachment -->
                        <div class="col-12">
                            <label for="attachment" class="form-label fw-medium">Attachment <small class="text-muted">(Optional, PDF or Image up to 5MB. Uploading a new file replaces the old one)</small></label>
                            <input type="file" name="attachment" id="attachment" class="form-control mb-2">
                            <?php if (!empty($leave['attachment'])): ?>
                                <div class="fs-7">
                                    <span class="text-muted">Current file:</span> 
                                    <a href="<?php echo $pathPrefix . 'assets/uploads/' . $leave['attachment']; ?>" target="_blank" class="text-decoration-none fw-medium"><i class="bi bi-file-earmark-arrow-down-fill me-1"></i>View Attachment</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-3">
                        <button type="submit" class="btn btn-gradient-primary px-4 py-2"><i class="bi bi-check-circle-fill me-2"></i>Update Application</button>
                        <a href="dashboard.php" class="btn btn-light px-4 py-2">Back to Dashboard</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
