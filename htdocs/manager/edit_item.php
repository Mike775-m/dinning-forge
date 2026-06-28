<?php
// edit_item.php - Complete working file for manager folder
require_once '../includes/session.php';
$session->requireRole(['manager', 'admin']);

$db = Database::getInstance();
$message = '';
$error = '';

// Get item ID from URL
$itemId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($itemId === 0) {
    header('Location: menu.php');
    exit;
}

// Fetch item details
$itemResult = $db->query("SELECT * FROM menu_items WHERE id = $itemId");
if ($itemResult->num_rows === 0) {
    header('Location: menu.php?error=Item not found');
    exit;
}
$item = $itemResult->fetch_assoc();

// Fetch stock alert threshold
$alertResult = $db->query("SELECT threshold FROM stock_alerts WHERE menu_item_id = $itemId");
$threshold = 10;
if ($alertResult && $alertResult->num_rows > 0) {
    $threshold = $alertResult->fetch_assoc()['threshold'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_item') {
    $category_id = intval($_POST['category_id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock_quantity']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $new_threshold = intval($_POST['alert_threshold']);
    
    // Validate inputs
    $errors = [];
    if (empty($name)) $errors[] = "Item name is required";
    if ($price <= 0) $errors[] = "Price must be greater than 0";
    if ($stock < 0) $errors[] = "Stock cannot be negative";
    if ($category_id <= 0) $errors[] = "Please select a category";
    
    // Handle image upload
    $image = $item['image']; // Keep existing image by default
    if (isset($_FILES['new_image']) && $_FILES['new_image']['error'] === UPLOAD_ERR_OK) {
        $targetDir = $_SERVER['DOCUMENT_ROOT'] . '/DiningForge/assets/images/menu-items/';
        
        // Create directory if it doesn't exist
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        
        // Validate file type
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($fileInfo, $_FILES['new_image']['tmp_name']);
        finfo_close($fileInfo);
        
        $extension = strtolower(pathinfo($_FILES['new_image']['name'], PATHINFO_EXTENSION));
        
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (in_array($mimeType, $allowedMimes) && in_array($extension, $allowed)) {
            // Generate unique filename
            $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $name) . '.' . $extension;
            $targetPath = $targetDir . $filename;
            
            // Compress and save image
            $imageData = file_get_contents($_FILES['new_image']['tmp_name']);
            $img = imagecreatefromstring($imageData);
            
            if ($img) {
                // Resize if too large (max 800x600)
                $width = imagesx($img);
                $height = imagesy($img);
                $maxWidth = 800;
                $maxHeight = 600;
                
                if ($width > $maxWidth || $height > $maxHeight) {
                    $ratio = min($maxWidth / $width, $maxHeight / $height);
                    $newWidth = intval($width * $ratio);
                    $newHeight = intval($height * $ratio);
                    
                    $resizedImg = imagecreatetruecolor($newWidth, $newHeight);
                    
                    // Preserve transparency for PNG
                    if ($extension === 'png') {
                        imagealphablending($resizedImg, false);
                        imagesavealpha($resizedImg, true);
                        $transparent = imagecolorallocatealpha($resizedImg, 0, 0, 0, 127);
                        imagefilledrectangle($resizedImg, 0, 0, $newWidth, $newHeight, $transparent);
                    }
                    
                    imagecopyresampled($resizedImg, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    imagedestroy($img);
                    $img = $resizedImg;
                }
                
                // Save based on extension
                if ($extension === 'png') {
                    imagepng($img, $targetPath, 8);
                } elseif ($extension === 'gif') {
                    imagegif($img, $targetPath);
                } else {
                    imagejpeg($img, $targetPath, 85);
                }
                imagedestroy($img);
                
                // Delete old image if exists
                if (!empty($item['image']) && file_exists($targetDir . $item['image'])) {
                    unlink($targetDir . $item['image']);
                }
                
                $image = $filename;
            } else {
                // Fallback to move_uploaded_file if GD fails
                if (move_uploaded_file($_FILES['new_image']['tmp_name'], $targetPath)) {
                    if (!empty($item['image']) && file_exists($targetDir . $item['image'])) {
                        unlink($targetDir . $item['image']);
                    }
                    $image = $filename;
                } else {
                    $errors[] = "Failed to upload image";
                }
            }
        } else {
            $errors[] = "Only JPG, JPEG, PNG, GIF, and WEBP files are allowed";
        }
    }
    
    // Also handle remove image option
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        $targetDir = $_SERVER['DOCUMENT_ROOT'] . '/DiningForge/assets/images/menu-items/';
        if (!empty($item['image']) && file_exists($targetDir . $item['image'])) {
            unlink($targetDir . $item['image']);
        }
        $image = '';
    }
    
    if (empty($errors)) {
        // Update menu item
        $stmt = $db->prepare("UPDATE menu_items SET category_id=?, name=?, description=?, price=?, stock_quantity=?, is_available=?, image=? WHERE id=?");
        $stmt->bind_param("issdsisi", $category_id, $name, $description, $price, $stock, $is_available, $image, $itemId);
        
        if ($stmt->execute()) {
            // Update or insert stock alert threshold
            $checkAlert = $db->query("SELECT id FROM stock_alerts WHERE menu_item_id = $itemId");
            if ($checkAlert && $checkAlert->num_rows > 0) {
                $alertStmt = $db->prepare("UPDATE stock_alerts SET threshold = ? WHERE menu_item_id = ?");
                $alertStmt->bind_param("ii", $new_threshold, $itemId);
                $alertStmt->execute();
            } else {
                $alertStmt = $db->prepare("INSERT INTO stock_alerts (menu_item_id, threshold) VALUES (?, ?)");
                $alertStmt->bind_param("ii", $itemId, $new_threshold);
                $alertStmt->execute();
            }
            
            $message = "Menu item updated successfully!";
            
            // Refresh item data
            $itemResult = $db->query("SELECT * FROM menu_items WHERE id = $itemId");
            $item = $itemResult->fetch_assoc();
        } else {
            $error = "Error updating menu item: " . $db->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Get all categories for dropdown
$categories = $db->query("SELECT * FROM menu_categories ORDER BY sort_order, name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu Item - Dining Forge Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        body {
            background: #f0f2f5;
        }
        .sidebar {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            color: white;
            padding: 25px 20px;
            box-shadow: 2px 0 20px rgba(0,0,0,0.1);
            z-index: 100;
        }
        .sidebar h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(255,255,255,0.2);
        }
        .sidebar a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 12px 15px;
            display: block;
            border-radius: 12px;
            margin-bottom: 8px;
            transition: all 0.3s;
            font-weight: 500;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(5px);
        }
        .sidebar a i {
            margin-right: 12px;
            width: 24px;
        }
        .main-content {
            margin-left: 280px;
            padding: 25px 35px;
        }
        .form-container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #1a1a2e;
        }
        .form-control, .form-select {
            border-radius: 12px;
            padding: 10px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        .current-image {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }
        .current-image img {
            max-width: 200px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        .btn-secondary {
            border-radius: 12px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .stock-warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 12px 15px;
            border-radius: 10px;
            margin-top: 10px;
        }
        .preview-image {
            margin-top: 15px;
            display: none;
        }
        .preview-image img {
            max-width: 150px;
            border-radius: 10px;
            border: 2px solid #667eea;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                min-height: auto;
                position: relative;
                padding: 15px;
            }
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }
        .breadcrumb {
            background: transparent;
            padding: 0;
            margin-bottom: 20px;
        }
        .breadcrumb-item a {
            color: #667eea;
            text-decoration: none;
        }
        .alert {
            border-radius: 12px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h3><i class="bi bi-shield-fill-check me-2"></i>Dining Forge</h3>
        <nav>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="menu.php" class="active"><i class="bi bi-menu-button-wide"></i> Menu Management</a>
            <a href="stock.php"><i class="bi bi-box-seam"></i> Stock Alerts</a>
            <a href="reservations.php"><i class="bi bi-calendar-check"></i> Reservations</a>
            <a href="reports.php"><i class="bi bi-graph-up"></i> Sales Reports</a>
            <a href="staff.php"><i class="bi bi-people"></i> Staff Activity</a>
            <hr class="bg-white opacity-25">
            <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="menu.php">Menu Management</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Item</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-pencil-square me-2"></i>Edit Menu Item</h2>
            <a href="menu.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Menu
            </a>
        </div>

        <!-- Alert Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Edit Form -->
        <div class="form-container">
            <form method="POST" enctype="multipart/form-data" id="editForm">
                <input type="hidden" name="action" value="update_item">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Category *</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo ($item['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Item Name *</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($item['name']); ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>
                    <small class="text-muted">Describe the ingredients, preparation, and serving style</small>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Price (KES) *</label>
                        <div class="input-group">
                            <span class="input-group-text">KES</span>
                            <input type="number" name="price" step="0.01" class="form-control" value="<?php echo $item['price']; ?>" required>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Stock Quantity *</label>
                        <input type="number" name="stock_quantity" class="form-control" value="<?php echo $item['stock_quantity']; ?>" required min="0">
                        <?php if ($item['stock_quantity'] <= 10): ?>
                            <div class="stock-warning mt-2">
                                <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                                <small>Low stock! Current stock is <?php echo $item['stock_quantity']; ?> units</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Stock Alert Threshold</label>
                        <input type="number" name="alert_threshold" class="form-control" value="<?php echo $threshold; ?>" min="1">
                        <small class="text-muted">Get notified when stock falls below this number</small>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_available" id="is_available" <?php echo $item['is_available'] ? 'checked' : ''; ?>>
                        <label class="form-check-label fw-bold" for="is_available">
                            <i class="bi bi-check-circle"></i> Item is available for ordering
                        </label>
                    </div>
                </div>
                
                <!-- Image Section -->
                <div class="mb-4">
                    <label class="form-label">Item Image</label>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="current-image">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="/DiningForge/assets/images/menu-items/<?php echo $item['image']; ?>" 
                                         alt="Current image" 
                                         id="currentImagePreview"
                                         onerror="this.onerror=null; this.src='https://placehold.co/200x150?text=No+Image';">
                                    <div class="mt-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1">
                                            <label class="form-check-label text-danger" for="remove_image">
                                                <i class="bi bi-trash"></i> Remove current image
                                            </label>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-muted py-4">
                                        <i class="bi bi-image" style="font-size: 3rem;"></i>
                                        <p class="mt-2">No image uploaded</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Upload New Image</label>
                            <input type="file" name="new_image" class="form-control" accept="image/*" id="newImageInput">
                            <small class="text-muted">Allowed formats: JPG, JPEG, PNG, GIF, WEBP. Max 5MB</small>
                            <div class="preview-image" id="imagePreview">
                                <p class="mt-2 mb-1 small">Preview:</p>
                                <img id="previewImg" src="#" alt="Preview">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="d-flex justify-content-end gap-3 mt-4 pt-3 border-top">
                    <a href="menu.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Additional Info Card -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="form-container">
                    <h6><i class="bi bi-info-circle"></i> Item Information</h6>
                    <hr>
                    <p class="mb-1"><strong>Created:</strong> <?php echo $item['created_at'] ?? 'N/A'; ?></p>
                    <p class="mb-0"><strong>Last Updated:</strong> <?php echo $item['updated_at'] ?? 'Just now'; ?></p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-container">
                    <h6><i class="bi bi-lightbulb"></i> Pro Tips</h6>
                    <hr>
                    <ul class="mb-0">
                        <li>Use high-quality images for better customer engagement</li>
                        <li>Keep descriptions concise but descriptive</li>
                        <li>Set appropriate stock alerts to avoid running out</li>
                        <li>Mark items unavailable when temporarily out of stock</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview functionality
        const newImageInput = document.getElementById('newImageInput');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        const removeImageCheckbox = document.getElementById('remove_image');
        const currentImagePreview = document.getElementById('currentImagePreview');
        
        if (newImageInput) {
            newImageInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        previewImg.src = event.target.result;
                        imagePreview.style.display = 'block';
                        previewImg.style.display = 'block';
                        
                        // If new image is selected, uncheck remove image
                        if (removeImageCheckbox) {
                            removeImageCheckbox.checked = false;
                        }
                    }
                    reader.readAsDataURL(file);
                } else {
                    imagePreview.style.display = 'none';
                }
            });
        }
        
        // Handle remove image checkbox
        if (removeImageCheckbox) {
            removeImageCheckbox.addEventListener('change', function(e) {
                if (this.checked) {
                    // Clear any new image selection
                    if (newImageInput) {
                        newImageInput.value = '';
                        imagePreview.style.display = 'none';
                    }
                    // Optionally hide current image preview
                    if (currentImagePreview) {
                        currentImagePreview.style.opacity = '0.5';
                    }
                } else {
                    if (currentImagePreview) {
                        currentImagePreview.style.opacity = '1';
                    }
                }
            });
        }
        
        // Form validation
        const form = document.getElementById('editForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const name = document.querySelector('input[name="name"]').value.trim();
                const price = document.querySelector('input[name="price"]').value;
                const category = document.querySelector('select[name="category_id"]').value;
                
                if (!name) {
                    e.preventDefault();
                    alert('Please enter an item name');
                    return false;
                }
                
                if (!category) {
                    e.preventDefault();
                    alert('Please select a category');
                    return false;
                }
                
                if (parseFloat(price) <= 0) {
                    e.preventDefault();
                    alert('Please enter a valid price greater than 0');
                    return false;
                }
                
                return true;
            });
        }
        
        // Preview removal of current image
        if (removeImageCheckbox) {
            removeImageCheckbox.addEventListener('change', function() {
                if (this.checked && currentImagePreview) {
                    currentImagePreview.style.filter = 'grayscale(1)';
                    currentImagePreview.style.opacity = '0.5';
                } else if (currentImagePreview) {
                    currentImagePreview.style.filter = 'none';
                    currentImagePreview.style.opacity = '1';
                }
            });
        }
    </script>
</body>
</html>