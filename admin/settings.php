<?php
$pathPrefix = '../';
$activePage = 'settings';
require_once __DIR__ . '/../includes/header.php';

require_role('admin');

$error = '';
$success = '';

// Fetch settings
$stmt = $pdo->query("SELECT * FROM system_settings WHERE id = 1");
$settings = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $collegeName = sanitize($_POST['college_name'] ?? '');
    $academicYear = sanitize($_POST['academic_year'] ?? '');

    if (empty($collegeName) || empty($academicYear)) {
        $error = "All settings fields are mandatory.";
    } else {
        try {
            $updateStmt = $pdo->prepare("UPDATE system_settings SET college_name = ?, academic_year = ? WHERE id = 1");
            if ($updateStmt->execute([$collegeName, $academicYear])) {
                
                log_activity($pdo, $_SESSION['user_id'], 'admin', 'Update Settings', "Updated college settings: $collegeName, Year: $academicYear.");
                
                $_SESSION['success_message'] = "System settings updated successfully.";
                header("Location: settings.php");
                exit;
            } else {
                $error = "Failed to update settings. Try again.";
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
                    <i class="bi bi-gear-fill text-primary fs-3 me-2"></i>
                    <h3 class="fw-bold mb-0">System Configurations</h3>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="settings.php" method="POST">
                    <div class="mb-3">
                        <label for="college_name" class="form-label fw-medium">College Name</label>
                        <input type="text" name="college_name" id="college_name" class="form-control" required value="<?php echo sanitize($settings['college_name'] ?? 'Smart Engineering College'); ?>">
                    </div>

                    <div class="mb-4">
                        <label for="academic_year" class="form-label fw-medium">Academic Year</label>
                        <input type="text" name="academic_year" id="academic_year" class="form-control" required placeholder="e.g. 2026-2027" value="<?php echo sanitize($settings['academic_year'] ?? '2026-2027'); ?>">
                    </div>

                    <button type="submit" class="btn btn-gradient-primary px-4 py-2"><i class="bi bi-save-fill me-1"></i>Save System Settings</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
