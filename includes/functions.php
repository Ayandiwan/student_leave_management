<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. HTML Escaping Sanitize
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// 2. Auth Check
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function check_login() {
    if (!is_logged_in()) {
        header("Location: ../login.php");
        exit;
    }
}

function require_role($role) {
    check_login();
    if ($_SESSION['role'] !== $role) {
        // Forbidden
        http_response_code(403);
        echo "<div style='text-align:center; padding: 50px; font-family:sans-serif;'>";
        echo "<h2>403 - Forbidden Access</h2>";
        echo "<p>You do not have permission to access this page.</p>";
        echo "<p><a href='../login.php'>Go to Login</a></p>";
        echo "</div>";
        exit;
    }
}

// 3. System Notification Dispatch
function create_notification($pdo, $userId, $role, $message) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, role, message, is_read) VALUES (?, ?, ?, 0)");
        return $stmt->execute([$userId, $role, $message]);
    } catch (PDOException $e) {
        error_log("Notification Error: " . $e->getMessage());
        return false;
    }
}

// 4. Leave History Tracker
function log_leave_history($pdo, $leaveId, $actionBy, $role, $action, $remarks = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO leave_history (leave_id, action_by, role, action, remarks) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$leaveId, $actionBy, $role, $action, $remarks]);
    } catch (PDOException $e) {
        error_log("Leave History Error: " . $e->getMessage());
        return false;
    }
}

// 5. Activity Log (Audit Trail)
function log_activity($pdo, $userId, $role, $action, $details) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, role, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$userId, $role, $action, $details, $ip]);
    } catch (PDOException $e) {
        error_log("Activity Log Error: " . $e->getMessage());
        return false;
    }
}

// 6. Auto Leave ID Generator (e.g. LEAVE-2026-0001)
function generate_leave_code($pdo) {
    $year = date('Y');
    $prefix = "LEAVE-" . $year . "-";
    
    // Find highest ID in table to construct next serial number
    $stmt = $pdo->prepare("SELECT leave_code FROM leave_requests WHERE leave_code LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . "%"]);
    $row = $stmt->fetch();
    
    if ($row) {
        $lastSerial = intval(str_replace($prefix, "", $row['leave_code']));
        $nextSerial = str_pad($lastSerial + 1, 4, "0", STR_PAD_LEFT);
    } else {
        $nextSerial = "0001";
    }
    
    return $prefix . $nextSerial;
}

// 7. Secure File Upload Handler
function upload_file($file, $targetSubdir = 'uploads/') {
    $baseDir = __DIR__ . '/../assets/';
    $targetDir = $baseDir . $targetSubdir;
    
    // Ensure dir exists
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'message' => 'Upload error code: ' . $file['error']];
    }

    // File validation limits
    $maxSize = 5 * 1024 * 1024; // 5 MB
    $allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
    $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];

    if ($file['size'] > $maxSize) {
        return ['status' => false, 'message' => 'File size exceeds maximum 5MB limit.'];
    }

    // Validate extension
    $fileInfo = pathinfo($file['name']);
    $ext = strtolower($fileInfo['extension'] ?? '');
    if (!in_array($ext, $allowedExts)) {
        return ['status' => false, 'message' => 'Invalid file extension. Only PDF, JPG, JPEG, and PNG are allowed.'];
    }

    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedMimes)) {
        return ['status' => false, 'message' => 'Invalid file content. Upload rejected.'];
    }

    // Rename file to protect against overwrite and execution
    $newFileName = uniqid('cert_', true) . '.' . $ext;
    $destPath = $targetDir . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['status' => true, 'fileName' => $newFileName];
    } else {
        return ['status' => false, 'message' => 'Failed to save the file. Check server permissions.'];
    }
}

// 8. Pagination Helper
function get_pagination_data($pdo, $countQuery, $params = [], $limit = 10, $pageParam = 'page') {
    $page = isset($_GET[$pageParam]) ? (int)$_GET[$pageParam] : 1;
    if ($page < 1) $page = 1;

    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalRecords = (int)$stmt->fetchColumn();

    $totalPages = ceil($totalRecords / $limit);
    if ($totalPages < 1) $totalPages = 1;
    if ($page > $totalPages) $page = $totalPages;

    $offset = ($page - 1) * $limit;

    return [
        'limit' => $limit,
        'offset' => $offset,
        'page' => $page,
        'total_pages' => $totalPages,
        'total_records' => $totalRecords
    ];
}

// Helper to draw Pagination buttons
function render_pagination($page, $totalPages, $urlParams = []) {
    if ($totalPages <= 1) return;
    
    // Construct query string
    $queryString = "";
    if (!empty($urlParams)) {
        unset($urlParams['page']); // page is set dynamically
        $queryString = "&" . http_build_query($urlParams);
    }
    
    echo '<nav aria-label="Page navigation">';
    echo '<ul class="pagination justify-content-center">';
    
    // Previous Page
    $prevClass = ($page <= 1) ? 'disabled' : '';
    $prevPage = ($page > 1) ? $page - 1 : 1;
    echo '<li class="page-item ' . $prevClass . '"><a class="page-link" href="?page=' . $prevPage . $queryString . '">Previous</a></li>';
    
    // Number Links
    for ($i = 1; $i <= $totalPages; $i++) {
        $activeClass = ($i === $page) ? 'active' : '';
        echo '<li class="page-item ' . $activeClass . '"><a class="page-link" href="?page=' . $i . $queryString . '">' . $i . '</a></li>';
    }
    
    // Next Page
    $nextClass = ($page >= $totalPages) ? 'disabled' : '';
    $nextPage = ($page < $totalPages) ? $page + 1 : $totalPages;
    echo '<li class="page-item ' . $nextClass . '"><a class="page-link" href="?page=' . $nextPage . $queryString . '">Next</a></li>';
    
    echo '</ul>';
    echo '</nav>';
}

// 9. Fetch Notifications Count
function count_unread_notifications($pdo, $userId, $role) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND role = ? AND is_read = 0");
    $stmt->execute([$userId, $role]);
    return $stmt->fetchColumn();
}
?>
