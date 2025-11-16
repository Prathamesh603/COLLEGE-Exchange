<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Analytics';

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
$newUsersToday = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM listings WHERE DATE(created_at) = CURDATE()");
$newListingsToday = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT category, COUNT(*) as count FROM listings GROUP BY category ORDER BY count DESC");
$categoryStats = $stmt->fetchAll();

$stmt = $pdo->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM listings GROUP BY DATE(created_at) ORDER BY date DESC LIMIT 7");
$listingTrends = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<main class="container-fluid my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'sidebar.php'; ?>
        </div>
        <div class="col-md-9">
            <h1 class="mb-4">Analytics</h1>
            
            <!-- Today's Stats -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="stat-card">
                        <h3><?php echo $newUsersToday; ?></h3>
                        <p>New Users Today</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat-card" style="background: linear-gradient(135deg, #198754 0%, #157347 100%);">
                        <h3><?php echo $newListingsToday; ?></h3>
                        <p>New Listings Today</p>
                    </div>
                </div>
            </div>
            
            <!-- Category Distribution -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Listings by Category</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $totalListings = array_sum(array_column($categoryStats, 'count'));
                                foreach ($categoryStats as $stat): 
                                    $percentage = $totalListings > 0 ? ($stat['count'] / $totalListings) * 100 : 0;
                                ?>
                                    <tr>
                                        <td><?php echo escapeOutput($stat['category']); ?></td>
                                        <td><?php echo $stat['count']; ?></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?php echo $percentage; ?>%">
                                                    <?php echo number_format($percentage, 1); ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Recent Trends -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Listings Trend (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Listings Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listingTrends as $trend): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y', strtotime($trend['date'])); ?></td>
                                        <td><?php echo $trend['count']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>


