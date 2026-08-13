<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = sanitize($_POST['student_id'] ?? '');
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $mobile = sanitize($_POST['mobile'] ?? '');
    $department = sanitize($_POST['department'] ?? '');
    $semester = sanitize($_POST['semester'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validations
    if (empty($studentId) || empty($name) || empty($email) || empty($mobile) || empty($department) || empty($semester) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address format.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        try {
            // Check for existing Student ID or Email
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_id = ? OR email = ?");
            $checkStmt->execute([$studentId, $email]);
            if ($checkStmt->fetchColumn() > 0) {
                $error = "Student ID or Email is already registered.";
            } else {
                // Hash Password
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                
                // Insert into Database
                $insertStmt = $pdo->prepare("INSERT INTO students (student_id, name, email, mobile, department, semester, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')");
                
                if ($insertStmt->execute([$studentId, $name, $email, $mobile, $department, $semester, $hashedPassword])) {
                    // Log registration
                    $newUserId = $pdo->lastInsertId();
                    log_activity($pdo, $newUserId, 'student', 'Registration', 'Student registered successfully.');
                    
                    // Create notification
                    create_notification($pdo, $newUserId, 'student', 'Welcome to SmartLeave! Your account is active.');
                    
                    $_SESSION['success_message'] = "Registration successful! You can now log in.";
                    header("Location: login.php?role=student");
                    exit;
                } else {
                    $error = "Failed to register student. Try again later.";
                }
            }
        } catch (PDOException $e) {
            $error = "Database error occurred: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - SmartLeave</title>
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
        .register-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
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
            <div class="card register-card p-4 animate-fade-in">
                <div class="text-center mb-4">
                    <h2 class="fw-bold mb-1 text-gradient-primary"><i class="bi bi-person-plus-fill"></i> Student Registration</h2>
                    <p class="text-muted">Create your student leave account</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card text-center mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="register.php" method="POST" id="registerForm">
                    <div class="row g-3">
                        <!-- Student ID -->
                        <div class="col-md-6">
                            <label for="student_id" class="form-label">Student ID</label>
                            <input type="text" name="student_id" id="student_id" class="form-control" placeholder="e.g. STU1001" required value="<?php echo isset($_POST['student_id']) ? sanitize($_POST['student_id']) : ''; ?>">
                        </div>
                        
                        <!-- Full Name -->
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" name="name" id="name" class="form-control" placeholder="John Doe" required value="<?php echo isset($_POST['name']) ? sanitize($_POST['name']) : ''; ?>">
                        </div>

                        <!-- Email -->
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="student@college.edu" required value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>">
                        </div>

                        <!-- Mobile Number -->
                        <div class="col-md-6">
                            <label for="mobile" class="form-label">Mobile Number</label>
                            <input type="tel" name="mobile" id="mobile" class="form-control" placeholder="9876543210" pattern="[0-9]{10}" required value="<?php echo isset($_POST['mobile']) ? sanitize($_POST['mobile']) : ''; ?>">
                        </div>

                        <!-- Department -->
                        <div class="col-md-6">
                            <label for="department" class="form-label">Department</label>
                            <select name="department" id="department" class="form-select" required>
                                <option value="" disabled selected>Select Department</option>
                                <option value="Computer Science" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Computer Science') ? 'selected' : ''; ?>>Computer Science</option>
                                <option value="Information Technology" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Information Technology') ? 'selected' : ''; ?>>Information Technology</option>
                                <option value="Mechanical Engineering" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Mechanical Engineering') ? 'selected' : ''; ?>>Mechanical Engineering</option>
                                <option value="Civil Engineering" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Civil Engineering') ? 'selected' : ''; ?>>Civil Engineering</option>
                                <option value="Electronics & Communication" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Electronics & Communication') ? 'selected' : ''; ?>>Electronics & Communication</option>
                            </select>
                        </div>

                        <!-- Semester -->
                        <div class="col-md-6">
                            <label for="semester" class="form-label">Semester</label>
                            <select name="semester" id="semester" class="form-select" required>
                                <option value="" disabled selected>Select Semester</option>
                                <?php for ($i=1; $i<=8; $i++): ?>
                                    <option value="Semester <?php echo $i; ?>" <?php echo (isset($_POST['semester']) && $_POST['semester'] == "Semester $i") ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <!-- Password -->
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Min 6 characters" required>
                        </div>

                        <!-- Confirm Password -->
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter password" required>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-gradient-primary w-100 py-2.5 mb-3"><i class="bi bi-check-circle-fill me-2"></i>Register Account</button>
                    </div>

                    <div class="text-center">
                        <span class="text-muted fs-7">Already have an account? <a href="login.php?role=student" class="text-decoration-none fw-semibold">Sign In Here</a></span>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
