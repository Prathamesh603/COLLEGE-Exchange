<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = 'Dashboard';
$userId = getCurrentUserId();

// Get user stats
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM listings WHERE user_id = ?");
$stmt->execute([$userId]);
$myListingsCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
$stmt->execute([$userId]);
$wishlistCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("
    SELECT COUNT(*) as count FROM messages 
    WHERE to_user_id = ? AND is_read = 0
");
$stmt->execute([$userId]);
$unreadMessages = $stmt->fetch()['count'];

$stmt = $pdo->prepare("
    SELECT AVG(rating) as avg_rating, COUNT(*) as review_count 
    FROM reviews 
    WHERE to_user_id = ?
");
$stmt->execute([$userId]);
$ratingData = $stmt->fetch();

// Get my listings
$stmt = $pdo->prepare("
    SELECT l.*, 
           (SELECT file_path FROM listing_images WHERE listing_id = l.id AND is_primary = 1 LIMIT 1) as primary_image,
           (SELECT COUNT(*) FROM wishlist WHERE listing_id = l.id) as wishlist_count
    FROM listings l
    WHERE l.user_id = ?
    ORDER BY l.created_at DESC
    LIMIT 6
");
$stmt->execute([$userId]);
$myListings = $stmt->fetchAll();

// Get recent messages
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name as from_name, l.title as listing_title
    FROM messages m
    JOIN users u ON m.from_user_id = u.id
    LEFT JOIN listings l ON m.listing_id = l.id
    WHERE m.to_user_id = ?
    ORDER BY m.created_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentMessages = $stmt->fetchAll();

// Get recent notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$userId]);
$recentNotifications = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <h1 class="mb-4">Dashboard</h1>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <h3><?php echo $myListingsCount; ?></h3>
                <p>My Listings</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #198754 0%, #157347 100%);">
                <h3><?php echo $wishlistCount; ?></h3>
                <p>Wishlist Items</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #ffc107 0%, #ffb300 100%);">
                <h3><?php echo $unreadMessages; ?></h3>
                <p>Unread Messages</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #dc3545 0%, #bb2d3b 100%);">
                <h3><?php echo number_format($ratingData['avg_rating'] ?? 0, 1); ?></h3>
                <p>Average Rating (<?php echo $ratingData['review_count'] ?? 0; ?> reviews)</p>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- My Listings -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">My Listings</h5>
                    <a href="create_listing.php" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus"></i> Create New
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($myListings)): ?>
                        <p class="text-muted">You haven't created any listings yet.</p>
                        <a href="create_listing.php" class="btn btn-primary">Create Your First Listing</a>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($myListings as $listing): ?>
                                <div class="col-md-6">
                                    <div class="card listing-card">
                                        <div class="row g-0">
                                            <div class="col-4">
                                                <?php if ($listing['primary_image']): ?>
                                                    <img src="<?php echo escapeOutput($listing['primary_image']); ?>" 
                                                         class="img-fluid rounded-start" alt="<?php echo escapeOutput($listing['title']); ?>"
                                                         style="height: 100%; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-light d-flex align-items-center justify-content-center h-100">
                                                        <i class="bi bi-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-8">
                                                <div class="card-body p-2">
                                                    <h6 class="card-title mb-1">
                                                        <a href="listing.php?id=<?php echo $listing['id']; ?>" class="text-decoration-none">
                                                            <?php echo escapeOutput($listing['title']); ?>
                                                        </a>
                                                    </h6>
                                                    <p class="listing-price mb-1">₹<?php echo number_format($listing['price'], 2); ?></p>
                                                    <small class="text-muted d-block mb-2">
                                                        Status: 
                                                        <span class="badge bg-<?php echo $listing['status'] === 'Available' ? 'success' : 'secondary'; ?>">
                                                            <?php echo $listing['status']; ?>
                                                        </span>
                                                    </small>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="edit_listing.php?id=<?php echo $listing['id']; ?>" 
                                                           class="btn btn-outline-primary">Edit</a>
                                                        <a href="listing.php?id=<?php echo $listing['id']; ?>" 
                                                           class="btn btn-outline-info">View</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="listings.php?my=1" class="btn btn-outline-primary">View All My Listings</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Recent Messages -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Recent Messages</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recentMessages)): ?>
                        <p class="text-muted small">No messages yet.</p>
                    <?php else: ?>
                        <ul class="list-unstyled">
                            <?php foreach ($recentMessages as $msg): ?>
                                <li class="mb-2 pb-2 border-bottom">
                                    <a href="chat.php?with=<?php echo $msg['from_user_id']; ?>" class="text-decoration-none">
                                        <strong><?php echo escapeOutput($msg['from_name']); ?></strong>
                                        <?php if ($msg['listing_title']): ?>
                                            <small class="text-muted d-block">Re: <?php echo escapeOutput($msg['listing_title']); ?></small>
                                        <?php endif; ?>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($msg['created_at'])); ?></small>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="messages.php" class="btn btn-sm btn-outline-primary w-100">View All Messages</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Notifications -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Recent Notifications</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recentNotifications)): ?>
                        <p class="text-muted small">No notifications.</p>
                    <?php else: ?>
                        <ul class="list-unstyled">
                            <?php foreach ($recentNotifications as $notif): ?>
                                <li class="mb-2 pb-2 border-bottom">
                                    <a href="<?php echo $notif['link'] ? escapeOutput($notif['link']) : 'notifications.php'; ?>" 
                                       class="text-decoration-none">
                                        <small class="text-muted d-block"><?php echo escapeOutput($notif['message']); ?></small>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($notif['created_at'])); ?></small>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="notifications.php" class="btn btn-sm btn-outline-primary w-100">View All Notifications</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


