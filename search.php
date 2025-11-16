<?php
require_once __DIR__ . '/config/config.php';

$query = sanitizeInput($_GET['q'] ?? '');
$pageTitle = 'Search Results';

if (empty($query)) {
    header('Location: index.php');
    exit;
}

// Redirect to listings with search parameter
header('Location: listings.php?q=' . urlencode($query));
exit;

