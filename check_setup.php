<?php
/**
 * Setup Checker - Verify Your Installation
 * Open this file in browser: http://localhost/collegeolx/check_setup.php
 */

echo "<h1>CollegeOLX - Setup Checker</h1>";
echo "<style>body{font-family:Arial;padding:20px;} .ok{color:green;} .error{color:red;}</style>";

$errors = [];
$warnings = [];

// Check PHP Version
echo "<h2>1. PHP Version</h2>";
$phpVersion = phpversion();
if (version_compare($phpVersion, '7.4.0', '>=')) {
    echo "<p class='ok'>✅ PHP Version: $phpVersion (OK)</p>";
} else {
    echo "<p class='error'>❌ PHP Version: $phpVersion (Need 7.4+)</p>";
    $errors[] = "PHP version too old";
}

// Check Required Extensions
echo "<h2>2. PHP Extensions</h2>";
$required = ['pdo', 'pdo_mysql', 'mbstring', 'fileinfo'];
foreach ($required as $ext) {
    if (extension_loaded($ext)) {
        echo "<p class='ok'>✅ $ext extension loaded</p>";
    } else {
        echo "<p class='error'>❌ $ext extension NOT loaded</p>";
        $errors[] = "Missing extension: $ext";
    }
}

// Check Database Connection
echo "<h2>3. Database Connection</h2>";
if (file_exists(__DIR__ . '/config/database.php')) {
    require_once __DIR__ . '/config/database.php';
    try {
        $test = $pdo->query("SELECT 1");
        echo "<p class='ok'>✅ Database connection successful</p>";
        
        // Check if database exists
        $dbCheck = $pdo->query("SELECT DATABASE()")->fetchColumn();
        if ($dbCheck === 'collegeolx') {
            echo "<p class='ok'>✅ Connected to 'collegeolx' database</p>";
        } else {
            echo "<p class='error'>❌ Connected to wrong database: $dbCheck</p>";
            $errors[] = "Wrong database";
        }
        
        // Check tables
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $requiredTables = ['users', 'listings', 'messages', 'wishlist', 'reviews'];
        $missingTables = [];
        foreach ($requiredTables as $table) {
            if (in_array($table, $tables)) {
                echo "<p class='ok'>✅ Table '$table' exists</p>";
            } else {
                echo "<p class='error'>❌ Table '$table' missing</p>";
                $missingTables[] = $table;
            }
        }
        if (!empty($missingTables)) {
            $errors[] = "Missing tables: " . implode(', ', $missingTables);
        }
        
    } catch (PDOException $e) {
        echo "<p class='error'>❌ Database connection failed: " . $e->getMessage() . "</p>";
        $errors[] = "Database connection failed";
    }
} else {
    echo "<p class='error'>❌ config/database.php not found</p>";
    $errors[] = "Config file missing";
}

// Check Directories
echo "<h2>4. Required Directories</h2>";
$dirs = [
    'uploads/listings' => 'Listing images',
    'uploads/profiles' => 'Profile pictures',
    'logs' => 'Log files',
    'config' => 'Configuration',
    'includes' => 'Common includes'
];

foreach ($dirs as $dir => $desc) {
    $path = __DIR__ . '/' . $dir;
    if (is_dir($path)) {
        $writable = is_writable($path);
        if ($writable) {
            echo "<p class='ok'>✅ $dir exists and writable</p>";
        } else {
            echo "<p class='error'>❌ $dir exists but NOT writable</p>";
            $warnings[] = "Directory not writable: $dir";
        }
    } else {
        echo "<p class='error'>❌ $dir directory missing</p>";
        $errors[] = "Missing directory: $dir";
    }
}

// Check Configuration
echo "<h2>5. Configuration</h2>";
if (file_exists(__DIR__ . '/config/config.php')) {
    require_once __DIR__ . '/config/config.php';
    echo "<p class='ok'>✅ config.php loaded</p>";
    echo "<p>Site URL: " . (defined('SITE_URL') ? SITE_URL : 'Not defined') . "</p>";
    echo "<p>College Domain: " . (defined('COLLEGE_DOMAIN') ? COLLEGE_DOMAIN : 'Not defined') . "</p>";
} else {
    echo "<p class='error'>❌ config/config.php not found</p>";
    $errors[] = "Config file missing";
}

// Check File Permissions
echo "<h2>6. File Permissions</h2>";
$uploadMax = ini_get('upload_max_filesize');
$postMax = ini_get('post_max_size');
echo "<p>Upload Max Size: $uploadMax</p>";
echo "<p>Post Max Size: $postMax</p>";
if (intval($uploadMax) >= 2) {
    echo "<p class='ok'>✅ Upload size OK</p>";
} else {
    echo "<p class='error'>❌ Upload size too small (need at least 2M)</p>";
    $warnings[] = "Upload size too small";
}

// Summary
echo "<h2>Summary</h2>";
if (empty($errors)) {
    echo "<p style='color:green;font-size:20px;'><strong>✅ All checks passed! Your setup looks good.</strong></p>";
    echo "<p><a href='index.php'>Go to Home Page</a> | <a href='login.php'>Go to Login</a></p>";
} else {
    echo "<p style='color:red;font-size:20px;'><strong>❌ Found " . count($errors) . " error(s)</strong></p>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li>$error</li>";
    }
    echo "</ul>";
    echo "<p>Please fix these errors before using the website.</p>";
}

if (!empty($warnings)) {
    echo "<p style='color:orange;'><strong>⚠️ Warnings:</strong></p>";
    echo "<ul>";
    foreach ($warnings as $warning) {
        echo "<li>$warning</li>";
    }
    echo "</ul>";
}

echo "<hr>";
echo "<p><small>Run this check anytime to verify your setup: <code>http://localhost/collegeolx/check_setup.php</code></small></p>";


