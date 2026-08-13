<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    // Redirect if already logged in
    $role = $_SESSION['role'];
    header("Location: " . $role . "/dashboard.php");
    exit;
}

$error = '';
$selectedRole = $_GET['role'] ?? 'student'; // pre-fill tab based on query param

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = sanitize($_POST['role'] ?? 'student');
    $password = $_POST['password'] ?? '';
    
    // Simple verification
    if (empty($password)) {
        $error = "Password is required.";
    } else {
        try {
            $user = null;
            if ($role === 'student') {
                $loginId = sanitize($_POST['login_id'] ?? '');
                $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ? OR email = ?");
                $stmt->execute([$loginId, $loginId]);
                $user = $stmt->fetch();
            } elseif ($role === 'counselor') {
                $email = sanitize($_POST['email'] ?? '');
                $stmt = $pdo->prepare("SELECT * FROM counselors WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
            } elseif ($role === 'admin') {
                $username = sanitize($_POST['username'] ?? '');
                $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
            }

            if ($user && password_verify($password, $user['password'])) {
                // Check if account status is active (for students & counselors)
                if (isset($user['status']) && $user['status'] !== 'Active') {
                    $error = "Your account is currently suspended. Please contact the administrator.";
                } else {
                    // Start secure session
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $role;
                    $_SESSION['name'] = $user['name'] ?? ($role === 'admin' ? 'Administrator' : '');
                    $_SESSION['email'] = $user['email'] ?? '';
                    $_SESSION['profile_photo'] = $user['profile_photo'] ?? '';
                    
                    if ($role === 'student') {
                        $_SESSION['student_id'] = $user['student_id'];
                        $_SESSION['department'] = $user['department'];
                    } elseif ($role === 'counselor') {
                        $_SESSION['department'] = $user['department'];
                    }

                    // Update last login
                    $updateTable = ($role === 'student') ? 'students' : (($role === 'counselor') ? 'counselors' : 'admins');
                    $updateStmt = $pdo->prepare("UPDATE $updateTable SET last_login = NOW() WHERE id = ?");
                    $updateStmt->execute([$user['id']]);

                    // Write to audit logs
                    log_activity($pdo, $user['id'], $role, 'Login', 'Successfully logged in to the system.');

                    // Redirect
                    header("Location: " . $role . "/dashboard.php");
                    exit;
                }
            } else {
                $error = "Invalid login credentials.";
                // Log failed attempt if username/ID is provided
                log_activity($pdo, null, $role, 'Failed Login Attempt', 'Failed login attempt using role: ' . $role);
            }
        } catch (PDOException $e) {
            $error = "System error occurred: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Smart Leave Management System</title>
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
        .login-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 480px;
            background: var(--glass-bg);
            backdrop-filter: var(--glass-blur);
            border: 1px solid var(--glass-border);
        }
        .nav-tabs-login {
            border-bottom: 2px solid var(--glass-border);
        }
        .nav-tabs-login .nav-link {
            border: none;
            font-weight: 600;
            color: var(--sidebar-text);
            padding: 15px 20px;
            background: transparent;
            transition: all 0.2s;
        }
        .nav-tabs-login .nav-link.active {
            border-bottom: 3px solid #6366f1;
            color: #6366f1 !important;
            background: rgba(99, 102, 241, 0.05);
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 d-flex justify-content-center">
            <div class="card login-card p-4 animate-fade-in">
                <!-- Branding Header -->
                <div class="text-center mb-4">
                    <a href="index.php" class="text-decoration-none">
                        <h2 class="fw-bold mb-1 text-gradient-primary"><i class="bi bi-mortarboard-fill"></i> SmartLeave</h2>
                    </a>
                    <p class="text-muted">Sign in to your specific role workspace</p>
                </div>

                <!-- Error Messages -->
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card text-center mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Tab navigation -->
                <ul class="nav nav-pills nav-justified mb-4 nav-tabs-login" id="loginTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?php echo ($selectedRole === 'student') ? 'active' : ''; ?>" id="student-tab" data-bs-toggle="tab" data-bs-target="#student" type="button" role="tab" onclick="setRole('student')">
                            <i class="bi bi-person-workspace d-block fs-4 mb-1"></i> Student
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo ($selectedRole === 'counselor') ? 'active' : ''; ?>" id="counselor-tab" data-bs-toggle="tab" data-bs-target="#counselor" type="button" role="tab" onclick="setRole('counselor')">
                            <i class="bi bi-shield-check d-block fs-4 mb-1"></i> Counselor
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo ($selectedRole === 'admin') ? 'active' : ''; ?>" id="admin-tab" data-bs-toggle="tab" data-bs-target="#admin" type="button" role="tab" onclick="setRole('admin')">
                            <i class="bi bi-gear-fill d-block fs-4 mb-1"></i> Admin
                        </button>
                    </li>
                </ul>

                <!-- Form Panel -->
                <form action="login.php" method="POST">
                    <input type="hidden" name="role" id="formRole" value="<?php echo sanitize($selectedRole); ?>">

                    <div class="tab-content" id="loginTabsContent">
                        <!-- Student Fields -->
                        <div class="tab-pane fade <?php echo ($selectedRole === 'student') ? 'show active' : ''; ?>" id="student" role="tabpanel">
                            <div class="mb-3">
                                <label for="studentLoginId" class="form-label">Student ID or Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-card-text text-muted"></i></span>
                                    <input type="text" name="login_id" id="studentLoginId" class="form-control border-start-0" placeholder="e.g. STU1001 or student@college.edu">
                                </div>
                            </div>
                        </div>

                        <!-- Counselor Fields -->
                        <div class="tab-pane fade <?php echo ($selectedRole === 'counselor') ? 'show active' : ''; ?>" id="counselor" role="tabpanel">
                            <div class="mb-3">
                                <label for="counselorEmail" class="form-label">Counselor Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                                    <input type="email" name="email" id="counselorEmail" class="form-control border-start-0" placeholder="counselor@college.edu">
                                </div>
                            </div>
                        </div>

                        <!-- Admin Fields -->
                        <div class="tab-pane fade <?php echo ($selectedRole === 'admin') ? 'show active' : ''; ?>" id="admin" role="tabpanel">
                            <div class="mb-3">
                                <label for="adminUsername" class="form-label">Admin Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-shield-lock text-muted"></i></span>
                                    <input type="text" name="username" id="adminUsername" class="form-control border-start-0" placeholder="e.g. admin">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Password Field (Common to all roles) -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between">
                            <label for="password" class="form-label">Password</label>
                            <a href="forgot_password.php" class="text-decoration-none fs-7">Forgot Password?</a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-lock text-muted"></i></span>
                            <input type="password" name="password" id="password" class="form-control border-start-0" placeholder="Enter password" required>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-gradient-primary w-100 py-2.5 mb-3"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In</button>

                    <!-- Registration link (Only for students) -->
                    <div class="text-center" id="registerLink">
                        <span class="text-muted fs-7">New student? <a href="register.php" class="text-decoration-none fw-semibold">Create an Account</a></span>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function setRole(role) {
        document.getElementById('formRole').value = role;
        const registerLink = document.getElementById('registerLink');
        // Only show registration suggestion for students
        if (role === 'student') {
            registerLink.style.display = 'block';
        } else {
            registerLink.style.display = 'none';
        }
    }
    // Set initial registration link display state on load
    window.onload = function() {
        setRole(document.getElementById('formRole').value);
    }
</script>
</body>
</html>
