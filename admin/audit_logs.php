<?php
$pathPrefix = '../';
$activePage = 'audit_logs';
require_once __DIR__ . '/../includes/header.php';

require_role('admin');

// Filter parameters
$role = sanitize($_GET['role'] ?? '');
$search = sanitize($_GET['search'] ?? '');

$conditions = ["1=1"];
$params = [];

if (!empty($role)) {
    $conditions[] = "al.role = :role";
    $params[':role'] = $role;
}
if (!empty($search)) {
    $conditions[] = "(al.action LIKE :search OR al.details LIKE :search OR al.ip_address LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$whereClause = implode(" AND ", $conditions);

// Count
$countQuery = "SELECT COUNT(*) FROM activity_logs al WHERE $whereClause";
$pagination = get_pagination_data($pdo, $countQuery, $params, 12); // 12 logs per page

// Query
$dataQuery = "SELECT al.*, 
    CASE 
        WHEN al.role = 'student' THEN s.name
        WHEN al.role = 'counselor' THEN c.name
        WHEN al.role = 'admin' THEN a.name
        ELSE 'System'
    END as actor_name
    FROM activity_logs al
    LEFT JOIN students s ON al.user_id = s.id AND al.role = 'student'
    LEFT JOIN counselors c ON al.user_id = c.id AND al.role = 'counselor'
    LEFT JOIN admins a ON al.user_id = a.id AND al.role = 'admin'
    WHERE $whereClause 
    ORDER BY al.id DESC 
    LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($dataQuery);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();
?>

<div class="container-fluid py-2 animate-fade-in">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold"><i class="bi bi-list-columns-reverse text-indigo-500 me-2"></i>System Audit Logs</h2>
            <p class="text-muted">Security and activity monitoring log trail of student leave management system.</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="audit_logs.php" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label fs-7 fw-medium text-muted">Search Action / Details / IP Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="search" class="form-control border-start-0" placeholder="e.g. Login or 127.0.0.1" value="<?php echo sanitize($search); ?>">
                </div>
            </div>

            <div class="col-md-3">
                <label for="role" class="form-label fs-7 fw-medium text-muted">Filter By Role</label>
                <select name="role" id="role" class="form-select">
                    <option value="">All Roles</option>
                    <option value="student" <?php echo ($role === 'student') ? 'selected' : ''; ?>>Student</option>
                    <option value="counselor" <?php echo ($role === 'counselor') ? 'selected' : ''; ?>>Counselor</option>
                    <option value="admin" <?php echo ($role === 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end gap-2 ms-auto">
                <button type="submit" class="btn btn-primary px-3 py-2 w-100"><i class="bi bi-filter me-1"></i>Filter</button>
                <a href="audit_logs.php" class="btn btn-light px-3 py-2 w-100">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table List -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Log ID</th>
                        <th>User Name</th>
                        <th>User Role</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>IP Address</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <?php 
                            $roleClass = ($log['role'] === 'admin') ? 'bg-warning-subtle text-warning-emphasis' : (($log['role'] === 'counselor') ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary');
                            if (empty($log['role'])) $roleClass = 'bg-secondary-subtle text-secondary';
                            ?>
                            <tr>
                                <td class="fw-bold">#<?php echo $log['id']; ?></td>
                                <td><?php echo sanitize($log['actor_name']); ?></td>
                                <td><span class="badge <?php echo $roleClass; ?> text-capitalize px-2 py-1"><?php echo $log['role'] ?? 'System'; ?></span></td>
                                <td><strong class="text-indigo-900 dark-text-white fs-7"><?php echo sanitize($log['action']); ?></strong></td>
                                <td><span class="fs-7 text-dark-emphasis"><?php echo sanitize($log['details']); ?></span></td>
                                <td><code><?php echo sanitize($log['ip_address']); ?></code></td>
                                <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($log['created_at'])); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No audit logs found.</td>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
