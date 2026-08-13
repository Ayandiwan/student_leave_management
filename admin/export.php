<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

check_login();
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

if ($reportPreset === 'daily') {
    $conditions[] = "DATE(lr.created_at) = CURDATE()";
} elseif ($reportPreset === 'weekly') {
    $conditions[] = "lr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($reportPreset === 'monthly') {
    $conditions[] = "lr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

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

// Fetch data
$dataQuery = "SELECT lr.leave_code, s.name as student_name, s.student_id as student_code, s.department, s.semester, lr.leave_type, lr.from_date, lr.to_date, lr.total_days, lr.priority, lr.final_status, lr.created_at 
    FROM leave_requests lr 
    JOIN students s ON lr.student_id = s.id 
    WHERE $whereClause 
    ORDER BY lr.id DESC";

$stmt = $pdo->prepare($dataQuery);
$stmt->execute($params);
$leaves = $stmt->fetchAll();

// Set Headers to Force CSV Download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=leave_report_' . date('Ymd_His') . '.csv');

// Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Output the column headings
fputcsv($output, [
    'Leave ID', 
    'Student Name', 
    'Student ID', 
    'Department', 
    'Semester', 
    'Leave Type', 
    'From Date', 
    'To Date', 
    'Total Days', 
    'Priority', 
    'Final Status', 
    'Applied Date'
]);

// Loop over rows and output them
if (!empty($leaves)) {
    foreach ($leaves as $row) {
        fputcsv($output, [
            $row['leave_code'],
            $row['student_name'],
            $row['student_code'],
            $row['department'],
            $row['semester'],
            $row['leave_type'],
            $row['from_date'],
            $row['to_date'],
            $row['total_days'],
            $row['priority'],
            $row['final_status'],
            $row['created_at']
        ]);
    }
}

// Log Export Activity
log_activity($pdo, $_SESSION['user_id'], 'admin', 'Export Report', 'Exported leave reports to CSV/Excel format.');

fclose($output);
exit;
?>
