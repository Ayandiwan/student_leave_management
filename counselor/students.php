<?php
$pathPrefix = '../';
$activePage = 'students';
require_once __DIR__ . '/../includes/header.php';

require_role('counselor');

$counselorDept = $_SESSION['department'];

// Filter parameters
$search = sanitize($_GET['search'] ?? '');
$semester = sanitize($_GET['semester'] ?? '');

// Base conditions
$conditions = ["s.department = :department"];
$params = [':department' => $counselorDept];

if (!empty($search)) {
    $conditions[] = "(s.name LIKE :search OR s.student_id LIKE :search OR s.email LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if (!empty($semester)) {
    $conditions[] = "s.semester = :semester";
    $params[':semester'] = $semester;
}

$whereClause = implode(" AND ", $conditions);

// Count
$countQuery = "SELECT COUNT(*) FROM students s WHERE $whereClause";
$pagination = get_pagination_data($pdo, $countQuery, $params, 10);

// Fetch students with leave application counts
$dataQuery = "SELECT s.*, COUNT(lr.id) as total_applied 
    FROM students s 
    LEFT JOIN leave_requests lr ON s.id = lr.student_id 
    WHERE $whereClause 
    GROUP BY s.id 
    ORDER BY s.student_id ASC 
    LIMIT :limit OFFSET :offset";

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
        <div class="col-12">
            <h2 class="fw-bold"><i class="bi bi-people-fill text-indigo-500 me-2"></i>Students Roster</h2>
            <p class="text-muted">Roster of students registered under <b><?php echo sanitize($counselorDept); ?></b></p>
        </div>
    </div>

    <!-- Filters -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="students.php" class="row g-3">
            <!-- Search -->
            <div class="col-md-4">
                <label for="search" class="form-label fs-7 fw-medium text-muted">Search Student Name / ID / Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="search" class="form-control border-start-0" placeholder="e.g. John or STU1001" value="<?php echo sanitize($search); ?>">
                </div>
            </div>

            <!-- Semester -->
            <div class="col-md-3">
                <label for="semester" class="form-label fs-7 fw-medium text-muted">Semester</label>
                <select name="semester" id="semester" class="form-select">
                    <option value="">All Semesters</option>
                    <?php for ($i=1; $i<=8; $i++): ?>
                        <option value="Semester <?php echo $i; ?>" <?php echo ($semester === "Semester $i") ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="col-md-3 d-flex align-items-end gap-2 ms-auto">
                <button type="submit" class="btn btn-primary px-4 py-2 w-100"><i class="bi bi-filter me-1"></i>Filter</button>
                <a href="students.php" class="btn btn-light px-4 py-2 w-100">Reset</a>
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
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>Semester</th>
                        <th>Total Applied</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($students)): ?>
                        <?php foreach ($students as $stu): ?>
                            <?php 
                            $avatar = !empty($stu['profile_photo']) ? $pathPrefix . 'assets/uploads/' . $stu['profile_photo'] : $pathPrefix . 'assets/images/default-avatar.svg';
                            ?>
                            <tr>
                                <td><img src="<?php echo $avatar; ?>" alt="Avatar" class="profile-pic-sm"></td>
                                <td class="fw-bold"><?php echo sanitize($stu['student_id']); ?></td>
                                <td><?php echo sanitize($stu['name']); ?></td>
                                <td><?php echo sanitize($stu['email']); ?></td>
                                <td><?php echo sanitize($stu['mobile']); ?></td>
                                <td><?php echo sanitize($stu['semester']); ?></td>
                                <td><span class="badge bg-indigo-100 text-indigo-800"><?php echo $stu['total_applied']; ?> Leave(s)</span></td>
                                <td>
                                    <?php if ($stu['status'] === 'Active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger">Suspended</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-1 d-block mb-2"></i>
                                <span>No students found in this department matching the query.</span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            <?php render_pagination($pagination['page'], $pagination['total_pages'], $_GET); ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
