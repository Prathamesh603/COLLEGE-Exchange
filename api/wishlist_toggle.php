<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$listingId = intval($_POST['listing_id'] ?? 0);
$userId = getCurrentUserId();
$csrfToken = $_POST['csrf_token'] ?? '';

if (!verifyCSRFToken($csrfToken)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

if (!$listingId) {
    echo json_encode(['success' => false, 'message' => 'Invalid listing ID']);
    exit;
}

// Check if already in wishlist
$stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND listing_id = ?");
$stmt->execute([$userId, $listingId]);
$exists = $stmt->fetch();

if ($exists) {
    // Remove from wishlist
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND listing_id = ?");
    $stmt->execute([$userId, $listingId]);
    echo json_encode(['success' => true, 'added' => false]);
} else {
    // Add to wishlist
    $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, listing_id) VALUES (?, ?)");
    $stmt->execute([$userId, $listingId]);
    echo json_encode(['success' => true, 'added' => true]);
}


