<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

$query = sanitizeInput($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$searchParam = "%$query%";
$stmt = $pdo->prepare("
    SELECT DISTINCT title 
    FROM listings 
    WHERE title LIKE ? AND is_approved = 1 AND status = 'Available'
    LIMIT 10
");
$stmt->execute([$searchParam]);
$results = $stmt->fetchAll();

echo json_encode($results);


