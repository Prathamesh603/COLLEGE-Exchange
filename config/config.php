<?php
/**
 * Main Configuration File
 * CollegeOLX - Campus Classifieds Web Application
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once __DIR__ . '/database.php';

// Site Configuration
define('SITE_NAME', 'CollegeOLX');
// IMPORTANT: Change this to match your folder name
// If your folder is "collegeolx", keep as is
// If your folder has spaces, use %20 (e.g., "WT%20OEP")
define('SITE_URL', 'http://localhost/collegeolx');
define('COLLEGE_DOMAIN', 'scet.ac.in'); // Change to your college domain

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png']);
define('MAX_IMAGES_PER_LISTING', 6);

// Security Configuration
define('CSRF_TOKEN_NAME', 'csrf_token');
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// Pagination
define('ITEMS_PER_PAGE', 12);

// Categories
$categories = [
    'Electronics' => 'Electronics',
    'Books' => 'Books',
    'Furniture' => 'Furniture',
    'Vehicles' => 'Vehicles',
    'Clothing' => 'Clothing',
    'Accessories' => 'Accessories',
    'Sports' => 'Sports',
    'Other' => 'Other'
];

// Helper Functions

/**
 * Generate CSRF Token
 */
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF Token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Sanitize input
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Escape output for XSS protection
 */
function escapeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Require admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit;
    }
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Check login attempts (rate limiting)
 */
function checkLoginAttempts($email, $ip) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT attempts, last_attempt FROM login_attempts WHERE email = ? OR ip_address = ?");
    $stmt->execute([$email, $ip]);
    $attempt = $stmt->fetch();
    
    if ($attempt) {
        $timeDiff = time() - strtotime($attempt['last_attempt']);
        if ($attempt['attempts'] >= LOGIN_MAX_ATTEMPTS && $timeDiff < LOGIN_LOCKOUT_TIME) {
            return false; // Locked out
        }
        if ($timeDiff >= LOGIN_LOCKOUT_TIME) {
            // Reset attempts after lockout period
            $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE email = ? OR ip_address = ?");
            $stmt->execute([$email, $ip]);
        }
    }
    return true;
}

/**
 * Record login attempt
 */
function recordLoginAttempt($email, $ip, $success = false) {
    global $pdo;
    
    if ($success) {
        // Clear attempts on successful login
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE email = ? OR ip_address = ?");
        $stmt->execute([$email, $ip]);
    } else {
        // Increment failed attempts
        $stmt = $pdo->prepare("
            INSERT INTO login_attempts (email, ip_address, attempts) 
            VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$email, $ip]);
    }
}

/**
 * Email stub function (logs to file if SMTP not configured)
 */
function sendMailStub($to, $subject, $message, $headers = '') {
    $logFile = __DIR__ . '/../logs/email.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " | To: $to | Subject: $subject\n";
    $logEntry .= "Message: $message\n";
    $logEntry .= str_repeat('-', 80) . "\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    // Uncomment below and configure PHPMailer for real email sending
    /*
    require_once __DIR__ . '/../vendor/autoload.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your-email@gmail.com';
        $mail->Password = 'your-app-password';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        $mail->setFrom('noreply@collegeolx.com', 'CollegeOLX');
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
    */
    
    return true;
}

/**
 * Create notification
 */
function createNotification($userId, $type, $message, $link = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, message, link) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $type, $message, $link]);
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['count'] ?? 0;
}

