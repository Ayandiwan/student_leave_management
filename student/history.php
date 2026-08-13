<?php
$pathPrefix = '../';
$activePage = 'history';
require_once __DIR__ . '/../includes/header.php';

require_role('student');

$studentId = $_SESSION['user_id'];

// Initializing filter parameters
$search = sanitize($_GET['search'] ?? '');
$leaveType = sanitize($_GET['leave_type'] ?? '');
$priority = sanitize($_GET['priority'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$fromDate = sanitize($_GET['from_date'] ?? '');
$toDate = sanitize($_GET['to_date'] ?? '');

// Building dynamic query
$conditions = ["student_id = :student_id"];
$params = [':student_id' => $studentId];

if (!empty($search)) {
    $conditions[] = "(leave_code LIKE :search OR reason LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if (!empty($leaveType)) {
    $conditions[] = "leave_type = :leave_type";
    $params[':leave_type'] = $leaveType;
}
if (!empty($priority)) {
    $conditions[] = "priority = :priority";
    $params[':priority'] = $priority;
}
if (!empty($status)) {
    $conditions[] = "final_status = :status";
    $params[':status'] = $status;
}
if (!empty($fromDate)) {
    $conditions[] = "from_date >= :from_date";
    $params[':from_date'] = $fromDate;
}
if (!empty($toDate)) {
    $conditions[] = "to_date <= :to_date";
    $params[':to_date'] = $toDate;
}

$whereClause = implode(" AND ", $conditions);

// Counting records for Pagination
$countQuery = "SELECT COUNT(*) FROM leave_requests WHERE $whereClause";
$pagination = get_pagination_data($pdo, $countQuery, $params, 8); // 8 records per page

// Fetch records with limits
$dataQuery = "SELECT * FROM leave_requests WHERE $whereClause ORDER BY id DESC LIMIT :limit OFFSET :offset";

// PDO bind limit/offset manually because PDO can format them as strings if passed in array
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
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="fw-bold"><i class="bi bi-clock-history text-indigo-500 me-2"></i>My Leave History</h2>
                <p class="text-muted mb-0">Search and filter your past leave applications</p>
            </div>
            <a href="apply.php" class="btn btn-gradient-primary py-2.5 px-4"><i class="bi bi-plus-circle-fill me-2"></i>Apply New Leave</a>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="history.php" class="row g-3">
            <!-- Search ID / Reason -->
            <div class="col-md-4">
                <label for="search" class="form-label fs-7 fw-medium text-muted">Search Leave Code / Reason</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="search" class="form-control border-start-0" placeholder="e.g. LEAVE-2026-0001" value="<?php echo sanitize($search); ?>">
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
                <label for="status" class="form-label fs-7 fw-medium text-muted">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Pending" <?php echo ($status === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="Approved" <?php echo ($status === 'Approved') ? 'selected' : ''; ?>>Approved</option>
                    <option value="Rejected" <?php echo ($status === 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                    <option value="Cancelled" <?php echo ($status === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>

            <!-- Date range from -->
            <div class="col-md-2 col-sm-6">
                <label for="from_date" class="form-label fs-7 fw-medium text-muted">From Date</label>
                <input type="date" name="from_date" id="from_date" class="form-control" value="<?php echo sanitize($fromDate); ?>">
            </div>

            <!-- Date range to -->
            <div class="col-md-2 col-sm-6">
                <label for="to_date" class="form-label fs-7 fw-medium text-muted">To Date</label>
                <input type="date" name="to_date" id="to_date" class="form-control" value="<?php echo sanitize($toDate); ?>">
            </div>

            <!-- Buttons -->
            <div class="col-md-2.4 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary px-4 py-2 w-100"><i class="bi bi-filter me-1"></i>Filter</button>
                <a href="history.php" class="btn btn-light px-4 py-2 w-100">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table Roster -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Leave ID</th>
                        <th>Leave Type</th>
                        <th>From - To Date</th>
                        <th>Total Days</th>
                        <th>Priority</th>
                        <th>Counselor Remark</th>
                        <th>Admin Remark</th>
                        <th>Final Status</th>
                        <th>Timeline</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($leaves)): ?>
                        <?php foreach ($leaves as $request): ?>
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
                                    <small class="text-muted d-inline-block text-truncate" style="max-width: 150px;" title="<?php echo sanitize($request['counselor_remark'] ?? ''); ?>">
                                        <?php echo !empty($request['counselor_remark']) ? sanitize($request['counselor_remark']) : 'No remarks'; ?>
                                    </small>
                                </td>
                                <td>
                                    <small class="text-muted d-inline-block text-truncate" style="max-width: 150px;" title="<?php echo sanitize($request['admin_remark'] ?? ''); ?>">
                                        <?php echo !empty($request['admin_remark']) ? sanitize($request['admin_remark']) : 'No remarks'; ?>
                                    </small>
                                </td>
                                <td>
                                    <?php 
                                    $fStatus = $request['final_status'];
                                    $badge = ($fStatus === 'Approved') ? 'bg-success-subtle text-success border border-success' : (($fStatus === 'Rejected') ? 'bg-danger-subtle text-danger border border-danger' : 'bg-warning-subtle text-warning-emphasis border border-warning');
                                    if ($fStatus === 'Cancelled') $badge = 'bg-secondary-subtle text-secondary border border-secondary';
                                    echo "<span class='badge $badge px-3 py-2'>$fStatus</span>";
                                    ?>
                                </td>
                                <td>
                                    <a href="timeline.php?id=<?php echo $request['id']; ?>" class="btn btn-sm btn-outline-primary" title="View Process Timeline"><i class="bi bi-clock-history"></i> Track</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-clipboard2-x fs-1 d-block mb-2"></i>
                                <span>No leave applications matched the query.</span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Render pagination HTML -->
        <div class="mt-4">
            <?php render_pagination($pagination['page'], $pagination['total_pages'], $_GET); ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
