<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

check_login();
require_role('student');

$studentId = $_SESSION['user_id'];
$leaveId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $pdo->beginTransaction();

    // Fetch leave request to verify ownership and review status
    $stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE id = ? AND student_id = ?");
    $stmt->execute([$leaveId, $studentId]);
    $leave = $stmt->fetch();

    if (!$leave) {
        $_SESSION['error_message'] = "Leave application not found.";
        header("Location: dashboard.php");
        exit;
    }

    // Check review status
    if ($leave['counselor_status'] !== 'Pending') {
        $_SESSION['error_message'] = "You cannot cancel this leave request as it has already been reviewed by the counselor.";
        header("Location: dashboard.php");
        exit;
    }

    // Update status to Cancelled
    $updateStmt = $pdo->prepare("UPDATE leave_requests SET final_status = 'Cancelled', counselor_status = 'Cancelled', admin_status = 'Cancelled' WHERE id = ?");
    $updateStmt->execute([$leaveId]);

    // Log to history
    log_leave_history($pdo, $leaveId, $studentId, 'student', 'Leave Request Cancelled', "Cancelled by student.");

    // Audit Log
    log_activity($pdo, $studentId, 'student', 'Cancel Leave', "Cancelled leave request: " . $leave['leave_code']);

    $pdo->commit();
    $_SESSION['success_message'] = "Leave request " . $leave['leave_code'] . " has been successfully cancelled.";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error_message'] = "Failed to cancel leave request: " . $e->getMessage();
}

header("Location: dashboard.php");
exit;
?>
