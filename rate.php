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

// Check if user already rated this listing
$stmt = $pdo->prepare("SELECT id FROM reviews WHERE listing_id = ? AND from_user_id = ? AND to_user_id = ?");
$stmt->execute([$listingId, $userId, $listing['user_id']]);
$existingReview = $stmt->fetch();

$pageTitle = 'Rate Seller';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating'] ?? 0);
    $reviewText = sanitizeInput($_POST['review_text'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrfToken)) {
        $errors[] = 'Invalid security token.';
    }
    
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please select a valid rating.';
    }
    
    if ($existingReview) {
        $errors[] = 'You have already rated this seller for this listing.';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (listing_id, from_user_id, to_user_id, rating, review_text) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$listingId, $userId, $listing['user_id'], $rating, $reviewText]);
            
            // Create notification
            createNotification($listing['user_id'], 'review', 
                "You received a {$rating}-star rating from " . $_SESSION['full_name'], 
                "listing.php?id=$listingId");
            
            $success = true;
        } catch (PDOException $e) {
            $errors[] = 'Failed to submit rating.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0"><i class="bi bi-star"></i> Rate Seller</h3>
                </div>
                <div class="card-body p-4">
                    <?php if ($existingReview && !$success): ?>
                        <div class="alert alert-warning">
                            You have already rated this seller for this listing.
                        </div>
                        <a href="listing.php?id=<?php echo $listingId; ?>" class="btn btn-primary">Back to Listing</a>
                    <?php elseif ($success): ?>
                        <div class="text-center">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                            <h3 class="text-success mt-3">Rating Submitted!</h3>
                            <p>Thank you for your feedback.</p>
                            <a href="listing.php?id=<?php echo $listingId; ?>" class="btn btn-primary">Back to Listing</a>
                        </div>
                    <?php else: ?>
                        <p class="mb-4">Rate your experience with the seller for: <strong><?php echo escapeOutput($listing['title']); ?></strong></p>
                        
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
                            
                            <div class="mb-4 text-center">
                                <label class="form-label">Rating</label>
                                <div class="rating-input">
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" name="rating" id="rating<?php echo $i; ?>" value="<?php echo $i; ?>" required>
                                        <label for="rating<?php echo $i; ?>" class="rating-stars" style="font-size: 2rem; cursor: pointer;">
                                            <i class="bi bi-star"></i>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="review_text" class="form-label">Review (Optional)</label>
                                <textarea class="form-control" id="review_text" name="review_text" rows="4" 
                                          placeholder="Share your experience..."><?php echo escapeOutput($_POST['review_text'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">Submit Rating</button>
                                <a href="listing.php?id=<?php echo $listingId; ?>" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Star rating interaction
document.querySelectorAll('input[name="rating"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const rating = parseInt(this.value);
        document.querySelectorAll('.rating-input label').forEach((label, index) => {
            const starIndex = 5 - index;
            if (starIndex <= rating) {
                label.querySelector('i').classList.remove('bi-star');
                label.querySelector('i').classList.add('bi-star-fill');
            } else {
                label.querySelector('i').classList.remove('bi-star-fill');
                label.querySelector('i').classList.add('bi-star');
            }
        });
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>


