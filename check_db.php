<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Check</h1>";

// Check database connection
require_once __DIR__ . '/config/database.php';

echo "<h2>1. Database Connection</h2>";
if (isset($pdo)) {
    echo "<p style='color:green'>✅ PDO connection exists</p>";
    
    // Check current database
    try {
        $dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();
        echo "<p>Current database: <strong>$dbName</strong></p>";
    } catch (PDOException $e) {
        echo "<p style='color:red'>❌ Error getting database name: " . $e->getMessage() . "</p>";
    }
    
    // Check if tables exist
    echo "<h2>2. Tables Check</h2>";
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($tables)) {
            echo "<p style='color:red'>❌ No tables found in database!</p>";
            echo "<p><strong>You need to import the database.</strong></p>";
            echo "<p>Go to: <a href='http://localhost/phpmyadmin'>phpMyAdmin</a></p>";
            echo "<p>Import file: <code>D:\\xampp\\htdocs\\collegeolx\\database\\seed.sql</code></p>";
        } else {
            echo "<p style='color:green'>✅ Found " . count($tables) . " tables:</p>";
            echo "<ul>";
            foreach ($tables as $table) {
                echo "<li>$table</li>";
            }
            echo "</ul>";
            
            // Check specifically for listings table
            if (in_array('listings', $tables)) {
                echo "<p style='color:green'>✅ 'listings' table exists</p>";
            } else {
                echo "<p style='color:red'>❌ 'listings' table NOT found!</p>";
            }
        }
    } catch (PDOException $e) {
        echo "<p style='color:red'>❌ Error checking tables: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color:red'>❌ PDO connection not found</p>";
}

echo "<hr>";
echo "<h2>Database Configuration</h2>";
echo "<p>DB_HOST: " . DB_HOST . "</p>";
echo "<p>DB_NAME: " . DB_NAME . "</p>";
echo "<p>DB_USER: " . DB_USER . "</p>";

