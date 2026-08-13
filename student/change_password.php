<?php
$pathPrefix = '../';
$activePage = 'profile';
require_once __DIR__ . '/../includes/header.php';

require_role('student');

$studentId = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $error = "All password fields are required.";
    } elseif (strlen($newPassword) < 6) {
        $error = "New password must be at least 6 characters long.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "New passwords do not match.";
    } else {
        try {
            // Fetch password hash
            $stmt = $pdo->prepare("SELECT password FROM students WHERE id = ?");
            $stmt->execute([$studentId]);
            $hash = $stmt->fetchColumn();

            if ($hash && password_verify($currentPassword, $hash)) {
                // Update
                $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                $updateStmt = $pdo->prepare("UPDATE students SET password = ? WHERE id = ?");
                
                if ($updateStmt->execute([$newHash, $studentId])) {
                    // Log
                    log_activity($pdo, $studentId, 'student', 'Change Password', 'Successfully changed account password.');
                    
                    $_SESSION['success_message'] = "Password changed successfully.";
                    header("Location: profile.php");
                    exit;
                } else {
                    $error = "Failed to update password. Try again.";
                }
            } else {
                $error = "Incorrect current password.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<div class="container-fluid py-2 animate-fade-in">
    <div class="row">
        <div class="col-lg-6 mx-auto">
            <div class="card glass-card p-4">
                <div class="d-flex align-items-center mb-4">
                    <i class="bi bi-shield-lock-fill text-warning fs-3 me-2"></i>
                    <h3 class="fw-bold mb-0">Change Account Password</h3>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="change_password.php" method="POST" id="registerForm">
                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-medium">Current Password</label>
                        <input type="password" name="current_password" id="current_password" class="form-control" required placeholder="Enter current password">
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-medium">New Password</label>
                        <input type="password" name="new_password" id="password" class="form-control" required placeholder="Min 6 characters">
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-medium">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required placeholder="Verify new password">
                    </div>

                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-gradient-primary px-4 py-2"><i class="bi bi-key-fill me-2"></i>Update Password</button>
                        <a href="profile.php" class="btn btn-light px-4 py-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
