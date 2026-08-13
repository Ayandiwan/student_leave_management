<?php
$pathPrefix = '../';
$activePage = 'notifications';
require_once __DIR__ . '/../includes/header.php';

require_role('student');

$studentId = $_SESSION['user_id'];

// Handle Mark All as Read Action
if (isset($_GET['action']) && $_GET['action'] === 'mark_all_read') {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND role = 'student'");
    $stmt->execute([$studentId]);
    $_SESSION['success_message'] = "All notifications marked as read.";
    header("Location: notifications.php");
    exit;
}

// Fetch all notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND role = 'student' ORDER BY id DESC");
$stmt->execute([$studentId]);
$notifications = $stmt->fetchAll();
?>

<div class="container-fluid py-2 animate-fade-in">
    <!-- Header -->
    <div class="row mb-4 border-bottom pb-3">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="fw-bold"><i class="bi bi-bell-fill text-warning me-2"></i>Notification Center</h2>
                <p class="text-muted mb-0">Stay updated on your leave application review stages</p>
            </div>
            <?php if ($unreadCount > 0): ?>
                <a href="notifications.php?action=mark_all_read" class="btn btn-outline-primary"><i class="bi bi-check2-all me-1"></i>Mark All as Read</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Notification List -->
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card glass-card p-4">
                <div class="list-group list-group-flush">
                    <?php if (!empty($notifications)): ?>
                        <?php foreach ($notifications as $notif): ?>
                            <div class="list-group-item bg-transparent px-0 py-3 border-bottom d-flex align-items-start gap-3 <?php echo $notif['is_read'] ? 'opacity-75' : ''; ?>">
                                <!-- Icon status indicator -->
                                <span class="badge rounded-circle p-2.5 <?php echo $notif['is_read'] ? 'bg-secondary-subtle text-secondary' : 'bg-primary-subtle text-primary animate-pulse'; ?>">
                                    <i class="bi <?php echo $notif['is_read'] ? 'bi-envelope-open-fill' : 'bi-envelope-fill'; ?>"></i>
                                </span>
                                
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap">
                                        <span class="<?php echo $notif['is_read'] ? 'text-muted' : 'fw-semibold text-dark-emphasis'; ?> fs-6">
                                            <?php echo sanitize($notif['message']); ?>
                                        </span>
                                        <small class="text-muted fs-8"><?php echo date('d M Y, h:i A', strtotime($notif['created_at'])); ?></small>
                                    </div>
                                    <?php if (!$notif['is_read']): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis fs-8 mt-1">Unread</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-bell-slash fs-1 d-block mb-3"></i>
                            <h5 class="fw-semibold">No Notifications Yet</h5>
                            <p class="fs-7 mb-0">We will notify you here when your leave applications are updated.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
