<?php
$pathPrefix = '../';
$activePage = 'reports';
require_once __DIR__ . '/../includes/header.php';

require_role('admin');

// Filter parameters
$reportPreset = sanitize($_GET['preset'] ?? '');
$department = sanitize($_GET['department'] ?? '');
$leaveType = sanitize($_GET['leave_type'] ?? '');
$priority = sanitize($_GET['priority'] ?? '');
$studentCode = sanitize($_GET['student_code'] ?? '');
$fromDate = sanitize($_GET['from_date'] ?? '');
$toDate = sanitize($_GET['to_date'] ?? '');

// Building query
$conditions = ["1=1"];
$params = [];

// Apply Presets
if ($reportPreset === 'daily') {
    $conditions[] = "DATE(lr.created_at) = CURDATE()";
} elseif ($reportPreset === 'weekly') {
    $conditions[] = "lr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($reportPreset === 'monthly') {
    $conditions[] = "lr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

// Apply Filters
if (!empty($department)) {
    $conditions[] = "s.department = :department";
    $params[':department'] = $department;
}
if (!empty($leaveType)) {
    $conditions[] = "lr.leave_type = :leave_type";
    $params[':leave_type'] = $leaveType;
}
if (!empty($priority)) {
    $conditions[] = "lr.priority = :priority";
    $params[':priority'] = $priority;
}
if (!empty($studentCode)) {
    $conditions[] = "s.student_id = :student_code";
    $params[':student_code'] = $studentCode;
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

// Count for pagination
$countQuery = "SELECT COUNT(*) FROM leave_requests lr JOIN students s ON lr.student_id = s.id WHERE $whereClause";
$pagination = get_pagination_data($pdo, $countQuery, $params, 10);

// Fetch data
$dataQuery = "SELECT lr.*, s.name as student_name, s.student_id as student_code, s.department, s.semester 
    FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE $whereClause 
    ORDER BY lr.id DESC 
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

<div class="container-fluid py-2 animate-fade-in print-container">
    <!-- Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="fw-bold"><i class="bi bi-file-earmark-bar-graph text-indigo-500 me-2"></i>Leave Reports Engine</h2>
                <p class="text-muted mb-0">Generate, print, and export leave request reports across semesters</p>
            </div>
            
            <?php if (!empty($leaves)): ?>
                <div class="d-flex gap-2">
                    <!-- Export excel link passing query -->
                    <a href="export.php?<?php echo http_build_query($_GET); ?>" class="btn btn-success"><i class="bi bi-file-earmark-excel-fill me-1"></i>Export Excel (CSV)</a>
                    <button onclick="window.print()" class="btn btn-light"><i class="bi bi-printer-fill me-1"></i>Print PDF Report</button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Print Title Header -->
    <div class="d-none d-print-block text-center mb-4">
        <h2>Smart Student Leave System - Leave Audit Report</h2>
        <p>Report Date: <?php echo date('d M Y, h:i A'); ?> | Target Filters: <?php echo !empty($reportPreset) ? 'Preset: ' . ucfirst($reportPreset) : 'Custom Filters'; ?></p>
        <hr>
    </div>

    <!-- Preset quick filters -->
    <div class="row g-3 mb-4 d-print-none">
        <div class="col-md-4">
            <a href="reports.php?preset=daily" class="card card-stats p-3 text-center text-decoration-none h-100 <?php echo ($reportPreset === 'daily') ? 'border-primary bg-primary-subtle' : ''; ?>">
                <h6 class="fw-bold mb-1"><i class="bi bi-calendar-day me-1"></i>Daily Preset</h6>
                <span class="fs-7 text-muted">Show leaves submitted today</span>
            </a>
        </div>
        <div class="col-md-4">
            <a href="reports.php?preset=weekly" class="card card-stats p-3 text-center text-decoration-none h-100 <?php echo ($reportPreset === 'weekly') ? 'border-primary bg-primary-subtle' : ''; ?>">
                <h6 class="fw-bold mb-1"><i class="bi bi-calendar-week me-1"></i>Weekly Preset</h6>
                <span class="fs-7 text-muted">Show leaves from last 7 days</span>
            </a>
        </div>
        <div class="col-md-4">
            <a href="reports.php?preset=monthly" class="card card-stats p-3 text-center text-decoration-none h-100 <?php echo ($reportPreset === 'monthly') ? 'border-primary bg-primary-subtle' : ''; ?>">
                <h6 class="fw-bold mb-1"><i class="bi bi-calendar-month me-1"></i>Monthly Preset</h6>
                <span class="fs-7 text-muted">Show leaves from last 30 days</span>
            </a>
        </div>
    </div>

    <!-- Detailed custom filter panel -->
    <div class="card glass-card p-4 mb-4 d-print-none">
        <form method="GET" action="reports.php" class="row g-3">
            <!-- Reset preset if customizing -->
            <input type="hidden" name="preset" value="">
            
            <div class="col-md-3">
                <label for="student_code" class="form-label fs-7 fw-medium text-muted">Student ID</label>
                <input type="text" name="student_code" id="student_code" class="form-control" placeholder="e.g. STU1001" value="<?php echo sanitize($studentCode); ?>">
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

            <div class="col-md-3">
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

            <div class="col-md-3">
                <label for="priority" class="form-label fs-7 fw-medium text-muted">Priority</label>
                <select name="priority" id="priority" class="form-select">
                    <option value="">All Priorities</option>
                    <option value="Normal" <?php echo ($priority === 'Normal') ? 'selected' : ''; ?>>Normal</option>
                    <option value="Urgent" <?php echo ($priority === 'Urgent') ? 'selected' : ''; ?>>Urgent</option>
                </select>
            </div>

            <div class="col-md-3 col-sm-6">
                <label for="from_date" class="form-label fs-7 fw-medium text-muted">From Date Range</label>
                <input type="date" name="from_date" id="from_date" class="form-control" value="<?php echo sanitize($fromDate); ?>">
            </div>

            <div class="col-md-3 col-sm-6">
                <label for="to_date" class="form-label fs-7 fw-medium text-muted">To Date Range</label>
                <input type="date" name="to_date" id="to_date" class="form-control" value="<?php echo sanitize($toDate); ?>">
            </div>

            <div class="col-md-3 d-flex align-items-end gap-2 ms-auto">
                <button type="submit" class="btn btn-primary px-3 py-2 w-100"><i class="bi bi-filter me-1"></i>Apply Filters</button>
                <a href="reports.php" class="btn btn-light px-3 py-2 w-100">Reset</a>
            </div>
        </form>
    </div>

    <!-- Data Table Roster -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Leave ID</th>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th>Duration Dates</th>
                        <th>Days</th>
                        <th>Priority</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($leaves)): ?>
                        <?php foreach ($leaves as $req): ?>
                            <tr>
                                <td class="fw-bold"><?php echo sanitize($req['leave_code']); ?></td>
                                <td><?php echo sanitize($req['student_name']); ?></td>
                                <td><span class="badge bg-light text-dark border"><?php echo sanitize($req['student_code']); ?></span></td>
                                <td><?php echo sanitize($req['department']); ?></td>
                                <td><?php echo sanitize($req['leave_type']); ?></td>
                                <td>
                                    <small class="text-muted d-block"><?php echo date('d M Y', strtotime($req['from_date'])); ?> to <?php echo date('d M Y', strtotime($req['to_date'])); ?></small>
                                </td>
                                <td><?php echo $req['total_days']; ?> Day(s)</td>
                                <td>
                                    <?php if ($req['priority'] === 'Urgent'): ?>
                                        <span class="badge badge-urgent">Urgent</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $fStatus = $req['final_status'];
                                    $badge = ($fStatus === 'Approved') ? 'bg-success-subtle text-success border border-success' : (($fStatus === 'Rejected') ? 'bg-danger-subtle text-danger border border-danger' : 'bg-warning-subtle text-warning-emphasis border border-warning');
                                    if ($fStatus === 'Cancelled') $badge = 'bg-secondary-subtle text-secondary border border-secondary';
                                    echo "<span class='badge $badge px-3 py-1.5'>$fStatus</span>";
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-clipboard2-x fs-1 d-block mb-2"></i>
                                <span>No reports found for the given criteria.</span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-4 d-print-none">
            <?php render_pagination($pagination['page'], $pagination['total_pages'], $_GET); ?>
        </div>
    </div>
</div>

<style>
@media print {
    .sidebar, .top-navbar, .d-print-none, #themeToggle, .dropdown {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .glass-card {
        background: white !important;
        border: none !important;
        box-shadow: none !important;
        backdrop-filter: none !important;
    }
    table {
        font-size: 11px;
    }
    .print-container {
        padding: 0 !important;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
