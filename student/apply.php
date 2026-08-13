<?php
$pathPrefix = '../';
$activePage = 'apply';
require_once __DIR__ . '/../includes/header.php';

require_role('student');

$studentId = $_SESSION['user_id'];
$studentDept = $_SESSION['department'];
$studentName = $_SESSION['name'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leaveType = sanitize($_POST['leave_type'] ?? '');
    $priority = sanitize($_POST['priority'] ?? 'Normal');
    $fromDate = sanitize($_POST['from_date'] ?? '');
    $toDate = sanitize($_POST['to_date'] ?? '');
    $totalDays = (int)($_POST['total_days'] ?? 0);
    $reason = sanitize($_POST['reason'] ?? '');
    $attachmentName = null;

    // Server-side validation
    if (empty($leaveType) || empty($fromDate) || empty($toDate) || empty($reason)) {
        $error = "All mandatory fields are required.";
    } elseif ($totalDays <= 0) {
        $error = "Invalid date range. Total days must be greater than 0.";
    } else {
        // Handle attachment file upload if provided
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = upload_file($_FILES['attachment'], 'uploads/');
            if ($uploadResult['status']) {
                $attachmentName = $uploadResult['fileName'];
            } else {
                $error = $uploadResult['message'];
            }
        }

        if (empty($error)) {
            try {
                // Begin Transaction to maintain ACID properties across multiple tables
                $pdo->beginTransaction();

                // 1. Generate unique leave code
                $leaveCode = generate_leave_code($pdo);

                // 2. Insert into leave_requests
                $stmt = $pdo->prepare("INSERT INTO leave_requests 
                    (leave_code, student_id, leave_type, priority, from_date, to_date, total_days, reason, attachment, counselor_status, admin_status, final_status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Pending', 'Pending')");
                
                $stmt->execute([
                    $leaveCode,
                    $studentId,
                    $leaveType,
                    $priority,
                    $fromDate,
                    $toDate,
                    $totalDays,
                    $reason,
                    $attachmentName
                ]);
                
                $leaveId = $pdo->lastInsertId();

                // 3. Log into leave_history
                log_leave_history($pdo, $leaveId, $studentId, 'student', 'Leave Applied', "Leave code: $leaveCode, Priority: $priority, Total Days: $totalDays");

                // 4. Log in Audit logs
                log_activity($pdo, $studentId, 'student', 'Apply Leave', "Applied for leave: $leaveCode ($leaveType). Priority: $priority.");

                // 5. Notify Department Counselors
                $counselorStmt = $pdo->prepare("SELECT id FROM counselors WHERE department = ? AND status = 'Active'");
                $counselorStmt->execute([$studentDept]);
                $counselors = $counselorStmt->fetchAll();

                $notifMsg = "New leave request ($leaveCode) from $studentName. Priority: $priority.";
                foreach ($counselors as $counselor) {
                    create_notification($pdo, $counselor['id'], 'counselor', $notifMsg);
                }

                // 6. Notify Admins if Urgent
                if ($priority === 'Urgent') {
                    $adminStmt = $pdo->query("SELECT id FROM admins");
                    $admins = $adminStmt->fetchAll();
                    $urgentMsg = "URGENT leave request pending review: $leaveCode from student $studentName ($studentDept).";
                    foreach ($admins as $admin) {
                        create_notification($pdo, $admin['id'], 'admin', $urgentMsg);
                    }
                }

                // Commit Transaction
                $pdo->commit();

                // Notify self
                create_notification($pdo, $studentId, 'student', "Your leave request $leaveCode has been submitted successfully.");

                $_SESSION['success_message'] = "Leave application submitted successfully! Leave Code: " . $leaveCode;
                header("Location: dashboard.php");
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Failed to submit leave request: " . $e->getMessage();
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
                    <i class="bi bi-pencil-square text-primary fs-3 me-2"></i>
                    <h3 class="fw-bold mb-0">Apply For Leave</h3>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="apply.php" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <!-- Leave Type -->
                        <div class="col-md-6">
                            <label for="leave_type" class="form-label fw-medium">Leave Type <span class="text-danger">*</span></label>
                            <select name="leave_type" id="leave_type" class="form-select" required>
                                <option value="" disabled selected>Select Leave Type</option>
                                <option value="Sick Leave">Sick Leave</option>
                                <option value="Medical Leave">Medical Leave</option>
                                <option value="Casual Leave">Casual Leave</option>
                                <option value="Emergency Leave">Emergency Leave</option>
                                <option value="Sports Leave">Sports Leave</option>
                                <option value="Festival Leave">Festival Leave</option>
                                <option value="Family Function">Family Function</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <!-- Priority -->
                        <div class="col-md-6">
                            <label for="priority" class="form-label fw-medium">Priority <span class="text-danger">*</span></label>
                            <select name="priority" id="priority" class="form-select" required>
                                <option value="Normal">Normal</option>
                                <option value="Urgent">Urgent (Triggers instant counselor & admin alerts)</option>
                            </select>
                        </div>

                        <!-- From Date -->
                        <div class="col-md-4">
                            <label for="from_date" class="form-label fw-medium">From Date <span class="text-danger">*</span></label>
                            <input type="date" name="from_date" id="from_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <!-- To Date -->
                        <div class="col-md-4">
                            <label for="to_date" class="form-label fw-medium">To Date <span class="text-danger">*</span></label>
                            <input type="date" name="to_date" id="to_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <!-- Total Days (Auto-calculated) -->
                        <div class="col-md-4">
                            <label for="total_days" class="form-label fw-medium">Total Days</label>
                            <input type="text" name="total_days" id="total_days" class="form-control" readonly placeholder="Auto Calculated">
                        </div>

                        <!-- Reason -->
                        <div class="col-12">
                            <label for="reason" class="form-label fw-medium">Reason for Leave <span class="text-danger">*</span></label>
                            <textarea name="reason" id="reason" class="form-control" rows="4" placeholder="Explain your reason for requesting leave..." required></textarea>
                        </div>

                        <!-- Attachment (Optional) -->
                        <div class="col-12">
                            <label for="attachment" class="form-label fw-medium">Attachment <small class="text-muted">(Optional: Medical Certificate / Invitation, PDF or Image up to 5MB)</small></label>
                            <input type="file" name="attachment" id="attachment" class="form-control">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-3">
                        <button type="submit" class="btn btn-gradient-primary px-4 py-2"><i class="bi bi-send-fill me-2"></i>Submit Application</button>
                        <a href="dashboard.php" class="btn btn-light px-4 py-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
