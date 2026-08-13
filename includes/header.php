<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/db.php';

check_login();

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];
$userName = $_SESSION['name'] ?? 'User';
$userEmail = $_SESSION['email'] ?? '';
$userPhoto = $_SESSION['profile_photo'] ?? '';

// Default profile photo fallback
$photoPath = !empty($userPhoto) ? $pathPrefix . 'assets/uploads/' . $userPhoto : $pathPrefix . 'assets/images/default-avatar.svg';

// Fetch unread notifications count
$unreadCount = count_unread_notifications($pdo, $userId, $userRole);

// Fetch recent unread notifications for navbar dropdown
$notifStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND role = ? ORDER BY id DESC LIMIT 5");
$notifStmt->execute([$userId, $userRole]);
$recentNotifications = $notifStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Student Leave Management System</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $pathPrefix; ?>assets/css/styles.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="d-flex align-items-center justify-content-center py-4 border-bottom border-indigo-900">
            <span class="fs-4 fw-bold text-white"><i class="bi bi-mortarboard-fill me-2"></i>SmartLeave</span>
        </div>
        
        <div class="d-flex flex-column justify-content-between style-scrollbar" style="height: calc(100vh - 100px); overflow-y: auto;">
            <ul class="nav nav-pills flex-column mt-3">
                <!-- Role Specific Navigation -->
                <?php if ($userRole === 'student'): ?>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>student/dashboard.php" class="nav-link <?php echo ($activePage == 'dashboard') ? 'active' : ''; ?>">
                            <i class="bi bi-grid-fill"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>student/apply.php" class="nav-link <?php echo ($activePage == 'apply') ? 'active' : ''; ?>">
                            <i class="bi bi-pencil-square"></i> Apply Leave
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>student/history.php" class="nav-link <?php echo ($activePage == 'history') ? 'active' : ''; ?>">
                            <i class="bi bi-clock-history"></i> Leave History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>student/profile.php" class="nav-link <?php echo ($activePage == 'profile') ? 'active' : ''; ?>">
                            <i class="bi bi-person-fill-gear"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>student/notifications.php" class="nav-link <?php echo ($activePage == 'notifications') ? 'active' : ''; ?>">
                            <i class="bi bi-bell-fill"></i> Notifications
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge bg-danger ms-auto"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php elseif ($userRole === 'counselor'): ?>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>counselor/dashboard.php" class="nav-link <?php echo ($activePage == 'dashboard') ? 'active' : ''; ?>">
                            <i class="bi bi-grid-fill"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>counselor/pending.php" class="nav-link <?php echo ($activePage == 'pending') ? 'active' : ''; ?>">
                            <i class="bi bi-inboxes-fill"></i> Pending Leaves
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>counselor/students.php" class="nav-link <?php echo ($activePage == 'students') ? 'active' : ''; ?>">
                            <i class="bi bi-people-fill"></i> Students Roster
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>counselor/history.php" class="nav-link <?php echo ($activePage == 'history') ? 'active' : ''; ?>">
                            <i class="bi bi-check2-circle"></i> Approval History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>counselor/profile.php" class="nav-link <?php echo ($activePage == 'profile') ? 'active' : ''; ?>">
                            <i class="bi bi-person-fill-gear"></i> Profile Settings
                        </a>
                    </li>
                <?php elseif ($userRole === 'admin'): ?>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>admin/dashboard.php" class="nav-link <?php echo ($activePage == 'dashboard') ? 'active' : ''; ?>">
                            <i class="bi bi-grid-fill"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>admin/review.php" class="nav-link <?php echo ($activePage == 'review') ? 'active' : ''; ?>">
                            <i class="bi bi-shield-check"></i> Final Review
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>admin/students.php" class="nav-link <?php echo ($activePage == 'students') ? 'active' : ''; ?>">
                            <i class="bi bi-people-fill"></i> Manage Students
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>admin/counselors.php" class="nav-link <?php echo ($activePage == 'counselors') ? 'active' : ''; ?>">
                            <i class="bi bi-person-badge-fill"></i> Manage Counselors
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>admin/reports.php" class="nav-link <?php echo ($activePage == 'reports') ? 'active' : ''; ?>">
                            <i class="bi bi-file-earmark-bar-graph"></i> Leave Reports
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>admin/audit_logs.php" class="nav-link <?php echo ($activePage == 'audit_logs') ? 'active' : ''; ?>">
                            <i class="bi bi-list-columns-reverse"></i> Audit Logs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $pathPrefix; ?>admin/settings.php" class="nav-link <?php echo ($activePage == 'settings') ? 'active' : ''; ?>">
                            <i class="bi bi-gear-fill"></i> System Settings
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Logout Bottom -->
            <div class="p-3">
                <div class="card bg-indigo-950 border-0 text-white mb-2 p-2">
                    <div class="d-flex align-items-center gap-2">
                        <img src="<?php echo $photoPath; ?>" alt="Avatar" class="profile-pic-sm">
                        <div class="overflow-hidden">
                            <h6 class="mb-0 text-truncate"><?php echo sanitize($userName); ?></h6>
                            <small class="text-white-50 text-capitalize fs-7"><?php echo $userRole; ?></small>
                        </div>
                    </div>
                </div>
                <a href="<?php echo $pathPrefix; ?>logout.php" class="btn btn-outline-danger w-100"><i class="bi bi-box-arrow-left me-2"></i>Logout</a>
            </div>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="main-content">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg top-navbar">
            <div class="container-fluid">
                <!-- Toggle Menu for Mobile -->
                <button type="button" id="sidebarCollapse" class="btn btn-indigo-900 text-white d-lg-none me-3">
                    <i class="bi bi-list fs-4"></i>
                </button>
                
                <h4 class="mb-0 fw-semibold text-gradient-primary d-none d-sm-block">Leave Management Portal</h4>
                
                <div class="ms-auto d-flex align-items-center gap-3">
                    <!-- Dark mode toggle -->
                    <button type="button" class="btn btn-light rounded-circle shadow-sm" id="themeToggle" title="Toggle Theme">
                        <i class="bi bi-moon-stars-fill text-primary"></i>
                    </button>

                    <!-- Notifications Dropdown -->
                    <div class="dropdown">
                        <button type="button" class="btn btn-light rounded-circle shadow-sm notification-bell" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-bell-fill text-dark"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge bg-danger rounded-pill notification-count"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2" style="width: 320px;">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                <h6 class="mb-0 fw-semibold">Notifications</h6>
                                <a href="<?php echo ($userRole === 'student') ? $pathPrefix . 'student/notifications.php' : '#'; ?>" class="fs-7 text-decoration-none">View All</a>
                            </div>
                            <div class="dropdown-list-content mt-1" style="max-height: 250px; overflow-y: auto;">
                                <?php if (!empty($recentNotifications)): ?>
                                    <?php foreach ($recentNotifications as $notif): ?>
                                        <li>
                                            <a class="dropdown-item p-3 border-bottom rounded-2 <?php echo $notif['is_read'] ? '' : 'bg-light fw-medium'; ?>" href="<?php echo ($userRole === 'student') ? $pathPrefix . 'student/notifications.php' : '#'; ?>">
                                                <small class="text-muted d-block"><?php echo date('d M, h:i A', strtotime($notif['created_at'])); ?></small>
                                                <span class="fs-7 text-wrap"><?php echo sanitize($notif['message']); ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="text-center p-3 text-muted">No new notifications.</li>
                                <?php endif; ?>
                            </div>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
        
        <!-- Toast Notification Alert placeholder -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm glass-card mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm glass-card mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
