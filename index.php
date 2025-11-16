<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Home';

// Get featured listings (latest approved listings)
$stmt = $pdo->prepare("
    SELECT l.*, u.full_name, u.year, 
           (SELECT file_path FROM listing_images WHERE listing_id = l.id AND is_primary = 1 LIMIT 1) as primary_image,
           (SELECT AVG(rating) FROM reviews WHERE to_user_id = l.user_id) as seller_rating
    FROM listings l
    JOIN users u ON l.user_id = u.id
    WHERE l.status = 'Available' AND l.is_approved = 1 AND u.is_banned = 0
    ORDER BY l.created_at DESC
    LIMIT 8
");
$stmt->execute();
$featuredListings = $stmt->fetchAll();

// Get categories count
$stmt = $pdo->query("
    SELECT category, COUNT(*) as count 
    FROM listings 
    WHERE status = 'Available' AND is_approved = 1 
    GROUP BY category 
    ORDER BY count DESC
");
$categories = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-3">Welcome to CollegeOLX</h1>
                    <p class="lead mb-4">Buy and sell within your college community. Connect with fellow students and find great deals on campus.</p>
                    <form action="search.php" method="GET" class="d-flex mb-3">
                        <input type="text" class="form-control form-control-lg me-2" name="q" 
                               placeholder="Search for items..." required>
                        <button type="submit" class="btn btn-light btn-lg">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </form>
                </div>
                <div class="col-lg-6 text-center">
                    <i class="bi bi-shop-window" style="font-size: 10rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="mb-4">Browse by Category</h2>
            <div class="row g-3">
                <?php foreach ($categories as $cat): ?>
                    <div class="col-6 col-md-3 col-lg-2">
                        <a href="listings.php?category=<?php echo urlencode($cat['category']); ?>" 
                           class="text-decoration-none">
                            <div class="card text-center h-100 listing-card">
                                <div class="card-body">
                                    <i class="bi bi-tag-fill text-primary" style="font-size: 2rem;"></i>
                                    <h6 class="mt-2"><?php echo escapeOutput($cat['category']); ?></h6>
                                    <small class="text-muted"><?php echo $cat['count']; ?> items</small>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Listings -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Latest Listings</h2>
                <a href="listings.php" class="btn btn-outline-primary">View All</a>
            </div>
            <div class="row g-4">
                <?php if (empty($featuredListings)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">No listings available yet. Be the first to create one!</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($featuredListings as $listing): ?>
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="card listing-card h-100">
                                <a href="listing.php?id=<?php echo $listing['id']; ?>" class="text-decoration-none">
                                    <?php if ($listing['primary_image']): ?>
                                        <img src="<?php echo escapeOutput($listing['primary_image']); ?>" 
                                             class="card-img-top" alt="<?php echo escapeOutput($listing['title']); ?>"
                                             onerror="this.src='assets/images/placeholder.jpg'">
                                    <?php else: ?>
                                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                             style="height: 200px;">
                                            <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <h6 class="card-title text-dark"><?php echo escapeOutput($listing['title']); ?></h6>
                                        <p class="listing-price mb-1">₹<?php echo number_format($listing['price'], 2); ?></p>
                                        <p class="listing-location mb-2">
                                            <i class="bi bi-geo-alt"></i> <?php echo escapeOutput($listing['location'] ?? 'Campus'); ?>
                                        </p>
                                        <small class="text-muted">
                                            <i class="bi bi-person"></i> <?php echo escapeOutput($listing['full_name']); ?>
                                            <?php if ($listing['seller_rating']): ?>
                                                <span class="rating-stars">
                                                    <i class="bi bi-star-fill"></i> <?php echo number_format($listing['seller_rating'], 1); ?>
                                                </span>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose CollegeOLX?</h2>
            <div class="row g-4">
                <div class="col-md-4 text-center">
                    <i class="bi bi-shield-check text-primary" style="font-size: 3rem;"></i>
                    <h4 class="mt-3">Verified Students</h4>
                    <p>Only verified college email addresses can register and list items.</p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="bi bi-chat-dots text-primary" style="font-size: 3rem;"></i>
                    <h4 class="mt-3">Direct Messaging</h4>
                    <p>Chat directly with sellers and buyers within the platform.</p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="bi bi-star-fill text-primary" style="font-size: 3rem;"></i>
                    <h4 class="mt-3">Ratings & Reviews</h4>
                    <p>Rate and review sellers to build trust in the community.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


