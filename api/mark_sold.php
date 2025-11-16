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

// Verify ownership
$stmt = $pdo->prepare("SELECT user_id FROM listings WHERE id = ?");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing || $listing['user_id'] != $userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Mark as sold
$stmt = $pdo->prepare("UPDATE listings SET status = 'Sold' WHERE id = ?");
$stmt->execute([$listingId]);

// Notify wishlist users
$stmt = $pdo->prepare("SELECT user_id FROM wishlist WHERE listing_id = ?");
$stmt->execute([$listingId]);
$wishlistUsers = $stmt->fetchAll();

foreach ($wishlistUsers as $wishlistUser) {
    createNotification($wishlistUser['user_id'], 'wishlist', 
        "A listing in your wishlist has been marked as sold", 
        "listing.php?id=$listingId");
}

echo json_encode(['success' => true]);


