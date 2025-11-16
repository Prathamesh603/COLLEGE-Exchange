<div class="card">
    <div class="card-header bg-dark text-white">
        <h5 class="mb-0">Admin Panel</h5>
    </div>
    <div class="list-group list-group-flush">
        <a href="index.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">Dashboard</a>
        <a href="users.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">Users</a>
        <a href="listings.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'listings.php' ? 'active' : ''; ?>">Listings</a>
        <a href="reports.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">Reports</a>
        <a href="analytics.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'analytics.php' ? 'active' : ''; ?>">Analytics</a>
    </div>
</div>


