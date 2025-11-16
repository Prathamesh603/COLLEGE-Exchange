<?php
require_once __DIR__ . '/config/config.php';

$listingId = intval($_GET['id'] ?? 0);

// Get listing with seller info
$stmt = $pdo->prepare("
    SELECT l.*, u.full_name, u.email, u.year, u.course, u.phone,
           (SELECT AVG(rating) FROM reviews WHERE to_user_id = l.user_id) as seller_rating,
           (SELECT COUNT(*) FROM reviews WHERE to_user_id = l.user_id) as review_count
    FROM listings l
    JOIN users u ON l.user_id = u.id
    WHERE l.id = ? AND l.is_approved = 1 AND u.is_banned = 0
");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: index.php');
    exit;
}

// Get images
$stmt = $pdo->prepare("SELECT * FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, id ASC");
$stmt->execute([$listingId]);
$images = $stmt->fetchAll();

// Check if in wishlist
$inWishlist = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND listing_id = ?");
    $stmt->execute([getCurrentUserId(), $listingId]);
    $inWishlist = $stmt->fetch() !== false;
}

// Get related listings
$stmt = $pdo->prepare("
    SELECT l.*, 
           (SELECT file_path FROM listing_images WHERE listing_id = l.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM listings l
    WHERE l.category = ? AND l.id != ? AND l.status = 'Available' AND l.is_approved = 1
    LIMIT 4
");
$stmt->execute([$listing['category'], $listingId]);
$relatedListings = $stmt->fetchAll();

$pageTitle = $listing['title'];

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="listings.php?category=<?php echo urlencode($listing['category']); ?>"><?php echo escapeOutput($listing['category']); ?></a></li>
            <li class="breadcrumb-item active"><?php echo escapeOutput($listing['title']); ?></li>
        </ol>
    </nav>
    
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body">
                    <!-- Image Carousel -->
                    <?php if (!empty($images)): ?>
                        <div id="listingCarousel" class="carousel slide mb-4" data-bs-ride="carousel">
                            <div class="carousel-inner">
                                <?php foreach ($images as $index => $img): ?>
                                    <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                        <img src="<?php echo escapeOutput($img['file_path']); ?>" 
                                             class="d-block w-100" alt="Listing Image">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($images) > 1): ?>
                                <button class="carousel-control-prev" type="button" data-bs-target="#listingCarousel" data-bs-slide="prev">
                                    <span class="carousel-control-prev-icon"></span>
                                </button>
                                <button class="carousel-control-next" type="button" data-bs-target="#listingCarousel" data-bs-slide="next">
                                    <span class="carousel-control-next-icon"></span>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <h1><?php echo escapeOutput($listing['title']); ?></h1>
                    <p class="listing-price h3">₹<?php echo number_format($listing['price'], 2); ?></p>
                    
                    <div class="mb-3">
                        <span class="badge bg-primary"><?php echo escapeOutput($listing['category']); ?></span>
                        <span class="badge bg-info"><?php echo escapeOutput($listing['condition']); ?></span>
                        <span class="badge bg-<?php echo $listing['status'] === 'Available' ? 'success' : 'secondary'; ?>">
                            <?php echo $listing['status']; ?>
                        </span>
                    </div>
                    
                    <p class="text-muted">
                        <i class="bi bi-geo-alt"></i> <?php echo escapeOutput($listing['location'] ?? 'Campus'); ?>
                    </p>
                    
                    <hr>
                    
                    <h5>Description</h5>
                    <p><?php echo nl2br(escapeOutput($listing['description'])); ?></p>
                    
                    <hr>
                    
                    <div class="d-flex gap-2">
                        <?php if (isLoggedIn() && getCurrentUserId() != $listing['user_id']): ?>
                            <button class="btn btn-outline-danger wishlist-toggle <?php echo $inWishlist ? 'active' : ''; ?>" 
                                    data-listing-id="<?php echo $listingId; ?>">
                                <i class="bi bi-heart<?php echo $inWishlist ? '-fill' : ''; ?>"></i> 
                                <?php echo $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist'; ?>
                            </button>
                            <a href="chat.php?with=<?php echo $listing['user_id']; ?>&listing=<?php echo $listingId; ?>" 
                               class="btn btn-primary">
                                <i class="bi bi-chat"></i> Contact Seller
                            </a>
                            <a href="report.php?listing_id=<?php echo $listingId; ?>" class="btn btn-outline-warning">
                                <i class="bi bi-flag"></i> Report
                            </a>
                        <?php elseif (isLoggedIn() && getCurrentUserId() == $listing['user_id']): ?>
                            <a href="edit_listing.php?id=<?php echo $listingId; ?>" class="btn btn-primary">
                                <i class="bi bi-pencil"></i> Edit Listing
                            </a>
                            <?php if ($listing['status'] === 'Available'): ?>
                                <button class="btn btn-success mark-sold-btn" data-listing-id="<?php echo $listingId; ?>">
                                    <i class="bi bi-check-circle"></i> Mark as Sold
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-primary">Login to Contact Seller</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Related Listings -->
            <?php if (!empty($relatedListings)): ?>
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Related Listings</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($relatedListings as $related): ?>
                                <div class="col-6 col-md-3">
                                    <a href="listing.php?id=<?php echo $related['id']; ?>" class="text-decoration-none">
                                        <div class="card listing-card">
                                            <?php if ($related['primary_image']): ?>
                                                <img src="<?php echo escapeOutput($related['primary_image']); ?>" 
                                                     class="card-img-top" alt="<?php echo escapeOutput($related['title']); ?>">
                                            <?php endif; ?>
                                            <div class="card-body p-2">
                                                <h6 class="card-title text-dark small"><?php echo escapeOutput($related['title']); ?></h6>
                                                <p class="listing-price mb-0 small">₹<?php echo number_format($related['price'], 2); ?></p>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Seller Info Sidebar -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Seller Information</h5>
                </div>
                <div class="card-body">
                    <h6><?php echo escapeOutput($listing['full_name']); ?></h6>
                    <p class="text-muted small mb-2">
                        <?php if ($listing['course']): ?>
                            <?php echo escapeOutput($listing['course']); ?>
                        <?php endif; ?>
                        <?php if ($listing['year']): ?>
                            - Year <?php echo $listing['year']; ?>
                        <?php endif; ?>
                    </p>
                    
                    <?php if ($listing['seller_rating']): ?>
                        <div class="mb-2">
                            <span class="rating-stars">
                                <i class="bi bi-star-fill"></i> <?php echo number_format($listing['seller_rating'], 1); ?>
                            </span>
                            <small class="text-muted">(<?php echo $listing['review_count']; ?> reviews)</small>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isLoggedIn() && getCurrentUserId() != $listing['user_id']): ?>
                        <hr>
                        <p class="small mb-2"><strong>Contact:</strong></p>
                        <?php if ($listing['contact_pref'] === 'phone' || $listing['contact_pref'] === 'both'): ?>
                            <p class="small mb-1">
                                <i class="bi bi-telephone"></i> 
                                <?php echo escapeOutput($listing['phone'] ?? 'Not provided'); ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($listing['contact_pref'] === 'whatsapp' || $listing['contact_pref'] === 'both'): ?>
                            <p class="small mb-1">
                                <i class="bi bi-whatsapp"></i> 
                                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $listing['phone'] ?? ''); ?>" 
                                   target="_blank">WhatsApp</a>
                            </p>
                        <?php endif; ?>
                        <a href="chat.php?with=<?php echo $listing['user_id']; ?>&listing=<?php echo $listingId; ?>" 
                           class="btn btn-primary btn-sm w-100 mt-2">
                            <i class="bi bi-chat"></i> Send Message
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Listing Details -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Listing Details</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <td><strong>Posted:</strong></td>
                            <td><?php echo date('M j, Y', strtotime($listing['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Category:</strong></td>
                            <td><?php echo escapeOutput($listing['category']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Condition:</strong></td>
                            <td><?php echo escapeOutput($listing['condition']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Location:</strong></td>
                            <td><?php echo escapeOutput($listing['location'] ?? 'Campus'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


