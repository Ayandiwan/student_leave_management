<?php
$pathPrefix = '../';
$activePage = 'history';
require_once __DIR__ . '/../includes/header.php';

require_role('counselor');

$counselorId = $_SESSION['user_id'];
$counselorDept = $_SESSION['department'];

// Filter parameters
$search = sanitize($_GET['search'] ?? '');
$leaveType = sanitize($_GET['leave_type'] ?? '');
$priority = sanitize($_GET['priority'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$fromDate = sanitize($_GET['from_date'] ?? '');
$toDate = sanitize($_GET['to_date'] ?? '');

// Base conditions
$conditions = [
    "s.department = :department",
    "lr.counselor_status != 'Pending'"
];
$params = [':department' => $counselorDept];

if (!empty($search)) {
    $conditions[] = "(s.name LIKE :search OR s.student_id LIKE :search OR lr.leave_code LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if (!empty($leaveType)) {
    $conditions[] = "lr.leave_type = :leave_type";
    $params[':leave_type'] = $leaveType;
}
if (!empty($priority)) {
    $conditions[] = "lr.priority = :priority";
    $params[':priority'] = $priority;
}
if (!empty($status)) {
    $conditions[] = "lr.counselor_status = :status";
    $params[':status'] = $status;
}
if (!empty($fromDate)) {
    $conditions[] = "lr.from_date >= :from_date";
    $params[':from_date'] = $fromDate;
}
if (!empty($toDate)) {
    $conditions[] = "lr.to_date <= :to_date";
    $params[':to_date'] = $toDate;
}

$whereClause = implode(" AND ", $conditions);

// Count Query
$countQuery = "SELECT COUNT(*) FROM leave_requests lr JOIN students s ON lr.student_id = s.id WHERE $whereClause";
$pagination = get_pagination_data($pdo, $countQuery, $params, 10);

// Data Query
$dataQuery = "SELECT lr.*, s.name as student_name, s.student_id as student_code, s.semester 
    FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE $whereClause 
    ORDER BY lr.counselor_action_at DESC 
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
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold"><i class="bi bi-check2-circle text-success me-2"></i>Decision & Approval History</h2>
            <p class="text-muted">History of leave request decisions taken by counselors in <b><?php echo sanitize($counselorDept); ?></b></p>
        </div>
    </div>

    <!-- Filters -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="history.php" class="row g-3">
            <!-- Search -->
            <div class="col-md-3">
                <label for="search" class="form-label fs-7 fw-medium text-muted">Search Student Name / ID / Leave ID</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="search" class="form-control border-start-0" placeholder="e.g. John or STU1001" value="<?php echo sanitize($search); ?>">
                </div>
            </div>

            <!-- Leave Type -->
            <div class="col-md-2">
                <label for="leave_type" class="form-label fs-7 fw-medium text-muted">Leave Type</label>
                <select name="leave_type" id="leave_type" class="form-select">
                    <option value="">All Types</option>
                    <option value="Sick Leave" <?php echo ($leaveType === 'Sick Leave') ? 'selected' : ''; ?>>Sick Leave</option>
                    <option value="Medical Leave" <?php echo ($leaveType === 'Medical Leave') ? 'selected' : ''; ?>>Medical Leave</option>
                    <option value="Casual Leave" <?php echo ($leaveType === 'Casual Leave') ? 'selected' : ''; ?>>Casual Leave</option>
                    <option value="Emergency Leave" <?php echo ($leaveType === 'Emergency Leave') ? 'selected' : ''; ?>>Emergency Leave</option>
                    <option value="Sports Leave" <?php echo ($leaveType === 'Sports Leave') ? 'selected' : ''; ?>>Sports Leave</option>
                    <option value="Festival Leave" <?php echo ($leaveType === 'Festival Leave') ? 'selected' : ''; ?>>Festival Leave</option>
                    <option value="Family Function" <?php echo ($leaveType === 'Family Function') ? 'selected' : ''; ?>>Family Function</option>
                    <option value="Other" <?php echo ($leaveType === 'Other') ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>

            <!-- Priority -->
            <div class="col-md-2">
                <label for="priority" class="form-label fs-7 fw-medium text-muted">Priority</label>
                <select name="priority" id="priority" class="form-select">
                    <option value="">All Priorities</option>
                    <option value="Normal" <?php echo ($priority === 'Normal') ? 'selected' : ''; ?>>Normal</option>
                    <option value="Urgent" <?php echo ($priority === 'Urgent') ? 'selected' : ''; ?>>Urgent</option>
                </select>
            </div>

            <!-- Status -->
            <div class="col-md-2">
                <label for="status" class="form-label fs-7 fw-medium text-muted">Decision</label>
                <select name="status" id="status" class="form-select">
                    <option value="">All Decisions</option>
                    <option value="Approved" <?php echo ($status === 'Approved') ? 'selected' : ''; ?>>Approved</option>
                    <option value="Rejected" <?php echo ($status === 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                    <option value="Cancelled" <?php echo ($status === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>

            <!-- Dates -->
            <div class="col-md-1.5 col-sm-6">
                <label for="from_date" class="form-label fs-7 fw-medium text-muted">From Date</label>
                <input type="date" name="from_date" id="from_date" class="form-control" value="<?php echo sanitize($fromDate); ?>">
            </div>
            <div class="col-md-1.5 col-sm-6">
                <label for="to_date" class="form-label fs-7 fw-medium text-muted">To Date</label>
                <input type="date" name="to_date" id="to_date" class="form-control" value="<?php echo sanitize($toDate); ?>">
            </div>

            <!-- Submit -->
            <div class="col-md-2 d-flex align-items-end gap-2 ms-auto">
                <button type="submit" class="btn btn-primary px-3 py-2 w-100"><i class="bi bi-filter me-1"></i>Filter</button>
                <a href="history.php" class="btn btn-light px-3 py-2 w-100">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Leave ID</th>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Leave Type</th>
                        <th>Duration</th>
                        <th>Priority</th>
                        <th>Your Remark</th>
                        <th>Decision Date</th>
                        <th>Decision Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($leaves)): ?>
                        <?php foreach ($leaves as $req): ?>
                            <tr>
                                <td class="fw-bold"><?php echo sanitize($req['leave_code']); ?></td>
                                <td><?php echo sanitize($req['student_name']); ?></td>
                                <td><span class="badge bg-light text-dark border"><?php echo sanitize($req['student_code']); ?></span></td>
                                <td><?php echo sanitize($req['leave_type']); ?></td>
                                <td>
                                    <small class="text-muted d-block"><?php echo date('d M Y', strtotime($req['from_date'])); ?> to <?php echo date('d M Y', strtotime($req['to_date'])); ?></small>
                                    <span class="fw-medium text-indigo-500 fs-7"><?php echo $req['total_days']; ?> Day(s)</span>
                                </td>
                                <td>
                                    <?php if ($req['priority'] === 'Urgent'): ?>
                                        <span class="badge badge-urgent">Urgent</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted d-inline-block text-truncate" style="max-width: 180px;" title="<?php echo sanitize($req['counselor_remark'] ?? ''); ?>">
                                        <?php echo !empty($req['counselor_remark']) ? sanitize($req['counselor_remark']) : 'No remarks'; ?>
                                    </small>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo !empty($req['counselor_action_at']) ? date('d M Y, h:i A', strtotime($req['counselor_action_at'])) : 'N/A'; ?></small>
                                </td>
                                <td>
                                    <?php 
                                    $cStatus = $req['counselor_status'];
                                    $badge = ($cStatus === 'Approved') ? 'bg-success-subtle text-success border border-success' : (($cStatus === 'Rejected') ? 'bg-danger-subtle text-danger border border-danger' : 'bg-secondary-subtle text-secondary border border-secondary');
                                    echo "<span class='badge $badge px-3 py-2'>$cStatus</span>";
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-clock-history fs-1 d-block mb-2"></i>
                                <span>No approval history found.</span>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
