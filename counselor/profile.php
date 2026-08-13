<?php
$pathPrefix = '../';
$activePage = 'profile';
require_once __DIR__ . '/../includes/header.php';

require_role('counselor');

$counselorId = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch details
$stmt = $pdo->prepare("SELECT * FROM counselors WHERE id = ?");
$stmt->execute([$counselorId]);
$counselor = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $photoName = $counselor['profile_photo'];

    if (empty($name) || empty($email)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Upload photo
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = upload_file($_FILES['profile_photo'], 'uploads/');
            if ($uploadResult['status']) {
                if (!empty($counselor['profile_photo'])) {
                    $oldPath = __DIR__ . '/../assets/uploads/' . $counselor['profile_photo'];
                    if (file_exists($oldPath)) unlink($oldPath);
                }
                $photoName = $uploadResult['fileName'];
                $_SESSION['profile_photo'] = $photoName;
            } else {
                $error = $uploadResult['message'];
            }
        }

        if (empty($error)) {
            try {
                $updateStmt = $pdo->prepare("UPDATE counselors SET name = ?, email = ?, profile_photo = ? WHERE id = ?");
                if ($updateStmt->execute([$name, $email, $photoName, $counselorId])) {
                    $_SESSION['name'] = $name;
                    $_SESSION['email'] = $email;
                    
                    log_activity($pdo, $counselorId, 'counselor', 'Update Profile', 'Updated counselor profile information.');
                    
                    $_SESSION['success_message'] = "Profile updated successfully.";
                    header("Location: profile.php");
                    exit;
                } else {
                    $error = "Failed to update profile. Try again.";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

$avatarPath = !empty($counselor['profile_photo']) ? $pathPrefix . 'assets/uploads/' . $counselor['profile_photo'] : $pathPrefix . 'assets/images/default-avatar.svg';
?>

<div class="container-fluid py-2 animate-fade-in">
    <div class="row g-4">
        <!-- Roster card -->
        <div class="col-lg-4">
            <div class="card glass-card p-4 text-center h-100">
                <h5 class="fw-bold mb-4">Official Avatar</h5>
                
                <img src="<?php echo $avatarPath; ?>" alt="Counselor Photo" class="profile-pic border-primary mx-auto mb-3" style="width: 130px; height: 130px;">
                
                <h4 class="fw-bold mb-1"><?php echo sanitize($counselor['name']); ?></h4>
                <p class="text-muted mb-2"><?php echo sanitize($counselor['email']); ?></p>
                <span class="badge bg-indigo-100 text-indigo-800 px-3 py-2 rounded-pill mt-2"><?php echo sanitize($counselor['department']); ?></span>
                
                <div class="border-top mt-4 pt-3 text-start fs-7">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Account Role:</span>
                        <span class="fw-semibold text-capitalize"><?php echo $_SESSION['role']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Joined On:</span>
                        <span><?php echo date('d M Y', strtotime($counselor['created_at'])); ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Last Logged In:</span>
                        <span><?php echo !empty($counselor['last_login']) ? date('d M, h:i A', strtotime($counselor['last_login'])) : 'N/A'; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Update details form -->
        <div class="col-lg-8">
            <div class="card glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0"><i class="bi bi-person-fill-gear text-primary me-2"></i>Update Official Profile</h5>
                    <a href="change_password.php" class="btn btn-sm btn-outline-warning"><i class="bi bi-shield-lock me-1"></i>Security Settings</a>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 shadow-sm glass-card mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="profile.php" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-medium">Full Name</label>
                            <input type="text" name="name" id="name" class="form-control" required value="<?php echo sanitize($counselor['name']); ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-medium">Email Address</label>
                            <input type="email" name="email" id="email" class="form-control" required value="<?php echo sanitize($counselor['email']); ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="profile_photo" class="form-label fw-medium">Upload Photo</label>
                            <input type="file" name="profile_photo" id="profile_photo" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-medium text-muted">Assigned Department (Official)</label>
                            <input type="text" class="form-control bg-light" readonly value="<?php echo sanitize($counselor['department']); ?>">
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
