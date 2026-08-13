<?php
$pathPrefix = '../';
$activePage = 'review';
require_once __DIR__ . '/../includes/header.php';

require_role('admin');

$adminId = $_SESSION['user_id'];
$adminName = $_SESSION['name'];

$leaveId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($leaveId > 0) {
    // ---- PROCESS A SPECIFIC LEAVE REVIEW ----
    $stmt = $pdo->prepare("SELECT lr.*, s.name as student_name, s.student_id as student_code, s.email as student_email, s.mobile as student_mobile, s.department, s.semester, s.profile_photo as student_photo, c.name as counselor_name 
        FROM leave_requests lr 
        JOIN students s ON lr.student_id = s.id 
        LEFT JOIN counselors c ON lr.counselor_id = c.id 
        WHERE lr.id = ? AND lr.counselor_status = 'Approved' AND lr.final_status = 'Pending'");
    $stmt->execute([$leaveId]);
    $leave = $stmt->fetch();

    if (!$leave) {
        $_SESSION['error_message'] = "Leave request not found or already finalized.";
        header("Location: review.php");
        exit;
    }

    $error = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $remarks = sanitize($_POST['remarks'] ?? '');

        if ($action !== 'approve' && $action !== 'reject') {
            $error = "Invalid decision action.";
        } else {
            try {
                $pdo->beginTransaction();
                
                $finalStatus = ($action === 'approve') ? 'Approved' : 'Rejected';
                
                // Update leave request
                $updateStmt = $pdo->prepare("UPDATE leave_requests 
                    SET admin_status = ?, admin_remark = ?, admin_id = ?, admin_action_at = NOW(), final_status = ? 
                    WHERE id = ?");
                $updateStmt->execute([$finalStatus, $remarks, $adminId, $finalStatus, $leaveId]);

                // Log history
                $histAction = ($action === 'approve') ? 'Approved by Admin' : 'Rejected by Admin';
                log_leave_history($pdo, $leaveId, $adminId, 'admin', $histAction, $remarks);

                // Audit Log
                log_activity($pdo, $adminId, 'admin', $histAction, "Finalized leave request: " . $leave['leave_code'] . " as $finalStatus.");

                // Notify Student
                $notifMsg = "Your leave request " . $leave['leave_code'] . " has been final $finalStatus by the Administrator. Remarks: " . $remarks;
                create_notification($pdo, $leave['student_id'], 'student', $notifMsg);

                $pdo->commit();
                
                $_SESSION['success_message'] = "Leave application " . $leave['leave_code'] . " has been successfully $finalStatus.";
                header("Location: review.php");
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Action failed: " . $e->getMessage();
            }
        }
    }

    $studentAvatar = !empty($leave['student_photo']) ? $pathPrefix . 'assets/uploads/' . $leave['student_photo'] : $pathPrefix . 'assets/images/default-avatar.png';
    ?>
    <div class="container-fluid py-2 animate-fade-in">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="fw-bold">Final Approval Review</h2>
                <p class="text-muted">Review counselor-approved application code: <b><?php echo sanitize($leave['leave_code']); ?></b></p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm glass-card mb-4"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Student Detail -->
            <div class="col-lg-4">
                <div class="card glass-card p-4 text-center h-100">
                    <h5 class="fw-bold mb-4">Student Profile</h5>
                    <img src="<?php echo $studentAvatar; ?>" alt="Avatar" class="profile-pic mx-auto mb-3" style="width: 110px; height: 110px;">
                    <h4 class="fw-bold mb-1"><?php echo sanitize($leave['student_name']); ?></h4>
                    <p class="text-muted mb-2"><?php echo sanitize($leave['student_code']); ?></p>
                    <span class="badge bg-indigo-100 text-indigo-800 px-3 py-2 rounded-pill mb-3"><?php echo sanitize($leave['department']); ?></span>
                    <div class="text-start border-top pt-3 fs-7">
                        <div class="mb-2"><strong>Semester:</strong> <?php echo sanitize($leave['semester']); ?></div>
                        <div class="mb-2"><strong>Email:</strong> <?php echo sanitize($leave['student_email']); ?></div>
                        <div class="mb-0"><strong>Mobile:</strong> <?php echo sanitize($leave['student_mobile']); ?></div>
                    </div>
                </div>
            </div>

            <!-- Leave & Counselor recommendation -->
            <div class="col-lg-8">
                <div class="card glass-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Leave Application Details</h5>
                        <?php if ($leave['priority'] === 'Urgent'): ?>
                            <span class="badge badge-urgent">Urgent Priority</span>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <small class="text-muted d-block">Leave Type</small>
                            <span class="fw-semibold fs-5"><?php echo sanitize($leave['leave_type']); ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">Requested Dates & Duration</small>
                            <span class="fw-semibold text-indigo-500 fs-5"><?php echo $leave['total_days']; ?> Day(s)</span>
                            <small class="text-muted d-block"><?php echo date('d M Y', strtotime($leave['from_date'])); ?> to <?php echo date('d M Y', strtotime($leave['to_date'])); ?></small>
                        </div>
                        <div class="col-12">
                            <small class="text-muted d-block">Reason for Leave</small>
                            <div class="bg-light text-dark-emphasis p-3 rounded mt-1 border fs-7">
                                <?php echo nl2br(sanitize($leave['reason'])); ?>
                            </div>
                        </div>

                        <!-- Counselor Remarks (MUST SHOW) -->
                        <div class="col-12 border-top pt-3">
                            <h6 class="fw-bold text-success"><i class="bi bi-shield-check me-1"></i>Counselor Recommendation</h6>
                            <div class="bg-success-subtle border border-success-subtle p-3 rounded mt-1 fs-7">
                                <div><strong>Approved by Counselor:</strong> <?php echo sanitize($leave['counselor_name'] ?? 'Assigned Counselor'); ?></div>
                                <div class="mt-1"><strong>Counselor Remarks:</strong> "<?php echo sanitize($leave['counselor_remark']); ?>"</div>
                                <small class="text-muted mt-2 d-block">Recommendation Action time: <?php echo date('d M Y, h:i A', strtotime($leave['counselor_action_at'])); ?></small>
                            </div>
                        </div>

                        <?php if (!empty($leave['attachment'])): ?>
                            <div class="col-12">
                                <small class="text-muted d-block">Attachment Certificate</small>
                                <a href="<?php echo $pathPrefix . 'assets/uploads/' . $leave['attachment']; ?>" target="_blank" class="btn btn-sm btn-outline-indigo mt-2">
                                    <i class="bi bi-file-earmark-arrow-down-fill me-1"></i>View Attachment Document
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Final Action Form -->
                    <form action="review.php?id=<?php echo $leaveId; ?>" method="POST" class="border-top pt-3">
                        <div class="mb-3">
                            <label for="remarks" class="form-label fw-bold">Admin Remarks <span class="text-danger">*</span></label>
                            <textarea name="remarks" id="remarks" class="form-control" rows="3" placeholder="Enter remarks for final decision..." required></textarea>
                        </div>
                        <div class="d-flex gap-3">
                            <button type="submit" name="action" value="approve" class="btn btn-success px-4 py-2" onclick="return confirm('Confirm Final Approval?');"><i class="bi bi-check-circle me-1"></i> Final Approve</button>
                            <button type="submit" name="action" value="reject" class="btn btn-danger px-4 py-2" onclick="return confirm('Confirm Final Rejection?');"><i class="bi bi-x-circle me-1"></i> Final Reject</button>
                            <a href="review.php" class="btn btn-light px-4 py-2">Back</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php
} else {
    // ---- DISPLAY LIST OF ALL PENDING REVIEWS ----
    $search = sanitize($_GET['search'] ?? '');
    $department = sanitize($_GET['department'] ?? '');

    $conditions = [
        "lr.counselor_status = 'Approved'",
        "lr.admin_status = 'Pending'",
        "lr.final_status = 'Pending'"
    ];
    $params = [];

    if (!empty($search)) {
        $conditions[] = "(s.name LIKE :search OR s.student_id LIKE :search OR lr.leave_code LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    if (!empty($department)) {
        $conditions[] = "s.department = :department";
        $params[':department'] = $department;
    }

    $whereClause = implode(" AND ", $conditions);

    // Count
    $countQuery = "SELECT COUNT(*) FROM leave_requests lr JOIN students s ON lr.student_id = s.id WHERE $whereClause";
    $pagination = get_pagination_data($pdo, $countQuery, $params, 10);

    // Fetch
    $dataQuery = "SELECT lr.*, s.name as student_name, s.student_id as student_code, s.department 
        FROM leave_requests lr 
        JOIN students s ON lr.student_id = s.id 
        WHERE $whereClause 
        ORDER BY lr.priority DESC, lr.id DESC 
        LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($dataQuery);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
    $stmt->execute();
    $leaves = $stmt->fetchAll();
    ?>
    <div class="container-fluid py-2 animate-fade-in">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="fw-bold"><i class="bi bi-shield-check text-warning me-2"></i>Awaiting Final Approval</h2>
                <p class="text-muted">Review leave requests that have been pre-approved and recommended by department counselors.</p>
            </div>
        </div>

        <!-- Filter Form -->
        <div class="card glass-card p-4 mb-4">
            <form method="GET" action="review.php" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label fs-7 fw-medium text-muted">Search Student Name / ID / Leave ID</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" id="search" class="form-control border-start-0" placeholder="e.g. John or STU1001" value="<?php echo sanitize($search); ?>">
                    </div>
                </div>

                <div class="col-md-3">
                    <label for="department" class="form-label fs-7 fw-medium text-muted">Department</label>
                    <select name="department" id="department" class="form-select">
                        <option value="">All Departments</option>
                        <option value="Computer Science" <?php echo ($department === 'Computer Science') ? 'selected' : ''; ?>>Computer Science</option>
                        <option value="Information Technology" <?php echo ($department === 'Information Technology') ? 'selected' : ''; ?>>Information Technology</option>
                        <option value="Mechanical Engineering" <?php echo ($department === 'Mechanical Engineering') ? 'selected' : ''; ?>>Mechanical Engineering</option>
                        <option value="Civil Engineering" <?php echo ($department === 'Civil Engineering') ? 'selected' : ''; ?>>Civil Engineering</option>
                        <option value="Electronics & Communication" <?php echo ($department === 'Electronics & Communication') ? 'selected' : ''; ?>>Electronics & Communication</option>
                    </select>
                </div>

                <div class="col-md-3 d-flex align-items-end gap-2 ms-auto">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><i class="bi bi-filter me-1"></i>Filter</button>
                    <a href="review.php" class="btn btn-light px-4 py-2 w-100">Reset</a>
                </div>
            </form>
        </div>

        <!-- List Table -->
        <div class="card glass-card p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Leave ID</th>
                            <th>Student Name</th>
                            <th>Student ID</th>
                            <th>Department</th>
                            <th>Leave Type</th>
                            <th>Days Requested</th>
                            <th>Priority</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($leaves)): ?>
                            <?php foreach ($leaves as $req): ?>
                                <tr class="<?php echo ($req['priority'] === 'Urgent') ? 'table-danger-subtle' : ''; ?>">
                                    <td class="fw-bold"><?php echo sanitize($req['leave_code']); ?></td>
                                    <td><?php echo sanitize($req['student_name']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo sanitize($req['student_code']); ?></span></td>
                                    <td><?php echo sanitize($req['department']); ?></td>
                                    <td><?php echo sanitize($req['leave_type']); ?></td>
                                    <td><span class="fw-medium"><?php echo $req['total_days']; ?> Day(s)</span></td>
                                    <td>
                                        <?php if ($req['priority'] === 'Urgent'): ?>
                                            <span class="badge badge-urgent">Urgent</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="review.php?id=<?php echo $req['id']; ?>" class="btn btn-sm btn-warning px-3 rounded-pill text-dark-emphasis fw-semibold"><i class="bi bi-pencil-square me-1"></i>Review Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="bi bi-check2-all fs-1 d-block mb-2 text-success"></i>
                                    <span>No leave applications waiting for final approval.</span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                <?php render_pagination($pagination['page'], $pagination['total_pages'], $_GET); ?>
            </div>
        </div>
    </div>
    <?php
}
?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
