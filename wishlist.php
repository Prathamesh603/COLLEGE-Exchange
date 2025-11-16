<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = 'My Wishlist';
$userId = getCurrentUserId();

// Get wishlist items
$stmt = $pdo->prepare("
    SELECT l.*, w.added_at, u.full_name,
           (SELECT file_path FROM listing_images WHERE listing_id = l.id AND is_primary = 1 LIMIT 1) as primary_image,
           (SELECT AVG(rating) FROM reviews WHERE to_user_id = l.user_id) as seller_rating
    FROM wishlist w
    JOIN listings l ON w.listing_id = l.id
    JOIN users u ON l.user_id = u.id
    WHERE w.user_id = ? AND l.status = 'Available' AND l.is_approved = 1
    ORDER BY w.added_at DESC
");
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <h1 class="mb-4"><i class="bi bi-heart-fill text-danger"></i> My Wishlist</h1>
    
    <?php if (empty($wishlistItems)): ?>
        <div class="alert alert-info">
            <h5>Your wishlist is empty</h5>
            <p>Start browsing listings and add items you like to your wishlist!</p>
            <a href="listings.php" class="btn btn-primary">Browse Listings</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($wishlistItems as $item): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card listing-card h-100">
                        <a href="listing.php?id=<?php echo $item['id']; ?>" class="text-decoration-none">
                            <?php if ($item['primary_image']): ?>
                                <img src="<?php echo escapeOutput($item['primary_image']); ?>" 
                                     class="card-img-top" alt="<?php echo escapeOutput($item['title']); ?>">
                            <?php else: ?>
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                     style="height: 200px;">
                                    <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h6 class="card-title text-dark"><?php echo escapeOutput($item['title']); ?></h6>
                                <p class="listing-price mb-1">₹<?php echo number_format($item['price'], 2); ?></p>
                                <p class="listing-location mb-2 small">
                                    <i class="bi bi-geo-alt"></i> <?php echo escapeOutput($item['location'] ?? 'Campus'); ?>
                                </p>
                                <small class="text-muted">
                                    Added <?php echo date('M j, Y', strtotime($item['added_at'])); ?>
                                </small>
                            </div>
                        </a>
                        <div class="card-footer">
                            <button class="btn btn-sm btn-outline-danger wishlist-toggle active w-100" 
                                    data-listing-id="<?php echo $item['id']; ?>">
                                <i class="bi bi-heart-fill"></i> Remove from Wishlist
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


