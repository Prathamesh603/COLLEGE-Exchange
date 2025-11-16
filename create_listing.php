<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = 'Create Listing';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $category = sanitizeInput($_POST['category'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $condition = sanitizeInput($_POST['condition'] ?? '');
    $location = sanitizeInput($_POST['location'] ?? '');
    $contactPref = sanitizeInput($_POST['contact_pref'] ?? 'phone');
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    // Validate CSRF token
    if (!verifyCSRFToken($csrfToken)) {
        $errors[] = 'Invalid security token.';
    }
    
    // Validate title
    if (empty($title) || strlen($title) < 5 || strlen($title) > 120) {
        $errors[] = 'Title must be between 5 and 120 characters.';
    }
    
    // Validate description
    if (empty($description) || strlen($description) < 10) {
        $errors[] = 'Description must be at least 10 characters.';
    }
    
    // Validate category
    global $categories;
    if (empty($category) || !array_key_exists($category, $categories)) {
        $errors[] = 'Please select a valid category.';
    }
    
    // Validate price
    if ($price < 0) {
        $errors[] = 'Price must be a positive number.';
    }
    
    // Validate condition
    if (!in_array($condition, ['New', 'Like New', 'Used'])) {
        $errors[] = 'Please select a valid condition.';
    }
    
    // Validate images
    $uploadedImages = [];
    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        $fileCount = count($_FILES['images']['name']);
        
        if ($fileCount > MAX_IMAGES_PER_LISTING) {
            $errors[] = 'Maximum ' . MAX_IMAGES_PER_LISTING . ' images allowed.';
        } else {
            for ($i = 0; $i < $fileCount; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['images']['name'][$i],
                        'type' => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'size' => $_FILES['images']['size'][$i]
                    ];
                    
                    $fileType = mime_content_type($file['tmp_name']);
                    
                    if (!in_array($fileType, ALLOWED_IMAGE_TYPES)) {
                        $errors[] = 'Image ' . ($i + 1) . ' must be JPG or PNG.';
                    } elseif ($file['size'] > UPLOAD_MAX_SIZE) {
                        $errors[] = 'Image ' . ($i + 1) . ' must be less than 2MB.';
                    } else {
                        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                        $filename = 'listing_' . time() . '_' . bin2hex(random_bytes(8)) . '_' . $i . '.' . $extension;
                        $uploadPath = UPLOAD_DIR . 'listings/' . $filename;
                        
                        if (!is_dir(dirname($uploadPath))) {
                            mkdir(dirname($uploadPath), 0755, true);
                        }
                        
                        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                            $uploadedImages[] = [
                                'path' => 'uploads/listings/' . $filename,
                                'is_primary' => $i === 0
                            ];
                        } else {
                            $errors[] = 'Failed to upload image ' . ($i + 1) . '.';
                        }
                    }
                }
            }
        }
    } else {
        $errors[] = 'Please upload at least one image.';
    }
    
    // Create listing if no errors
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $userId = getCurrentUserId();
            $stmt = $pdo->prepare("
                INSERT INTO listings (user_id, title, description, category, price, condition, location, contact_pref, is_approved) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)
            ");
            $stmt->execute([$userId, $title, $description, $category, $price, $condition, $location, $contactPref]);
            
            $listingId = $pdo->lastInsertId();
            
            // Insert images
            foreach ($uploadedImages as $img) {
                $stmt = $pdo->prepare("
                    INSERT INTO listing_images (listing_id, file_path, is_primary) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$listingId, $img['path'], $img['is_primary'] ? 1 : 0]);
            }
            
            $pdo->commit();
            
            // Create notification for admin
            $adminStmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
            $admin = $adminStmt->fetch();
            if ($admin) {
                createNotification($admin['id'], 'new_listing', "New listing pending approval: $title", "admin/listings.php");
            }
            
            $success = true;
            $_SESSION['listing_created'] = true;
            header('Location: listing.php?id=' . $listingId);
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to create listing. Please try again.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0"><i class="bi bi-plus-circle"></i> Create New Listing</h3>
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
                    
                    <form method="POST" enctype="multipart/form-data" id="createListingForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo escapeOutput($_POST['title'] ?? ''); ?>" 
                                   required minlength="5" maxlength="120">
                            <small class="text-muted">5-120 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $key => $value): ?>
                                    <option value="<?php echo escapeOutput($key); ?>" 
                                            <?php echo (isset($_POST['category']) && $_POST['category'] === $key) ? 'selected' : ''; ?>>
                                        <?php echo escapeOutput($value); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label">Price (₹) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="price" name="price" 
                                       value="<?php echo escapeOutput($_POST['price'] ?? ''); ?>" 
                                       step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="condition" class="form-label">Condition <span class="text-danger">*</span></label>
                                <select class="form-select" id="condition" name="condition" required>
                                    <option value="">Select Condition</option>
                                    <option value="New" <?php echo (isset($_POST['condition']) && $_POST['condition'] === 'New') ? 'selected' : ''; ?>>New</option>
                                    <option value="Like New" <?php echo (isset($_POST['condition']) && $_POST['condition'] === 'Like New') ? 'selected' : ''; ?>>Like New</option>
                                    <option value="Used" <?php echo (isset($_POST['condition']) && $_POST['condition'] === 'Used') ? 'selected' : ''; ?>>Used</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" rows="5" 
                                      required minlength="10"><?php echo escapeOutput($_POST['description'] ?? ''); ?></textarea>
                            <small class="text-muted">Minimum 10 characters</small>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location</label>
                                <input type="text" class="form-control" id="location" name="location" 
                                       value="<?php echo escapeOutput($_POST['location'] ?? ''); ?>" 
                                       placeholder="e.g., Hostel Block A, Department Building">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact_pref" class="form-label">Contact Preference</label>
                                <select class="form-select" id="contact_pref" name="contact_pref">
                                    <option value="phone" <?php echo (isset($_POST['contact_pref']) && $_POST['contact_pref'] === 'phone') ? 'selected' : ''; ?>>Phone</option>
                                    <option value="whatsapp" <?php echo (isset($_POST['contact_pref']) && $_POST['contact_pref'] === 'whatsapp') ? 'selected' : ''; ?>>WhatsApp</option>
                                    <option value="both" <?php echo (isset($_POST['contact_pref']) && $_POST['contact_pref'] === 'both') ? 'selected' : ''; ?>>Both</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="images" class="form-label">Images <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="images" name="images[]" 
                                   accept="image/jpeg,image/jpg,image/png" multiple required>
                            <small class="text-muted">Max <?php echo MAX_IMAGES_PER_LISTING; ?> images, 2MB each, JPG or PNG only</small>
                            <div class="image-preview mt-2"></div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">Create Listing</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


