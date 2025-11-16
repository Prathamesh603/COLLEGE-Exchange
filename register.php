<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Register';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $course = sanitizeInput($_POST['course'] ?? '');
    $year = intval($_POST['year'] ?? 0);
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    // Validate CSRF token
    if (!verifyCSRFToken($csrfToken)) {
        $errors[] = 'Invalid security token. Please try again.';
    }
    
    // Validate full name
    if (empty($fullName) || strlen($fullName) < 3 || strlen($fullName) > 100) {
        $errors[] = 'Full name must be between 3 and 100 characters.';
    }
    
    // Validate email
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strpos($email, '@' . COLLEGE_DOMAIN) === false) {
        $errors[] = 'Email must be from @' . COLLEGE_DOMAIN . ' domain.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered.';
        }
    }
    
    // Validate password
    if (empty($password) || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }
    
    // Validate confirm password
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }
    
    // Validate phone (optional)
    if (!empty($phone) && (!preg_match('/^[0-9]{7,15}$/', $phone))) {
        $errors[] = 'Phone number must be 7-15 digits.';
    }
    
    // Handle profile picture upload
    $profilePic = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_pic'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, ALLOWED_IMAGE_TYPES)) {
            $errors[] = 'Profile picture must be a JPG or PNG image.';
        } elseif ($file['size'] > UPLOAD_MAX_SIZE) {
            $errors[] = 'Profile picture must be less than 2MB.';
        } else {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
            $uploadPath = UPLOAD_DIR . 'profiles/' . $filename;
            
            if (!is_dir(dirname($uploadPath))) {
                mkdir(dirname($uploadPath), 0755, true);
            }
            
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $profilePic = 'uploads/profiles/' . $filename;
            } else {
                $errors[] = 'Failed to upload profile picture.';
            }
        }
    }
    
    // If no errors, create user
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $verificationToken = bin2hex(random_bytes(32));
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password_hash, course, year, phone, profile_pic, verification_token) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$fullName, $email, $passwordHash, $course, $year, $phone, $profilePic, $verificationToken]);
            
            $userId = $pdo->lastInsertId();
            
            // Send verification email (stub)
            $verifyLink = SITE_URL . '/verify.php?token=' . $verificationToken;
            sendMailStub($email, 'Verify Your Email', "Click here to verify: $verifyLink");
            
            $success = true;
            $_SESSION['register_success'] = true;
            $_SESSION['register_email'] = $email;
            header('Location: verify.php?email=' . urlencode($email));
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0"><i class="bi bi-person-plus"></i> Create Account</h3>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo escapeOutput($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data" id="registerForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?php echo escapeOutput($_POST['full_name'] ?? ''); ?>" 
                                   required minlength="3" maxlength="100">
                            <div class="error-message"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">College Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo escapeOutput($_POST['email'] ?? ''); ?>" 
                                   placeholder="yourname@<?php echo COLLEGE_DOMAIN; ?>" required>
                            <small class="text-muted">Must be from @<?php echo COLLEGE_DOMAIN; ?> domain</small>
                            <div class="error-message"></div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       required minlength="8" pattern="^(?=.*[A-Za-z])(?=.*\d).{8,}$">
                                <small class="text-muted">Min 8 chars, at least one letter and number</small>
                                <div class="error-message"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <div class="error-message"></div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="course" class="form-label">Course</label>
                                <input type="text" class="form-control" id="course" name="course" 
                                       value="<?php echo escapeOutput($_POST['course'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="year" class="form-label">Year</label>
                                <select class="form-select" id="year" name="year">
                                    <option value="">Select Year</option>
                                    <option value="1" <?php echo (isset($_POST['year']) && $_POST['year'] == 1) ? 'selected' : ''; ?>>1st Year</option>
                                    <option value="2" <?php echo (isset($_POST['year']) && $_POST['year'] == 2) ? 'selected' : ''; ?>>2nd Year</option>
                                    <option value="3" <?php echo (isset($_POST['year']) && $_POST['year'] == 3) ? 'selected' : ''; ?>>3rd Year</option>
                                    <option value="4" <?php echo (isset($_POST['year']) && $_POST['year'] == 4) ? 'selected' : ''; ?>>4th Year</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo escapeOutput($_POST['phone'] ?? ''); ?>" 
                                   pattern="[0-9]{7,15}">
                            <small class="text-muted">7-15 digits</small>
                            <div class="error-message"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="profile_pic" class="form-label">Profile Picture (Optional)</label>
                            <input type="file" class="form-control" id="profile_pic" name="profile_pic" 
                                   accept="image/jpeg,image/jpg,image/png">
                            <small class="text-muted">Max 2MB, JPG or PNG only</small>
                            <div class="image-preview mt-2"></div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">Register</button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p>Already have an account? <a href="login.php">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


