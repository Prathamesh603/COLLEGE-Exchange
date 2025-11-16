<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$listingId = intval($_GET['listing_id'] ?? 0);
$userId = getCurrentUserId();

// Get listing
$stmt = $pdo->prepare("SELECT * FROM listings WHERE id = ?");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Report Listing';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = sanitizeInput($_POST['reason'] ?? '');
    $details = sanitizeInput($_POST['details'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrfToken)) {
        $errors[] = 'Invalid security token.';
    }
    
    if (!in_array($reason, ['Fake', 'Spam', 'Offensive', 'Fraud', 'Other'])) {
        $errors[] = 'Please select a valid reason.';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO reports (reporter_user_id, listing_id, reason, details) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $listingId, $reason, $details]);
            
            // Notify admins
            $adminStmt = $pdo->query("SELECT id FROM users WHERE role = 'admin'");
            $admins = $adminStmt->fetchAll();
            foreach ($admins as $admin) {
                createNotification($admin['id'], 'report', 
                    "New report on listing: " . $listing['title'], 
                    "admin/reports.php");
            }
            
            $success = true;
        } catch (PDOException $e) {
            $errors[] = 'Failed to submit report.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h3 class="mb-0"><i class="bi bi-flag"></i> Report Listing</h3>
                </div>
                <div class="card-body p-4">
                    <p class="mb-4">Reporting: <strong><?php echo escapeOutput($listing['title']); ?></strong></p>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <h5>Report Submitted</h5>
                            <p>Thank you for your report. Our team will review it shortly.</p>
                            <a href="listing.php?id=<?php echo $listingId; ?>" class="btn btn-primary">Back to Listing</a>
                        </div>
                    <?php else: ?>
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo escapeOutput($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="mb-3">
                                <label for="reason" class="form-label">Reason <span class="text-danger">*</span></label>
                                <select class="form-select" id="reason" name="reason" required>
                                    <option value="">Select a reason</option>
                                    <option value="Fake">Fake Listing</option>
                                    <option value="Spam">Spam</option>
                                    <option value="Offensive">Offensive Content</option>
                                    <option value="Fraud">Fraud/Scam</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="details" class="form-label">Additional Details (Optional)</label>
                                <textarea class="form-control" id="details" name="details" rows="4" 
                                          placeholder="Please provide more information..."><?php echo escapeOutput($_POST['details'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-warning btn-lg">Submit Report</button>
                                <a href="listing.php?id=<?php echo $listingId; ?>" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


