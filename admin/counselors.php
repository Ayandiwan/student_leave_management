<?php
$pathPrefix = '../';
$activePage = 'counselors';
require_once __DIR__ . '/../includes/header.php';

require_role('admin');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $department = sanitize($_POST['department'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($email) || empty($department) || empty($password)) {
            $error = "All fields are required.";
        } else {
            try {
                // Check duplicate email
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM counselors WHERE email = ?");
                $checkStmt->execute([$email]);
                if ($checkStmt->fetchColumn() > 0) {
                    $error = "Counselor email is already registered.";
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("INSERT INTO counselors (name, email, department, password, status) VALUES (?, ?, ?, ?, 'Active')");
                    $stmt->execute([$name, $email, $department, $hash]);

                    log_activity($pdo, $_SESSION['user_id'], 'admin', 'Add Counselor', "Created counselor account: $email");
                    $_SESSION['success_message'] = "Counselor added successfully.";
                    header("Location: counselors.php");
                    exit;
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $department = sanitize($_POST['department'] ?? '');
        $status = sanitize($_POST['status'] ?? 'Active');
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($email) || empty($department)) {
            $error = "All fields except password are required.";
        } else {
            try {
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM counselors WHERE email = ? AND id != ?");
                $checkStmt->execute([$email, $id]);
                if ($checkStmt->fetchColumn() > 0) {
                    $error = "Email address is already in use by another counselor.";
                } else {
                    if (!empty($password)) {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE counselors SET name = ?, email = ?, department = ?, status = ?, password = ? WHERE id = ?");
                        $stmt->execute([$name, $email, $department, $status, $hash, $id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE counselors SET name = ?, email = ?, department = ?, status = ? WHERE id = ?");
                        $stmt->execute([$name, $email, $department, $status, $id]);
                    }

                    log_activity($pdo, $_SESSION['user_id'], 'admin', 'Edit Counselor', "Updated counselor record ID: " . $id);
                    $_SESSION['success_message'] = "Counselor details updated successfully.";
                    header("Location: counselors.php");
                    exit;
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM counselors WHERE id = ?");
        $stmt->execute([$id]);
        log_activity($pdo, $_SESSION['user_id'], 'admin', 'Delete Counselor', "Deleted counselor record ID: " . $id);
        $_SESSION['success_message'] = "Counselor deleted successfully.";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Failed to delete counselor: relation constraint exists.";
    }
    header("Location: counselors.php");
    exit;
}

// Fetch all
$search = sanitize($_GET['search'] ?? '');
$conditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $conditions[] = "(name LIKE :search OR email LIKE :search OR department LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$whereClause = implode(" AND ", $conditions);

$countQuery = "SELECT COUNT(*) FROM counselors WHERE $whereClause";
$pagination = get_pagination_data($pdo, $countQuery, $params, 8);

$dataQuery = "SELECT * FROM counselors WHERE $whereClause ORDER BY id DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($dataQuery);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$counselors = $stmt->fetchAll();
?>

<div class="container-fluid py-2 animate-fade-in">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="fw-bold"><i class="bi bi-person-badge-fill text-primary me-2"></i>Counselor Management</h2>
                <p class="text-muted mb-0">Manage counselors, department access, and login statuses</p>
            </div>
            <button type="button" class="btn btn-gradient-primary py-2.5 px-4" data-bs-toggle="modal" data-bs-target="#addCounselorModal">
                <i class="bi bi-person-plus-fill me-2"></i>Add Counselor
            </button>
        </div>
    </div>

    <!-- Search Filters -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="counselors.php" class="row g-3">
            <div class="col-md-6">
                <label for="search" class="form-label fs-7 fw-medium text-muted">Search Counselor Name / Email / Department</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="search" class="form-control border-start-0" placeholder="e.g. Smith or Computer Science" value="<?php echo sanitize($search); ?>">
                </div>
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2 ms-auto">
                <button type="submit" class="btn btn-primary px-4 py-2 w-100"><i class="bi bi-filter me-1"></i>Filter</button>
                <a href="counselors.php" class="btn btn-light px-4 py-2 w-100">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Avatar</th>
                        <th>Name</th>
                        <th>Email Address</th>
                        <th>Assigned Department</th>
                        <th>Account Status</th>
                        <th>Registered Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($counselors)): ?>
                        <?php foreach ($counselors as $couns): ?>
                            <?php 
                            $avatar = !empty($couns['profile_photo']) ? $pathPrefix . 'assets/uploads/' . $couns['profile_photo'] : $pathPrefix . 'assets/images/default-avatar.png';
                            ?>
                            <tr>
                                <td><img src="<?php echo $avatar; ?>" alt="Avatar" class="profile-pic-sm"></td>
                                <td class="fw-bold"><?php echo sanitize($couns['name']); ?></td>
                                <td><?php echo sanitize($couns['email']); ?></td>
                                <td><span class="badge bg-indigo-100 text-indigo-800"><?php echo sanitize($couns['department']); ?></span></td>
                                <td>
                                    <?php if ($couns['status'] === 'Active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger">Suspended</span>
                                    <?php endif; ?>
                                </td>
                                <td><small class="text-muted"><?php echo date('d M Y', strtotime($couns['created_at'])); ?></small></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-light text-warning" onclick='openEditModal(<?php echo json_encode($couns); ?>)'><i class="bi bi-pencil-fill"></i></button>
                                        <a href="counselors.php?action=delete&id=<?php echo $couns['id']; ?>" class="btn btn-sm btn-light text-danger" onclick="return confirm('Delete Counselor: <?php echo sanitize($couns['name']); ?>?')" title="Delete"><i class="bi bi-trash-fill"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No counselor records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            <?php render_pagination($pagination['page'], $pagination['total_pages'], $_GET); ?>
        </div>
    </div>
</div>

<!-- ================= ADD COUNSELOR MODAL ================= -->
<div class="modal fade" id="addCounselorModal" tabindex="-1" aria-labelledby="addCounselorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="addCounselorModalLabel">Add Counselor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="counselors.php" method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="add_name" class="form-label fs-7 fw-medium text-muted">Full Name</label>
                            <input type="text" name="name" id="add_name" class="form-control" required placeholder="Dr. Jane Smith">
                        </div>
                        <div class="col-12">
                            <label for="add_email" class="form-label fs-7 fw-medium text-muted">Email Address</label>
                            <input type="email" name="email" id="add_email" class="form-control" required placeholder="counselor@college.edu">
                        </div>
                        <div class="col-12">
                            <label for="add_department" class="form-label fs-7 fw-medium text-muted">Assigned Department</label>
                            <select name="department" id="add_department" class="form-select" required>
                                <option value="" disabled selected>Select Department</option>
                                <option value="Computer Science">Computer Science</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="Mechanical Engineering">Mechanical Engineering</option>
                                <option value="Civil Engineering">Civil Engineering</option>
                                <option value="Electronics & Communication">Electronics & Communication</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="add_password" class="form-label fs-7 fw-medium text-muted">Login Password</label>
                            <input type="password" name="password" id="add_password" class="form-control" required placeholder="Min 6 characters">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="submit" class="btn btn-gradient-primary px-4">Create Counselor</button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT COUNSELOR MODAL ================= -->
<div class="modal fade" id="editCounselorModal" tabindex="-1" aria-labelledby="editCounselorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="editCounselorModalLabel">Edit Counselor Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="counselors.php" method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="edit_name" class="form-label fs-7 fw-medium text-muted">Full Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label for="edit_email" class="form-label fs-7 fw-medium text-muted">Email Address</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label for="edit_department" class="form-label fs-7 fw-medium text-muted">Assigned Department</label>
                            <select name="department" id="edit_department" class="form-select" required>
                                <option value="Computer Science">Computer Science</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="Mechanical Engineering">Mechanical Engineering</option>
                                <option value="Civil Engineering">Civil Engineering</option>
                                <option value="Electronics & Communication">Electronics & Communication</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="edit_status" class="form-label fs-7 fw-medium text-muted">Account Status</label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="Active">Active</option>
                                <option value="Suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="col-12 border-top pt-2">
                            <label for="edit_password" class="form-label fs-7 fw-medium text-muted">Change Password <small class="text-muted">(Leave empty to retain current)</small></label>
                            <input type="password" name="password" id="edit_password" class="form-control" placeholder="New password">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="submit" class="btn btn-gradient-primary px-4">Save Changes</button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEditModal(counselor) {
        document.getElementById('edit_id').value = counselor.id;
        document.getElementById('edit_name').value = counselor.name;
        document.getElementById('edit_email').value = counselor.email;
        document.getElementById('edit_department').value = counselor.department;
        document.getElementById('edit_status').value = counselor.status;
        document.getElementById('edit_password').value = '';
        
        const editModal = new bootstrap.Modal(document.getElementById('editCounselorModal'));
        editModal.show();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
