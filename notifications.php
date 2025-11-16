<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = 'Notifications';
$userId = getCurrentUserId();

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$userId]);
    header('Location: notifications.php');
    exit;
}

// Mark single as read
if (isset($_GET['mark_read'])) {
    $notifId = intval($_GET['mark_read']);
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notifId, $userId]);
    header('Location: notifications.php');
    exit;
}

// Get notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC
    LIMIT 50
");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="bi bi-bell"></i> Notifications</h1>
        <?php if (!empty($notifications)): ?>
            <a href="?mark_all_read=1" class="btn btn-outline-primary">Mark All as Read</a>
        <?php endif; ?>
    </div>
    
    <?php if (empty($notifications)): ?>
        <div class="alert alert-info">
            <h5>No notifications</h5>
            <p>You're all caught up! You'll see notifications here when you receive messages, ratings, or updates.</p>
        </div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($notifications as $notif): ?>
                <a href="<?php echo $notif['link'] ? escapeOutput($notif['link']) : '#'; ?>" 
                   class="list-group-item list-group-item-action <?php echo $notif['is_read'] ? '' : 'active'; ?>">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <h6 class="mb-1">
                                <?php if (!$notif['is_read']): ?>
                                    <span class="badge bg-primary">New</span>
                                <?php endif; ?>
                                <?php echo escapeOutput($notif['message']); ?>
                            </h6>
                            <small class="text-muted">
                                <?php echo date('M j, Y g:i A', strtotime($notif['created_at'])); ?>
                            </small>
                        </div>
                        <?php if (!$notif['is_read']): ?>
                            <a href="?mark_read=<?php echo $notif['id']; ?>" class="btn btn-sm btn-outline-secondary ms-2">
                                Mark Read
                            </a>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


