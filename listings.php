<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Browse Listings';

// Get filters
$category = $_GET['category'] ?? '';
$search = sanitizeInput($_GET['q'] ?? '');
$minPrice = floatval($_GET['min_price'] ?? 0);
$maxPrice = floatval($_GET['max_price'] ?? 0);
$condition = $_GET['condition'] ?? '';
$sort = $_GET['sort'] ?? 'latest';
$page = max(1, intval($_GET['page'] ?? 1));
$myListings = isset($_GET['my']) && isLoggedIn();

// Build query
$where = ["l.is_approved = 1", "u.is_banned = 0"];
$params = [];

if ($myListings && isLoggedIn()) {
    $where[] = "l.user_id = ?";
    $params[] = getCurrentUserId();
} else {
    $where[] = "l.status = 'Available'";
}

if (!empty($category)) {
    $where[] = "l.category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $where[] = "(l.title LIKE ? OR l.description LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($minPrice > 0) {
    $where[] = "l.price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice > 0) {
    $where[] = "l.price <= ?";
    $params[] = $maxPrice;
}

if (!empty($condition)) {
    $where[] = "l.condition = ?";
    $params[] = $condition;
}

$whereClause = implode(' AND ', $where);

// Sorting
$orderBy = "l.created_at DESC";
switch ($sort) {
    case 'price_asc':
        $orderBy = "l.price ASC";
        break;
    case 'price_desc':
        $orderBy = "l.price DESC";
        break;
    case 'latest':
    default:
        $orderBy = "l.created_at DESC";
        break;
}

// Get total count
$countSql = "SELECT COUNT(*) as total FROM listings l JOIN users u ON l.user_id = u.id WHERE $whereClause";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$totalItems = $stmt->fetch()['total'];
$totalPages = ceil($totalItems / ITEMS_PER_PAGE);

// Get listings
$offset = ($page - 1) * ITEMS_PER_PAGE;
$sql = "
    SELECT l.*, u.full_name, u.year,
           (SELECT file_path FROM listing_images WHERE listing_id = l.id AND is_primary = 1 LIMIT 1) as primary_image,
           (SELECT AVG(rating) FROM reviews WHERE to_user_id = l.user_id) as seller_rating
    FROM listings l
    JOIN users u ON l.user_id = u.id
    WHERE $whereClause
    ORDER BY $orderBy
    LIMIT ? OFFSET ?
";
$params[] = ITEMS_PER_PAGE;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="listings.php" id="filterForm">
                        <?php if ($myListings): ?>
                            <input type="hidden" name="my" value="1">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="q" class="form-label">Search</label>
                            <input type="text" class="form-control" id="q" name="q" 
                                   value="<?php echo escapeOutput($search); ?>" placeholder="Search...">
                        </div>
                        
                        <div class="mb-3">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $key => $value): ?>
                                    <option value="<?php echo escapeOutput($key); ?>" 
                                            <?php echo $category === $key ? 'selected' : ''; ?>>
                                        <?php echo escapeOutput($value); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="condition" class="form-label">Condition</label>
                            <select class="form-select" id="condition" name="condition">
                                <option value="">All Conditions</option>
                                <option value="New" <?php echo $condition === 'New' ? 'selected' : ''; ?>>New</option>
                                <option value="Like New" <?php echo $condition === 'Like New' ? 'selected' : ''; ?>>Like New</option>
                                <option value="Used" <?php echo $condition === 'Used' ? 'selected' : ''; ?>>Used</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Price Range</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="number" class="form-control" name="min_price" 
                                           value="<?php echo $minPrice > 0 ? $minPrice : ''; ?>" 
                                           placeholder="Min" step="0.01" min="0">
                                </div>
                                <div class="col-6">
                                    <input type="number" class="form-control" name="max_price" 
                                           value="<?php echo $maxPrice > 0 ? $maxPrice : ''; ?>" 
                                           placeholder="Max" step="0.01" min="0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="listings.php" class="btn btn-outline-secondary">Clear</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Listings -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><?php echo $myListings ? 'My Listings' : 'Browse Listings'; ?></h2>
                <div>
                    <label for="sort" class="form-label me-2">Sort:</label>
                    <select class="form-select form-select-sm d-inline-block" id="sort" name="sort" style="width: auto;" onchange="updateSort(this.value)">
                        <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest</option>
                        <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                    </select>
                </div>
            </div>
            
            <!-- Active Filters -->
            <?php if ($category || $search || $minPrice > 0 || $maxPrice > 0 || $condition): ?>
                <div class="mb-3">
                    <strong>Active Filters:</strong>
                    <?php if ($category): ?>
                        <span class="filter-chip active">Category: <?php echo escapeOutput($category); ?></span>
                    <?php endif; ?>
                    <?php if ($search): ?>
                        <span class="filter-chip active">Search: <?php echo escapeOutput($search); ?></span>
                    <?php endif; ?>
                    <?php if ($condition): ?>
                        <span class="filter-chip active">Condition: <?php echo escapeOutput($condition); ?></span>
                    <?php endif; ?>
                    <?php if ($minPrice > 0 || $maxPrice > 0): ?>
                        <span class="filter-chip active">
                            Price: ₹<?php echo $minPrice > 0 ? number_format($minPrice) : '0'; ?> - 
                            ₹<?php echo $maxPrice > 0 ? number_format($maxPrice) : '∞'; ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- Results -->
            <?php if (empty($listings)): ?>
                <div class="alert alert-info">
                    No listings found. <?php if (!isLoggedIn()): ?><a href="register.php">Register</a> to create the first listing!<?php endif; ?>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($listings as $listing): ?>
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
                                        <p class="listing-location mb-2 small">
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
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function updateSort(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', value);
    window.location.href = url.toString();
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>


