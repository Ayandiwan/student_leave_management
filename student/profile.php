<?php
$pathPrefix = '../';
$activePage = 'profile';
require_once __DIR__ . '/../includes/header.php';

require_role('student');

$studentId = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch fresh details from DB
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $mobile = sanitize($_POST['mobile'] ?? '');
    $photoName = $student['profile_photo']; // Default to current

    // Validations
    if (empty($name) || empty($email) || empty($mobile)) {
        $error = "All profile fields are mandatory.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email formatting.";
    } else {
        // Handle photo upload if present
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = upload_file($_FILES['profile_photo'], 'uploads/');
            if ($uploadResult['status']) {
                // Delete older file if exists
                if (!empty($student['profile_photo'])) {
                    $oldPhotoPath = __DIR__ . '/../assets/uploads/' . $student['profile_photo'];
                    if (file_exists($oldPhotoPath)) {
                        unlink($oldPhotoPath);
                    }
                }
                $photoName = $uploadResult['fileName'];
                $_SESSION['profile_photo'] = $photoName; // Update session
            } else {
                $error = $uploadResult['message'];
            }
        }

        if (empty($error)) {
            try {
                $updateStmt = $pdo->prepare("UPDATE students SET name = ?, email = ?, mobile = ?, profile_photo = ? WHERE id = ?");
                if ($updateStmt->execute([$name, $email, $mobile, $photoName, $studentId])) {
                    
                    // Update session variables
                    $_SESSION['name'] = $name;
                    $_SESSION['email'] = $email;

                    // Audit Log
                    log_activity($pdo, $studentId, 'student', 'Update Profile', 'Updated personal profile information.');

                    $_SESSION['success_message'] = "Profile details updated successfully.";
                    header("Location: profile.php");
                    exit;
                } else {
                    $error = "Failed to update profile details. Try again.";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Re-establish avatar display path
$avatarPath = !empty($student['profile_photo']) ? $pathPrefix . 'assets/uploads/' . $student['profile_photo'] : $pathPrefix . 'assets/images/default-avatar.svg';
?>

<div class="container-fluid py-2 animate-fade-in">
    <div class="row g-4">
        <!-- Profile View Box -->
        <div class="col-lg-4">
            <div class="card glass-card p-4 text-center h-100">
                <h5 class="fw-bold mb-4">My Avatar</h5>
                
                <div class="position-relative d-inline-block mx-auto mb-3">
                    <img src="<?php echo $avatarPath; ?>" alt="Profile Photo" class="profile-pic border-primary" style="width: 140px; height: 140px;">
                </div>
                
                <h4 class="fw-bold mb-1"><?php echo sanitize($student['name']); ?></h4>
                <p class="text-muted mb-1"><?php echo sanitize($student['student_id']); ?></p>
                <span class="badge bg-indigo-100 text-indigo-800 px-3 py-2 rounded-pill mt-2"><?php echo sanitize($student['department']); ?></span>
                
                <div class="border-top mt-4 pt-3 text-start fs-7">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Semester:</span>
                        <span class="fw-semibold"><?php echo sanitize($student['semester']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Account Status:</span>
                        <span class="badge bg-success-subtle text-success"><?php echo $student['status']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Joined On:</span>
                        <span><?php echo date('d M Y', strtotime($student['created_at'])); ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Last Logged In:</span>
                        <span><?php echo !empty($student['last_login']) ? date('d M, h:i A', strtotime($student['last_login'])) : 'N/A'; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Form Box -->
        <div class="col-lg-8">
            <div class="card glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0"><i class="bi bi-person-fill-gear text-primary me-2"></i>Update Personal Details</h5>
                    <a href="change_password.php" class="btn btn-sm btn-outline-warning"><i class="bi bi-shield-lock me-1"></i>Security Settings</a>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="profile.php" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <!-- Full Name -->
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-medium">Full Name</label>
                            <input type="text" name="name" id="name" class="form-control" required value="<?php echo sanitize($student['name']); ?>">
                        </div>

                        <!-- Email -->
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-medium">Email Address</label>
                            <input type="email" name="email" id="email" class="form-control" required value="<?php echo sanitize($student['email']); ?>">
                        </div>

                        <!-- Mobile Number -->
                        <div class="col-md-6">
                            <label for="mobile" class="form-label fw-medium">Mobile Number</label>
                            <input type="tel" name="mobile" id="mobile" class="form-control" required pattern="[0-9]{10}" value="<?php echo sanitize($student['mobile']); ?>">
                        </div>

                        <!-- Profile Photo -->
                        <div class="col-md-6">
                            <label for="profile_photo" class="form-label fw-medium">Upload Profile Photo</label>
                            <input type="file" name="profile_photo" id="profile_photo" class="form-control">
                        </div>

                        <!-- Department (Readonly) -->
                        <div class="col-md-6">
                            <label class="form-label fw-medium text-muted">Department (Official)</label>
                            <input type="text" class="form-control bg-light" readonly value="<?php echo sanitize($student['department']); ?>">
                        </div>

                        <!-- Semester (Readonly) -->
                        <div class="col-md-6">
                            <label class="form-label fw-medium text-muted">Semester (Official)</label>
                            <input type="text" class="form-control bg-light" readonly value="<?php echo sanitize($student['semester']); ?>">
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-gradient-primary px-4 py-2"><i class="bi bi-save-fill me-2"></i>Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
