<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

header('Content-Type: application/json');

$withUserId = intval($_GET['with'] ?? 0);
$userId = getCurrentUserId();

if (!$withUserId) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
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
$stmt->execute([$userId, $withUserId, $withUserId, $userId]);
$messages = $stmt->fetchAll();

// Mark as read
$stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE to_user_id = ? AND from_user_id = ?");
$stmt->execute([$userId, $withUserId]);

echo json_encode(['success' => true, 'messages' => $messages]);


