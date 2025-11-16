<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$userId = getCurrentUserId();
$otherUserId = intval($_GET['with'] ?? 0);
$listingId = intval($_GET['listing'] ?? 0);

if (!$otherUserId) {
    header('Location: messages.php');
    exit;
}

// Get other user info
$stmt = $pdo->prepare("SELECT id, full_name, profile_pic FROM users WHERE id = ?");
$stmt->execute([$otherUserId]);
$otherUser = $stmt->fetch();

if (!$otherUser) {
    header('Location: messages.php');
    exit;
}

// Get messages
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name as from_name
    FROM messages m
    JOIN users u ON m.from_user_id = u.id
    WHERE (m.from_user_id = ? AND m.to_user_id = ?) OR (m.from_user_id = ? AND m.to_user_id = ?)
    ORDER BY m.created_at ASC
");
$stmt->execute([$userId, $otherUserId, $otherUserId, $userId]);
$messages = $stmt->fetchAll();

// Mark messages as read
$stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE to_user_id = ? AND from_user_id = ?");
$stmt->execute([$userId, $otherUserId]);

$pageTitle = 'Chat with ' . $otherUser['full_name'];

// Handle message send (AJAX will handle this, but provide fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_text'])) {
    $messageText = sanitizeInput($_POST['message_text'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrfToken) && !empty($messageText)) {
        $stmt = $pdo->prepare("
            INSERT INTO messages (from_user_id, to_user_id, listing_id, message_text) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $otherUserId, $listingId ?: null, $messageText]);
        
        // Create notification
        createNotification($otherUserId, 'message', "New message from " . $_SESSION['full_name'], "chat.php?with=$userId");
        
        header('Location: chat.php?with=' . $otherUserId . ($listingId ? '&listing=' . $listingId : ''));
        exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">
                    <i class="bi bi-person-circle"></i> 
                    <?php echo escapeOutput($otherUser['full_name']); ?>
                </h5>
            </div>
            <a href="messages.php" class="btn btn-sm btn-outline-secondary">Back to Messages</a>
        </div>
        <div class="card-body p-0">
            <!-- Messages Container -->
            <div id="chatMessages" class="p-3" style="height: 500px; overflow-y: auto; background-color: #f8f9fa;" 
                 data-user-id="<?php echo $otherUserId; ?>">
                <?php foreach ($messages as $msg): ?>
                    <div class="chat-message <?php echo $msg['from_user_id'] == $userId ? 'sent' : 'received'; ?>">
                        <p class="mb-1"><?php echo nl2br(escapeOutput($msg['message_text'])); ?></p>
                        <small class="opacity-75"><?php echo date('g:i A', strtotime($msg['created_at'])); ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Message Form -->
            <div class="card-footer">
                <form id="chatForm" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="input-group">
                        <input type="text" class="form-control" id="messageText" name="message_text" 
                               placeholder="Type a message..." required>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send"></i> Send
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
// Auto-scroll to bottom
document.getElementById('chatMessages').scrollTop = document.getElementById('chatMessages').scrollHeight;
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>


