<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Terms of Service';
include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="mb-4">Terms of Service</h1>
            <p><strong>Last Updated:</strong> <?php echo date('F j, Y'); ?></p>
            
            <h3 class="mt-4">1. Acceptance of Terms</h3>
            <p>By accessing and using CollegeOLX, you accept and agree to be bound by the terms and provision of this agreement.</p>
            
            <h3 class="mt-4">2. User Accounts</h3>
            <p>Users must register with a valid college email address. You are responsible for maintaining the confidentiality of your account.</p>
            
            <h3 class="mt-4">3. Prohibited Activities</h3>
            <ul>
                <li>Posting false, misleading, or fraudulent listings</li>
                <li>Spamming or harassing other users</li>
                <li>Violating any applicable laws or regulations</li>
                <li>Impersonating other users or entities</li>
            </ul>
            
            <h3 class="mt-4">4. Transactions</h3>
            <p>CollegeOLX is a platform for connecting buyers and sellers. We are not involved in the actual transaction between users.</p>
            
            <h3 class="mt-4">5. Content</h3>
            <p>Users are responsible for the content they post. CollegeOLX reserves the right to remove any content that violates these terms.</p>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


