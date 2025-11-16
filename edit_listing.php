<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$listingId = intval($_GET['id'] ?? 0);
$userId = getCurrentUserId();

// Get listing
$stmt = $pdo->prepare("SELECT * FROM listings WHERE id = ? AND user_id = ?");
$stmt->execute([$listingId, $userId]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: dashboard.php');
    exit;
}

// Get existing images
$stmt = $pdo->prepare("SELECT * FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, id ASC");
$stmt->execute([$listingId]);
$existingImages = $stmt->fetchAll();

$pageTitle = 'Edit Listing';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $category = sanitizeInput($_POST['category'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $condition = sanitizeInput($_POST['condition'] ?? '');
    $location = sanitizeInput($_POST['location'] ?? '');
    $contactPref = sanitizeInput($_POST['contact_pref'] ?? 'phone');
    $status = sanitizeInput($_POST['status'] ?? 'Available');
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    // Validate CSRF token
    if (!verifyCSRFToken($csrfToken)) {
        $errors[] = 'Invalid security token.';
    }
    
    // Validate fields (same as create)
    if (empty($title) || strlen($title) < 5 || strlen($title) > 120) {
        $errors[] = 'Title must be between 5 and 120 characters.';
    }
    
    if (empty($description) || strlen($description) < 10) {
        $errors[] = 'Description must be at least 10 characters.';
    }
    
    global $categories;
    if (empty($category) || !array_key_exists($category, $categories)) {
        $errors[] = 'Please select a valid category.';
    }
    
    if ($price < 0) {
        $errors[] = 'Price must be a positive number.';
    }
    
    // Handle new image uploads
    $newImages = [];
    if (isset($_FILES['new_images']) && is_array($_FILES['new_images']['name'])) {
        $fileCount = count($_FILES['new_images']['name']);
        $currentImageCount = count($existingImages);
        
        if ($currentImageCount + $fileCount > MAX_IMAGES_PER_LISTING) {
            $errors[] = 'Total images cannot exceed ' . MAX_IMAGES_PER_LISTING . '.';
        } else {
            for ($i = 0; $i < $fileCount; $i++) {
                if ($_FILES['new_images']['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['new_images']['name'][$i],
                        'type' => $_FILES['new_images']['type'][$i],
                        'tmp_name' => $_FILES['new_images']['tmp_name'][$i],
                        'size' => $_FILES['new_images']['size'][$i]
                    ];
                    
                    $fileType = mime_content_type($file['tmp_name']);
                    
                    if (!in_array($fileType, ALLOWED_IMAGE_TYPES)) {
                        $errors[] = 'Image must be JPG or PNG.';
                    } elseif ($file['size'] > UPLOAD_MAX_SIZE) {
                        $errors[] = 'Image must be less than 2MB.';
                    } else {
                        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                        $filename = 'listing_' . time() . '_' . bin2hex(random_bytes(8)) . '_' . $i . '.' . $extension;
                        $uploadPath = UPLOAD_DIR . 'listings/' . $filename;
                        
                        if (!is_dir(dirname($uploadPath))) {
                            mkdir(dirname($uploadPath), 0755, true);
                        }
                        
                        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                            $newImages[] = 'uploads/listings/' . $filename;
                        }
                    }
                }
            }
        }
    }
    
    // Handle image deletions
    $deleteImages = $_POST['delete_images'] ?? [];
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Update listing
            $stmt = $pdo->prepare("
                UPDATE listings 
                SET title = ?, description = ?, category = ?, price = ?, condition = ?, 
                    location = ?, contact_pref = ?, status = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$title, $description, $category, $price, $condition, $location, $contactPref, $status, $listingId, $userId]);
            
            // Delete images
            foreach ($deleteImages as $imgId) {
                $imgId = intval($imgId);
                $stmt = $pdo->prepare("SELECT file_path FROM listing_images WHERE id = ? AND listing_id = ?");
                $stmt->execute([$imgId, $listingId]);
                $img = $stmt->fetch();
                
                if ($img) {
                    $filePath = __DIR__ . '/../' . $img['file_path'];
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                    $stmt = $pdo->prepare("DELETE FROM listing_images WHERE id = ?");
                    $stmt->execute([$imgId]);
                }
            }
            
            // Add new images
            $isFirst = empty($existingImages) || count($existingImages) - count($deleteImages) === 0;
            foreach ($newImages as $imgPath) {
                $stmt = $pdo->prepare("INSERT INTO listing_images (listing_id, file_path, is_primary) VALUES (?, ?, ?)");
                $stmt->execute([$listingId, $imgPath, $isFirst ? 1 : 0]);
                $isFirst = false;
            }
            
            $pdo->commit();
            
            header('Location: listing.php?id=' . $listingId);
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to update listing.';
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
                    <h3 class="mb-0"><i class="bi bi-pencil"></i> Edit Listing</h3>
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
                    
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo escapeOutput($listing['title']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category" name="category" required>
                                <?php foreach ($categories as $key => $value): ?>
                                    <option value="<?php echo escapeOutput($key); ?>" 
                                            <?php echo $listing['category'] === $key ? 'selected' : ''; ?>>
                                        <?php echo escapeOutput($value); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label">Price (₹) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="price" name="price" 
                                       value="<?php echo $listing['price']; ?>" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="condition" class="form-label">Condition <span class="text-danger">*</span></label>
                                <select class="form-select" id="condition" name="condition" required>
                                    <option value="New" <?php echo $listing['condition'] === 'New' ? 'selected' : ''; ?>>New</option>
                                    <option value="Like New" <?php echo $listing['condition'] === 'Like New' ? 'selected' : ''; ?>>Like New</option>
                                    <option value="Used" <?php echo $listing['condition'] === 'Used' ? 'selected' : ''; ?>>Used</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" rows="5" required><?php echo escapeOutput($listing['description']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location</label>
                                <input type="text" class="form-control" id="location" name="location" 
                                       value="<?php echo escapeOutput($listing['location']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="Available" <?php echo $listing['status'] === 'Available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="Sold" <?php echo $listing['status'] === 'Sold' ? 'selected' : ''; ?>>Sold</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="contact_pref" class="form-label">Contact Preference</label>
                            <select class="form-select" id="contact_pref" name="contact_pref">
                                <option value="phone" <?php echo $listing['contact_pref'] === 'phone' ? 'selected' : ''; ?>>Phone</option>
                                <option value="whatsapp" <?php echo $listing['contact_pref'] === 'whatsapp' ? 'selected' : ''; ?>>WhatsApp</option>
                                <option value="both" <?php echo $listing['contact_pref'] === 'both' ? 'selected' : ''; ?>>Both</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Existing Images</label>
                            <div class="row g-2">
                                <?php foreach ($existingImages as $img): ?>
                                    <div class="col-md-3">
                                        <div class="position-relative">
                                            <img src="<?php echo escapeOutput($img['file_path']); ?>" class="img-thumbnail" style="width: 100%; height: 150px; object-fit: cover;">
                                            <div class="form-check position-absolute top-0 end-0 m-1">
                                                <input class="form-check-input" type="checkbox" name="delete_images[]" value="<?php echo $img['id']; ?>" id="delete_<?php echo $img['id']; ?>">
                                                <label class="form-check-label text-white bg-dark px-1 rounded" for="delete_<?php echo $img['id']; ?>">Delete</label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_images" class="form-label">Add New Images</label>
                            <input type="file" class="form-control" id="new_images" name="new_images[]" 
                                   accept="image/jpeg,image/jpg,image/png" multiple>
                            <small class="text-muted">Max <?php echo MAX_IMAGES_PER_LISTING; ?> total images</small>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Update Listing</button>
                            <a href="listing.php?id=<?php echo $listingId; ?>" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


