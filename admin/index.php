<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Admin Dashboard';

// Get stats
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
$totalUsers = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM listings");
$totalListings = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM listings WHERE is_approved = 0");
$pendingListings = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM reports WHERE status = 'open'");
$openReports = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_banned = 1");
$bannedUsers = $stmt->fetch()['count'];

include __DIR__ . '/../includes/header.php';
?>

<main class="container-fluid my-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3">
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Admin Panel</h5>
                </div>
                <div class="list-group list-group-flush">
                    <a href="index.php" class="list-group-item list-group-item-action active">Dashboard</a>
                    <a href="users.php" class="list-group-item list-group-item-action">Users</a>
                    <a href="listings.php" class="list-group-item list-group-item-action">
                        Listings
                        <?php if ($pendingListings > 0): ?>
                            <span class="badge bg-danger float-end"><?php echo $pendingListings; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="reports.php" class="list-group-item list-group-item-action">
                        Reports
                        <?php if ($openReports > 0): ?>
                            <span class="badge bg-danger float-end"><?php echo $openReports; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="analytics.php" class="list-group-item list-group-item-action">Analytics</a>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9">
            <h1 class="mb-4">Admin Dashboard</h1>
            
            <!-- Stats Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <h3><?php echo $totalUsers; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="background: linear-gradient(135deg, #198754 0%, #157347 100%);">
                        <h3><?php echo $totalListings; ?></h3>
                        <p>Total Listings</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="background: linear-gradient(135deg, #ffc107 0%, #ffb300 100%);">
                        <h3><?php echo $pendingListings; ?></h3>
                        <p>Pending Approval</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="background: linear-gradient(135deg, #dc3545 0%, #bb2d3b 100%);">
                        <h3><?php echo $openReports; ?></h3>
                        <p>Open Reports</p>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Recent Admin Actions</h5>
                </div>
                <div class="card-body">
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT aa.*, u.full_name as admin_name 
                        FROM admin_actions aa
                        JOIN users u ON aa.admin_user_id = u.id
                        ORDER BY aa.created_at DESC
                        LIMIT 10
                    ");
                    $stmt->execute();
                    $actions = $stmt->fetchAll();
                    ?>
                    
                    <?php if (empty($actions)): ?>
                        <p class="text-muted">No recent actions.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Admin</th>
                                        <th>Action</th>
                                        <th>Target</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($actions as $action): ?>
                                        <tr>
                                            <td><?php echo escapeOutput($action['admin_name']); ?></td>
                                            <td><?php echo escapeOutput($action['action']); ?></td>
                                            <td><?php echo escapeOutput($action['target_type']); ?> #<?php echo $action['target_id']; ?></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($action['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>


