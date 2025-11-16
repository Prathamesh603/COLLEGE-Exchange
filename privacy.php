<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Privacy Policy';
include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="mb-4">Privacy Policy</h1>
            <p><strong>Last Updated:</strong> <?php echo date('F j, Y'); ?></p>
            
            <h3 class="mt-4">1. Information We Collect</h3>
            <p>We collect information that you provide directly to us, including:</p>
            <ul>
                <li>Name and email address</li>
                <li>Course and year information</li>
                <li>Phone number (optional)</li>
                <li>Listing information and images</li>
            </ul>
            
            <h3 class="mt-4">2. How We Use Your Information</h3>
            <p>We use the information we collect to:</p>
            <ul>
                <li>Provide and maintain our service</li>
                <li>Verify user identities</li>
                <li>Send notifications and updates</li>
                <li>Improve our platform</li>
            </ul>
            
            <h3 class="mt-4">3. Data Security</h3>
            <p>We implement appropriate security measures to protect your personal information. However, no method of transmission over the internet is 100% secure.</p>
            
            <h3 class="mt-4">4. Contact Information</h3>
            <p>If you have questions about this Privacy Policy, please contact us at support@collegeolx.com</p>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


