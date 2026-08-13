<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';
$success = '';
$verified = false;
$role = '';
$userId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'verify') {
        $role = sanitize($_POST['role'] ?? 'student');
        $email = sanitize($_POST['email'] ?? '');
        $mobile = sanitize($_POST['mobile'] ?? '');
        $username = sanitize($_POST['username'] ?? '');

        try {
            if ($role === 'student') {
                $stmt = $pdo->prepare("SELECT * FROM students WHERE email = ? AND mobile = ?");
                $stmt->execute([$email, $mobile]);
                $user = $stmt->fetch();
            } elseif ($role === 'counselor') {
                // Counselors don't have mobile in schema, let's verify by email only for now
                $stmt = $pdo->prepare("SELECT * FROM counselors WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
            } elseif ($role === 'admin') {
                // Admins have username only in schema, let's verify by username
                $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
            }

            if ($user) {
                $verified = true;
                $userId = $user['id'];
            } else {
                $error = "User verification failed. Please check the entered details.";
            }
        } catch (PDOException $e) {
            $error = "System error: " . $e->getMessage();
        }
    } elseif ($action === 'reset') {
        $role = sanitize($_POST['role'] ?? '');
        $userId = (int)($_POST['user_id'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($newPassword) || strlen($newPassword) < 6) {
            $error = "Password must be at least 6 characters long.";
            $verified = true; // keep verification state
        } elseif ($newPassword !== $confirmPassword) {
            $error = "Passwords do not match.";
            $verified = true; // keep verification state
        } else {
            try {
                $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
                
                $updateTable = ($role === 'student') ? 'students' : (($role === 'counselor') ? 'counselors' : 'admins');
                $stmt = $pdo->prepare("UPDATE $updateTable SET password = ? WHERE id = ?");
                
                if ($stmt->execute([$hashedPassword, $userId])) {
                    $success = "Password reset successfully! You can now log in.";
                    log_activity($pdo, $userId, $role, 'Password Recovery', 'Password successfully reset via recovery tool.');
                } else {
                    $error = "Failed to update password. Try again.";
                    $verified = true;
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
                $verified = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recover Password - SmartLeave</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom Style -->
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        body {
            background: var(--bg-gradient);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .recovery-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 480px;
            background: var(--glass-bg);
            backdrop-filter: var(--glass-blur);
            border: 1px solid var(--glass-border);
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 d-flex justify-content-center">
            <div class="card recovery-card p-4 animate-fade-in">
                <div class="text-center mb-4">
                    <h2 class="fw-bold mb-1 text-gradient-primary"><i class="bi bi-key-fill"></i> Recover Password</h2>
                    <p class="text-muted">Reset your password by verifying credentials</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card text-center mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success border-0 shadow-sm glass-card text-center mb-3">
                        <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="login.php" class="btn btn-gradient-primary w-100"><i class="bi bi-box-arrow-in-right me-2"></i>Go to Login</a>
                    </div>
                <?php else: ?>

                    <?php if (!$verified): ?>
                        <!-- Step 1: Verify Account -->
                        <form action="forgot_password.php" method="POST">
                            <input type="hidden" name="action" value="verify">

                            <div class="mb-3">
                                <label for="role" class="form-label">Select Your Role</label>
                                <select name="role" id="role" class="form-select" onchange="toggleFields(this.value)" required>
                                    <option value="student">Student</option>
                                    <option value="counselor">Counselor</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>

                            <!-- Student & Counselor Email -->
                            <div class="mb-3" id="emailGroup">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" name="email" id="email" class="form-control" placeholder="registered-email@college.edu">
                            </div>

                            <!-- Student Mobile -->
                            <div class="mb-3" id="mobileGroup">
                                <label for="mobile" class="form-label">Mobile Number</label>
                                <input type="tel" name="mobile" id="mobile" class="form-control" placeholder="10-digit mobile number">
                            </div>

                            <!-- Admin Username -->
                            <div class="mb-3" id="usernameGroup" style="display: none;">
                                <label for="username" class="form-label">Admin Username</label>
                                <input type="text" name="username" id="username" class="form-control" placeholder="e.g. admin">
                            </div>

                            <button type="submit" class="btn btn-gradient-primary w-100 py-2.5 mb-3"><i class="bi bi-shield-check me-2"></i>Verify Details</button>
                            
                            <div class="text-center">
                                <a href="login.php" class="text-decoration-none fs-7 fw-semibold">Back to Login</a>
                            </div>
                        </form>
                    <?php else: ?>
                        <!-- Step 2: Input New Password -->
                        <form action="forgot_password.php" method="POST">
                            <input type="hidden" name="action" value="reset">
                            <input type="hidden" name="role" value="<?php echo sanitize($role); ?>">
                            <input type="hidden" name="user_id" value="<?php echo $userId; ?>">

                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Enter new password" required>
                            </div>

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm new password" required>
                            </div>

                            <button type="submit" class="btn btn-gradient-primary w-100 py-2.5 mb-3"><i class="bi bi-lock-fill me-2"></i>Reset Password</button>
                        </form>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleFields(role) {
        const emailGroup = document.getElementById('emailGroup');
        const mobileGroup = document.getElementById('mobileGroup');
        const usernameGroup = document.getElementById('usernameGroup');

        if (role === 'admin') {
            emailGroup.style.display = 'none';
            mobileGroup.style.display = 'none';
            usernameGroup.style.display = 'block';
        } else if (role === 'counselor') {
            emailGroup.style.display = 'block';
            mobileGroup.style.display = 'none';
            usernameGroup.style.display = 'none';
        } else {
            emailGroup.style.display = 'block';
            mobileGroup.style.display = 'block';
            usernameGroup.style.display = 'none';
        }
    }
</script>
</body>
</html>
