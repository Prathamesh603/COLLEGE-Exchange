<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Manage Listings';

// Handle actions
if (isset($_POST['action'])) {
    $listingId = intval($_POST['listing_id'] ?? 0);
    $action = $_POST['action'];
    $adminId = getCurrentUserId();
    
    if ($listingId) {
        switch ($action) {
            case 'approve':
                $stmt = $pdo->prepare("UPDATE listings SET is_approved = 1 WHERE id = ?");
                $stmt->execute([$listingId]);
                $stmt = $pdo->prepare("INSERT INTO admin_actions (admin_user_id, action, target_type, target_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$adminId, 'approved_listing', 'listing', $listingId]);
                break;
            case 'reject':
                $stmt = $pdo->prepare("DELETE FROM listings WHERE id = ?");
                $stmt->execute([$listingId]);
                $stmt = $pdo->prepare("INSERT INTO admin_actions (admin_user_id, action, target_type, target_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$adminId, 'rejected_listing', 'listing', $listingId]);
                break;
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM listings WHERE id = ?");
                $stmt->execute([$listingId]);
                $stmt = $pdo->prepare("INSERT INTO admin_actions (admin_user_id, action, target_type, target_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$adminId, 'deleted_listing', 'listing', $listingId]);
                break;
        }
    }
    header('Location: listings.php');
    exit;
}

// Get listings
$filter = $_GET['filter'] ?? 'pending';
$where = [];
$params = [];

if ($filter === 'pending') {
    $where[] = "is_approved = 0";
} elseif ($filter === 'approved') {
    $where[] = "is_approved = 1";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$sql = "
    SELECT l.*, u.full_name, u.email
    FROM listings l
    JOIN users u ON l.user_id = u.id
    $whereClause
    ORDER BY l.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<main class="container-fluid my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'sidebar.php'; ?>
        </div>
        <div class="col-md-9">
            <h1 class="mb-4">Manage Listings</h1>
            
            <!-- Filter Tabs -->
            <ul class="nav nav-tabs mb-4">
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter === 'pending' ? 'active' : ''; ?>" href="?filter=pending">
                        Pending Approval
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter === 'approved' ? 'active' : ''; ?>" href="?filter=approved">
                        Approved
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>" href="?filter=all">
                        All Listings
                    </a>
                </li>
            </ul>
            
            <!-- Listings -->
            <div class="row g-3">
                <?php foreach ($listings as $listing): ?>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5><?php echo escapeOutput($listing['title']); ?></h5>
                                <p class="text-muted small mb-2">
                                    By: <?php echo escapeOutput($listing['full_name']); ?> (<?php echo escapeOutput($listing['email']); ?>)
                                </p>
                                <p class="mb-2">
                                    <strong>Price:</strong> ₹<?php echo number_format($listing['price'], 2); ?> | 
                                    <strong>Category:</strong> <?php echo escapeOutput($listing['category']); ?>
                                </p>
                                <p class="small text-muted"><?php echo substr(escapeOutput($listing['description']), 0, 100); ?>...</p>
                                <div class="d-flex gap-2">
                                    <a href="../listing.php?id=<?php echo $listing['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    <?php if (!$listing['is_approved']): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="listing_id" value="<?php echo $listing['id']; ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                                            <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Reject this listing?');">Reject</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="listing_id" value="<?php echo $listing['id']; ?>">
                                            <button type="submit" name="action" value="delete" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Delete this listing?');">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>


