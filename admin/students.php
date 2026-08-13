<?php
$pathPrefix = '../';
$activePage = 'students';
require_once __DIR__ . '/../includes/header.php';

require_role('admin');

$error = '';
$success = '';

// ---- HANDLE ACTIONS: ADD / EDIT / DELETE / SUSPEND ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $studentId = sanitize($_POST['student_id'] ?? '');
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $mobile = sanitize($_POST['mobile'] ?? '');
        $department = sanitize($_POST['department'] ?? '');
        $semester = sanitize($_POST['semester'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($studentId) || empty($name) || empty($email) || empty($mobile) || empty($department) || empty($semester) || empty($password)) {
            $error = "All fields are required.";
        } else {
            try {
                // Check duplicate
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_id = ? OR email = ?");
                $checkStmt->execute([$studentId, $email]);
                if ($checkStmt->fetchColumn() > 0) {
                    $error = "Student ID or Email already exists.";
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("INSERT INTO students (student_id, name, email, mobile, department, semester, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')");
                    $stmt->execute([$studentId, $name, $email, $mobile, $department, $semester, $hash]);
                    
                    log_activity($pdo, $_SESSION['user_id'], 'admin', 'Add Student', "Created new student account: $studentId");
                    $_SESSION['success_message'] = "Student added successfully.";
                    header("Location: students.php");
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
        $mobile = sanitize($_POST['mobile'] ?? '');
        $department = sanitize($_POST['department'] ?? '');
        $semester = sanitize($_POST['semester'] ?? '');
        $status = sanitize($_POST['status'] ?? 'Active');
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($email) || empty($mobile) || empty($department) || empty($semester)) {
            $error = "Mandatory fields cannot be empty.";
        } else {
            try {
                // Check email duplicate except current
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE email = ? AND id != ?");
                $checkStmt->execute([$email, $id]);
                if ($checkStmt->fetchColumn() > 0) {
                    $error = "Email address is already in use by another student.";
                } else {
                    if (!empty($password)) {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE students SET name = ?, email = ?, mobile = ?, department = ?, semester = ?, status = ?, password = ? WHERE id = ?");
                        $stmt->execute([$name, $email, $mobile, $department, $semester, $status, $hash, $id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE students SET name = ?, email = ?, mobile = ?, department = ?, semester = ?, status = ? WHERE id = ?");
                        $stmt->execute([$name, $email, $mobile, $department, $semester, $status, $id]);
                    }
                    
                    log_activity($pdo, $_SESSION['user_id'], 'admin', 'Edit Student', "Updated student ID record: " . $id);
                    $_SESSION['success_message'] = "Student details updated successfully.";
                    header("Location: students.php");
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
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        log_activity($pdo, $_SESSION['user_id'], 'admin', 'Delete Student', "Deleted student database ID: " . $id);
        $_SESSION['success_message'] = "Student record deleted successfully.";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Failed to delete student: relation constraint exists.";
    }
    header("Location: students.php");
    exit;
}

// ---- FILTERS AND PAGINATION CENTER ----
$search = sanitize($_GET['search'] ?? '');
$department = sanitize($_GET['department'] ?? '');

$conditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $conditions[] = "(name LIKE :search OR student_id LIKE :search OR email LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if (!empty($department)) {
    $conditions[] = "department = :department";
    $params[':department'] = $department;
}

$whereClause = implode(" AND ", $conditions);

$countQuery = "SELECT COUNT(*) FROM students WHERE $whereClause";
$pagination = get_pagination_data($pdo, $countQuery, $params, 8);

$dataQuery = "SELECT * FROM students WHERE $whereClause ORDER BY id DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($dataQuery);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$students = $stmt->fetchAll();
?>

<div class="container-fluid py-2 animate-fade-in">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="fw-bold"><i class="bi bi-people-fill text-indigo-500 me-2"></i>Student Management</h2>
                <p class="text-muted mb-0">Roster management, CRUD controls, and credential handling for students</p>
            </div>
            <button type="button" class="btn btn-gradient-primary py-2.5 px-4" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                <i class="bi bi-person-plus-fill me-2"></i>Add Student
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="students.php" class="row g-3">
            <div class="col-md-5">
                <label for="search" class="form-label fs-7 fw-medium text-muted">Search Student Name / ID / Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="search" class="form-control border-start-0" placeholder="e.g. John Doe or STU1001" value="<?php echo sanitize($search); ?>">
                </div>
            </div>

            <div class="col-md-4">
                <label for="department" class="form-label fs-7 fw-medium text-muted">Department</label>
                <select name="department" id="department" class="form-select">
                    <option value="">All Departments</option>
                    <option value="Computer Science" <?php echo ($department === 'Computer Science') ? 'selected' : ''; ?>>Computer Science</option>
                    <option value="Information Technology" <?php echo ($department === 'Information Technology') ? 'selected' : ''; ?>>Information Technology</option>
                    <option value="Mechanical Engineering" <?php echo ($department === 'Mechanical Engineering') ? 'selected' : ''; ?>>Mechanical Engineering</option>
                    <option value="Civil Engineering" <?php echo ($department === 'Civil Engineering') ? 'selected' : ''; ?>>Civil Engineering</option>
                    <option value="Electronics & Communication" <?php echo ($department === 'Electronics & Communication') ? 'selected' : ''; ?>>Electronics & Communication</option>
                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end gap-2 ms-auto">
                <button type="submit" class="btn btn-primary px-3 py-2 w-100"><i class="bi bi-filter me-1"></i>Filter</button>
                <a href="students.php" class="btn btn-light px-3 py-2 w-100">Reset</a>
            </div>
        </form>
    </div>

    <!-- List table -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Avatar</th>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>Department</th>
                        <th>Semester</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($students)): ?>
                        <?php foreach ($students as $stu): ?>
                            <?php 
                            $avatar = !empty($stu['profile_photo']) ? $pathPrefix . 'assets/uploads/' . $stu['profile_photo'] : $pathPrefix . 'assets/images/default-avatar.png';
                            ?>
                            <tr>
                                <td><img src="<?php echo $avatar; ?>" alt="Avatar" class="profile-pic-sm"></td>
                                <td class="fw-bold"><?php echo sanitize($stu['student_id']); ?></td>
                                <td><?php echo sanitize($stu['name']); ?></td>
                                <td><?php echo sanitize($stu['email']); ?></td>
                                <td><?php echo sanitize($stu['mobile']); ?></td>
                                <td><?php echo sanitize($stu['department']); ?></td>
                                <td><?php echo sanitize($stu['semester']); ?></td>
                                <td>
                                    <?php if ($stu['status'] === 'Active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger">Suspended</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-light text-warning" onclick='openEditModal(<?php echo json_encode($stu); ?>)' title="Edit"><i class="bi bi-pencil-fill"></i></button>
                                        <a href="students.php?action=delete&id=<?php echo $stu['id']; ?>" class="btn btn-sm btn-light text-danger" onclick="return confirm('Are you sure you want to delete student: <?php echo sanitize($stu['name']); ?>?')" title="Delete"><i class="bi bi-trash-fill"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No student records found.</td>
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

<!-- ================= ADD STUDENT MODAL ================= -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="addStudentModalLabel">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="students.php" method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="add_student_id" class="form-label fs-7 fw-medium text-muted">Student ID (Unique)</label>
                            <input type="text" name="student_id" id="add_student_id" class="form-control" required placeholder="e.g. STU1001">
                        </div>
                        <div class="col-12">
                            <label for="add_name" class="form-label fs-7 fw-medium text-muted">Full Name</label>
                            <input type="text" name="name" id="add_name" class="form-control" required placeholder="John Doe">
                        </div>
                        <div class="col-12">
                            <label for="add_email" class="form-label fs-7 fw-medium text-muted">Email Address</label>
                            <input type="email" name="email" id="add_email" class="form-control" required placeholder="student@college.edu">
                        </div>
                        <div class="col-12">
                            <label for="add_mobile" class="form-label fs-7 fw-medium text-muted">Mobile Number</label>
                            <input type="tel" name="mobile" id="add_mobile" class="form-control" required pattern="[0-9]{10}" placeholder="9876543210">
                        </div>
                        <div class="col-12">
                            <label for="add_department" class="form-label fs-7 fw-medium text-muted">Department</label>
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
                            <label for="add_semester" class="form-label fs-7 fw-medium text-muted">Semester</label>
                            <select name="semester" id="add_semester" class="form-select" required>
                                <option value="" disabled selected>Select Semester</option>
                                <?php for($i=1;$i<=8;$i++): ?>
                                    <option value="Semester <?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="add_password" class="form-label fs-7 fw-medium text-muted">Default Password</label>
                            <input type="password" name="password" id="add_password" class="form-control" required placeholder="Min 6 characters">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="submit" class="btn btn-gradient-primary px-4">Create Student</button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT STUDENT MODAL ================= -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-labelledby="editStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="editStudentModalLabel">Edit Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="students.php" method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fs-7 fw-medium text-muted">Student ID (Readonly)</label>
                            <input type="text" id="edit_student_id" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-12">
                            <label for="edit_name" class="form-label fs-7 fw-medium text-muted">Full Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label for="edit_email" class="form-label fs-7 fw-medium text-muted">Email Address</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label for="edit_mobile" class="form-label fs-7 fw-medium text-muted">Mobile Number</label>
                            <input type="tel" name="mobile" id="edit_mobile" class="form-control" required pattern="[0-9]{10}">
                        </div>
                        <div class="col-12">
                            <label for="edit_department" class="form-label fs-7 fw-medium text-muted">Department</label>
                            <select name="department" id="edit_department" class="form-select" required>
                                <option value="Computer Science">Computer Science</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="Mechanical Engineering">Mechanical Engineering</option>
                                <option value="Civil Engineering">Civil Engineering</option>
                                <option value="Electronics & Communication">Electronics & Communication</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="edit_semester" class="form-label fs-7 fw-medium text-muted">Semester</label>
                            <select name="semester" id="edit_semester" class="form-select" required>
                                <?php for($i=1;$i<=8;$i++): ?>
                                    <option value="Semester <?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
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
    function openEditModal(student) {
        document.getElementById('edit_id').value = student.id;
        document.getElementById('edit_student_id').value = student.student_id;
        document.getElementById('edit_name').value = student.name;
        document.getElementById('edit_email').value = student.email;
        document.getElementById('edit_mobile').value = student.mobile;
        document.getElementById('edit_department').value = student.department;
        document.getElementById('edit_semester').value = student.semester;
        document.getElementById('edit_status').value = student.status;
        document.getElementById('edit_password').value = ''; // clear password input
        
        // Show modal
        const editModal = new bootstrap.Modal(document.getElementById('editStudentModal'));
        editModal.show();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
