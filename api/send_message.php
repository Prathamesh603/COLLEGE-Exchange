<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$toUserId = intval($_POST['to_user_id'] ?? 0);
$listingId = intval($_POST['listing_id'] ?? 0);
$messageText = sanitizeInput($_POST['message_text'] ?? '');
$userId = getCurrentUserId();
$csrfToken = $_POST['csrf_token'] ?? '';

if (!verifyCSRFToken($csrfToken)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

if (empty($messageText) || !$toUserId) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO messages (from_user_id, to_user_id, listing_id, message_text) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $toUserId, $listingId ?: null, $messageText]);
    
    // Create notification
    createNotification($toUserId, 'message', 
        "New message from " . $_SESSION['full_name'], 
        "chat.php?with=$userId");
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to send message']);
}


