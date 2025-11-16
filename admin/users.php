<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Manage Users';

// Handle actions
if (isset($_POST['action'])) {
    $userId = intval($_POST['user_id'] ?? 0);
    $action = $_POST['action'];
    $adminId = getCurrentUserId();
    
    if ($userId) {
        switch ($action) {
            case 'ban':
                $stmt = $pdo->prepare("UPDATE users SET is_banned = 1 WHERE id = ?");
                $stmt->execute([$userId]);
                $stmt = $pdo->prepare("INSERT INTO admin_actions (admin_user_id, action, target_type, target_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$adminId, 'banned_user', 'user', $userId]);
                break;
            case 'unban':
                $stmt = $pdo->prepare("UPDATE users SET is_banned = 0 WHERE id = ?");
                $stmt->execute([$userId]);
                $stmt = $pdo->prepare("INSERT INTO admin_actions (admin_user_id, action, target_type, target_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$adminId, 'unbanned_user', 'user', $userId]);
                break;
            case 'verify':
                $stmt = $pdo->prepare("UPDATE users SET email_verified = 1 WHERE id = ?");
                $stmt->execute([$userId]);
                break;
        }
    }
    header('Location: users.php');
    exit;
}

// Get users
$search = sanitizeInput($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'all';

$where = ["role = 'user'"];
$params = [];

if (!empty($search)) {
    $where[] = "(full_name LIKE ? OR email LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($filter === 'banned') {
    $where[] = "is_banned = 1";
} elseif ($filter === 'unverified') {
    $where[] = "email_verified = 0";
}

$whereClause = implode(' AND ', $where);
$sql = "SELECT * FROM users WHERE $whereClause ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<main class="container-fluid my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'sidebar.php'; ?>
        </div>
        <div class="col-md-9">
            <h1 class="mb-4">Manage Users</h1>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo escapeOutput($search); ?>" placeholder="Search users...">
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="filter">
                                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Users</option>
                                <option value="banned" <?php echo $filter === 'banned' ? 'selected' : ''; ?>>Banned</option>
                                <option value="unverified" <?php echo $filter === 'unverified' ? 'selected' : ''; ?>>Unverified</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Course/Year</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo escapeOutput($user['full_name']); ?></td>
                                        <td><?php echo escapeOutput($user['email']); ?></td>
                                        <td>
                                            <?php echo escapeOutput($user['course'] ?? 'N/A'); ?>
                                            <?php if ($user['year']): ?>
                                                - Year <?php echo $user['year']; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['is_banned']): ?>
                                                <span class="badge bg-danger">Banned</span>
                                            <?php elseif (!$user['email_verified']): ?>
                                                <span class="badge bg-warning">Unverified</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <?php if ($user['is_banned']): ?>
                                                    <button type="submit" name="action" value="unban" class="btn btn-sm btn-success">Unban</button>
                                                <?php else: ?>
                                                    <button type="submit" name="action" value="ban" class="btn btn-sm btn-danger">Ban</button>
                                                <?php endif; ?>
                                                <?php if (!$user['email_verified']): ?>
                                                    <button type="submit" name="action" value="verify" class="btn btn-sm btn-warning">Verify</button>
                                                <?php endif; ?>
                                            </form>
                                        </td>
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


