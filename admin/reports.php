<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Manage Reports';

// Handle actions
if (isset($_POST['action'])) {
    $reportId = intval($_POST['report_id'] ?? 0);
    $action = $_POST['action'];
    $adminId = getCurrentUserId();
    
    if ($reportId) {
        switch ($action) {
            case 'resolve':
                $stmt = $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?");
                $stmt->execute([$reportId]);
                break;
            case 'dismiss':
                $stmt = $pdo->prepare("UPDATE reports SET status = 'dismissed' WHERE id = ?");
                $stmt->execute([$reportId]);
                break;
            case 'ban_user':
                $stmt = $pdo->prepare("SELECT listing_id FROM reports WHERE id = ?");
                $stmt->execute([$reportId]);
                $report = $stmt->fetch();
                if ($report && $report['listing_id']) {
                    $stmt = $pdo->prepare("SELECT user_id FROM listings WHERE id = ?");
                    $stmt->execute([$report['listing_id']]);
                    $listing = $stmt->fetch();
                    if ($listing) {
                        $stmt = $pdo->prepare("UPDATE users SET is_banned = 1 WHERE id = ?");
                        $stmt->execute([$listing['user_id']]);
                    }
                }
                $stmt = $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?");
                $stmt->execute([$reportId]);
                break;
            case 'delete_listing':
                $stmt = $pdo->prepare("SELECT listing_id FROM reports WHERE id = ?");
                $stmt->execute([$reportId]);
                $report = $stmt->fetch();
                if ($report && $report['listing_id']) {
                    $stmt = $pdo->prepare("DELETE FROM listings WHERE id = ?");
                    $stmt->execute([$report['listing_id']]);
                }
                $stmt = $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?");
                $stmt->execute([$reportId]);
                break;
        }
        $stmt = $pdo->prepare("INSERT INTO admin_actions (admin_user_id, action, target_type, target_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$adminId, 'handled_report', 'report', $reportId]);
    }
    header('Location: reports.php');
    exit;
}

// Get reports
$filter = $_GET['filter'] ?? 'open';
$where = [];
$params = [];

if ($filter === 'open') {
    $where[] = "status = 'open'";
} elseif ($filter === 'resolved') {
    $where[] = "status = 'resolved'";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$sql = "
    SELECT r.*, u.full_name as reporter_name, l.title as listing_title, l.user_id as listing_user_id
    FROM reports r
    JOIN users u ON r.reporter_user_id = u.id
    LEFT JOIN listings l ON r.listing_id = l.id
    $whereClause
    ORDER BY r.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<main class="container-fluid my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'sidebar.php'; ?>
        </div>
        <div class="col-md-9">
            <h1 class="mb-4">Manage Reports</h1>
            
            <!-- Filter Tabs -->
            <ul class="nav nav-tabs mb-4">
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter === 'open' ? 'active' : ''; ?>" href="?filter=open">Open</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter === 'resolved' ? 'active' : ''; ?>" href="?filter=resolved">Resolved</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>" href="?filter=all">All</a>
                </li>
            </ul>
            
            <!-- Reports -->
            <div class="row g-3">
                <?php foreach ($reports as $report): ?>
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5>
                                            Report #<?php echo $report['id']; ?>
                                            <span class="badge bg-<?php echo $report['status'] === 'open' ? 'danger' : 'success'; ?>">
                                                <?php echo ucfirst($report['status']); ?>
                                            </span>
                                        </h5>
                                        <p class="text-muted small mb-0">
                                            Reported by: <?php echo escapeOutput($report['reporter_name']); ?> | 
                                            <?php echo date('M j, Y g:i A', strtotime($report['created_at'])); ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>Reason:</strong> <?php echo escapeOutput($report['reason']); ?><br>
                                    <?php if ($report['listing_title']): ?>
                                        <strong>Listing:</strong> 
                                        <a href="../listing.php?id=<?php echo $report['listing_id']; ?>">
                                            <?php echo escapeOutput($report['listing_title']); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($report['details']): ?>
                                    <div class="alert alert-light">
                                        <strong>Details:</strong><br>
                                        <?php echo nl2br(escapeOutput($report['details'])); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($report['status'] === 'open'): ?>
                                    <div class="d-flex gap-2">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                            <button type="submit" name="action" value="resolve" class="btn btn-sm btn-success">Mark Resolved</button>
                                            <button type="submit" name="action" value="dismiss" class="btn btn-sm btn-secondary">Dismiss</button>
                                            <?php if ($report['listing_id']): ?>
                                                <button type="submit" name="action" value="delete_listing" class="btn btn-sm btn-danger" 
                                                        onclick="return confirm('Delete the listing?');">Delete Listing</button>
                                                <button type="submit" name="action" value="ban_user" class="btn btn-sm btn-warning" 
                                                        onclick="return confirm('Ban the listing owner?');">Ban User</button>
                                            <?php endif; ?>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>


