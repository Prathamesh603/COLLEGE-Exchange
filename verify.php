<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Verify Email';
$message = '';
$success = false;

$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

if (!empty($token)) {
    // Verify token
    $stmt = $pdo->prepare("SELECT id, email FROM users WHERE verification_token = ? AND email_verified = 0");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Mark email as verified
        $stmt = $pdo->prepare("UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        $success = true;
        $message = 'Email verified successfully! You can now login.';
        
        // Create notification
        createNotification($user['id'], 'verification', 'Your email has been verified successfully.');
    } else {
        $message = 'Invalid or expired verification token.';
    }
} elseif (!empty($email)) {
    // Show verification pending message
    $message = 'Please check your email for verification link.';
} else {
    // Manual verification (for testing - admin can verify)
    if (isAdmin() && isset($_GET['user_id'])) {
        $userId = intval($_GET['user_id']);
        $stmt = $pdo->prepare("UPDATE users SET email_verified = 1 WHERE id = ?");
        $stmt->execute([$userId]);
        $success = true;
        $message = 'User email verified.';
    }
}

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-body p-4 text-center">
                    <?php if ($success): ?>
                        <div class="mb-3">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                        </div>
                        <h3 class="text-success">Verification Successful!</h3>
                        <p class="lead"><?php echo escapeOutput($message); ?></p>
                        <a href="login.php" class="btn btn-primary btn-lg">Go to Login</a>
                    <?php else: ?>
                        <div class="mb-3">
                            <i class="bi bi-envelope-check text-primary" style="font-size: 4rem;"></i>
                        </div>
                        <h3>Email Verification</h3>
                        <p class="lead"><?php echo escapeOutput($message); ?></p>
                        <?php if (!empty($email)): ?>
                            <p>We've sent a verification link to <strong><?php echo escapeOutput($email); ?></strong></p>
                            <p class="text-muted">Click the link in the email to verify your account.</p>
                            <a href="login.php" class="btn btn-primary">Go to Login</a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-primary">Go to Login</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


