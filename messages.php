<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = 'Messages';
$userId = getCurrentUserId();

// Get all conversations
$stmt = $pdo->prepare("
    SELECT DISTINCT 
        CASE 
            WHEN m.from_user_id = ? THEN m.to_user_id 
            ELSE m.from_user_id 
        END as other_user_id,
        u.full_name, u.profile_pic,
        (SELECT message_text FROM messages 
         WHERE (from_user_id = ? AND to_user_id = other_user_id) 
            OR (from_user_id = other_user_id AND to_user_id = ?)
         ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages 
         WHERE (from_user_id = ? AND to_user_id = other_user_id) 
            OR (from_user_id = other_user_id AND to_user_id = ?)
         ORDER BY created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages 
         WHERE to_user_id = ? AND from_user_id = other_user_id AND is_read = 0) as unread_count
    FROM messages m
    JOIN users u ON (CASE WHEN m.from_user_id = ? THEN m.to_user_id ELSE m.from_user_id END) = u.id
    WHERE m.from_user_id = ? OR m.to_user_id = ?
    ORDER BY last_message_time DESC
");
$stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId]);
$conversations = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <h1 class="mb-4"><i class="bi bi-envelope"></i> Messages</h1>
    
    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Conversations</h5>
                </div>
                <div class="list-group list-group-flush">
                    <?php if (empty($conversations)): ?>
                        <div class="list-group-item text-center text-muted py-5">
                            No messages yet. Start a conversation from a listing!
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversations as $conv): ?>
                            <a href="chat.php?with=<?php echo $conv['other_user_id']; ?>" 
                               class="list-group-item list-group-item-action <?php echo (isset($_GET['with']) && $_GET['with'] == $conv['other_user_id']) ? 'active' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo escapeOutput($conv['full_name']); ?></h6>
                                        <p class="mb-1 small text-muted"><?php echo escapeOutput($conv['last_message'] ?? 'No messages'); ?></p>
                                        <small class="text-muted">
                                            <?php echo $conv['last_message_time'] ? date('M j, g:i A', strtotime($conv['last_message_time'])) : ''; ?>
                                        </small>
                                    </div>
                                    <?php if ($conv['unread_count'] > 0): ?>
                                        <span class="badge bg-danger"><?php echo $conv['unread_count']; ?></span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <?php if (isset($_GET['with'])): ?>
                <?php include 'chat.php'; ?>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-chat-dots text-muted" style="font-size: 4rem;"></i>
                        <p class="text-muted mt-3">Select a conversation to view messages</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


