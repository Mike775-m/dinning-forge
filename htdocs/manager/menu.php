<?php
// Database configuration - adjust as needed
require_once '../includes/session.php';
$session->requireRole(['manager', 'admin']);

$db = Database::getInstance();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_category':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                
                if (!empty($name)) {
                    $stmt = $db->prepare("INSERT INTO menu_categories (name, description) VALUES (?, ?)");
                    $stmt->bind_param("ss", $name, $description);
                    if ($stmt->execute()) {
                        $message = 'Category added successfully';
                    } else {
                        $error = 'Error adding category';
                    }
                } else {
                    $error = 'Category name is required';
                }
                break;
                
            case 'update_category':
                $id = $_POST['category_id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                
                $stmt = $db->prepare("UPDATE menu_categories SET name=?, description=? WHERE id=?");
                $stmt->bind_param("ssi", $name, $description, $id);
                if ($stmt->execute()) {
                    $message = 'Category updated successfully';
                } else {
                    $error = 'Error updating category';
                }
                break;
                
            case 'delete_category':
                $id = $_POST['category_id'];
                // Check if category has items
                $check = $db->query("SELECT COUNT(*) as count FROM menu_items WHERE category_id = $id")->fetch_assoc();
                if ($check['count'] > 0) {
                    $error = 'Cannot delete category with existing menu items. Move or delete items first.';
                } else {
                    $stmt = $db->prepare("DELETE FROM menu_categories WHERE id=?");
                    $stmt->bind_param("i", $id);
                    if ($stmt->execute()) {
                        $message = 'Category deleted successfully';
                    } else {
                        $error = 'Error deleting category';
                    }
                }
                break;
                
            case 'add_item':
                $category_id = $_POST['category_id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $price = $_POST['price'];
                $stock = $_POST['stock_quantity'];
                
                // Handle image upload
                $image = '';
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $targetDir = $_SERVER['DOCUMENT_ROOT'] . '/DiningForge/assets/images/menu-items/';
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    
                    if (in_array($extension, $allowed)) {
                        $filename = uniqid() . '.' . $extension;
                        $targetPath = $targetDir . $filename;
                        
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                            $image = $filename;
                        } else {
                            $error = "Failed to upload image.";
                        }
                    } else {
                        $error = "Only JPG, JPEG, PNG & GIF files are allowed.";
                    }
                }
                
                $stmt = $db->prepare("INSERT INTO menu_items (category_id, name, description, price, image, stock_quantity) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issdsi", $category_id, $name, $description, $price, $image, $stock);
                
                if ($stmt->execute()) {
                    $itemId = $db->insertId();
                    $threshold = $_POST['alert_threshold'] ?? 10;
                    $alertStmt = $db->prepare("INSERT INTO stock_alerts (menu_item_id, threshold) VALUES (?, ?)");
                    $alertStmt->bind_param("ii", $itemId, $threshold);
                    $alertStmt->execute();
                    $message = 'Menu item added successfully';
                } else {
                    $error = 'Error adding menu item';
                }
                break;
                
            case 'edit_item':
                $id = $_POST['item_id'];
                $category_id = $_POST['category_id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $price = $_POST['price'];
                $stock = $_POST['stock_quantity'];
                $is_available = isset($_POST['is_available']) ? 1 : 0;
                
                // Handle image update
                $image = $_POST['existing_image'] ?? '';
                if (isset($_FILES['new_image']) && $_FILES['new_image']['error'] === UPLOAD_ERR_OK) {
                    $targetDir = $_SERVER['DOCUMENT_ROOT'] . '/DiningForge/assets/images/menu-items/';
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $extension = strtolower(pathinfo($_FILES['new_image']['name'], PATHINFO_EXTENSION));
                    
                    if (in_array($extension, $allowed)) {
                        // Delete old image if exists
                        if (!empty($image) && file_exists($targetDir . $image)) {
                            unlink($targetDir . $image);
                        }
                        
                        $filename = uniqid() . '.' . $extension;
                        $targetPath = $targetDir . $filename;
                        
                        if (move_uploaded_file($_FILES['new_image']['tmp_name'], $targetPath)) {
                            $image = $filename;
                        }
                    }
                }
                
                $stmt = $db->prepare("UPDATE menu_items SET category_id=?, name=?, description=?, price=?, stock_quantity=?, is_available=?, image=? WHERE id=?");
                $stmt->bind_param("issdisi", $category_id, $name, $description, $price, $stock, $is_available, $image, $id);
                
                if ($stmt->execute()) {
                    // Update alert threshold
                    $threshold = $_POST['alert_threshold'] ?? 10;
                    $alertStmt = $db->prepare("UPDATE stock_alerts SET threshold=? WHERE menu_item_id=?");
                    $alertStmt->bind_param("ii", $threshold, $id);
                    $alertStmt->execute();
                    
                    $message = 'Menu item updated successfully';
                } else {
                    $error = 'Error updating menu item';
                }
                break;
                
            case 'delete_item':
                $id = $_POST['item_id'];
                // Get image to delete
                $imgResult = $db->query("SELECT image FROM menu_items WHERE id=$id")->fetch_assoc();
                if ($imgResult && !empty($imgResult['image'])) {
                    $imgPath = $_SERVER['DOCUMENT_ROOT'] . '/DiningForge/assets/images/menu-items/' . $imgResult['image'];
                    if (file_exists($imgPath)) {
                        unlink($imgPath);
                    }
                }
                
                $stmt = $db->prepare("DELETE FROM menu_items WHERE id=?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    $message = 'Menu item deleted successfully';
                } else {
                    $error = 'Error deleting menu item';
                }
                break;
        }
    }
}

// Get categories and items
$categories = $db->query("SELECT * FROM menu_categories ORDER BY sort_order, id");
$items = $db->query("
    SELECT mi.*, mc.name as category_name 
    FROM menu_items mi 
    JOIN menu_categories mc ON mi.category_id = mc.id 
    ORDER BY mc.sort_order, mc.id, mi.name
");

// Get item for editing (AJAX or direct)
$editItem = null;
if (isset($_GET['edit_id'])) {
    $editResult = $db->query("SELECT * FROM menu_items WHERE id = " . intval($_GET['edit_id']));
    if ($editResult && $editResult->num_rows > 0) {
        $editItem = $editResult->fetch_assoc();
        // Get threshold
        $thresholdResult = $db->query("SELECT threshold FROM stock_alerts WHERE menu_item_id = " . $editItem['id']);
        if ($thresholdResult && $thresholdResult->num_rows > 0) {
            $editItem['threshold'] = $thresholdResult->fetch_assoc()['threshold'];
        } else {
            $editItem['threshold'] = 10;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Management - Dining Forge</title>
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
        .menu-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            transition: all 0.3s;
            height: 100%;
            position: relative;
        }
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        .menu-image {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        .no-image {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        .price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2e7d32;
        }
        .stock-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0,0,0,0.75);
            backdrop-filter: blur(5px);
            color: white;
            padding: 5px 12px;
            border-radius: 25px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 1;
        }
        .category-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 15px;
            padding: 12px 20px;
            margin: 20px 0 20px 0;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .category-header h4 {
            margin: 0;
            font-weight: 600;
        }
        .btn-edit-category {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            border-radius: 8px;
            padding: 5px 12px;
            transition: 0.3s;
        }
        .btn-edit-category:hover {
            background: rgba(255,255,255,0.35);
        }
        .modal-content {
            border-radius: 20px;
            border: none;
        }
        .modal-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 20px 20px 0 0;
        }
        .btn-close-white {
            filter: brightness(0) invert(1);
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
        .action-buttons {
            display: flex;
            gap: 8px;
            margin-top: 10px;
        }
        .btn-sm-custom {
            padding: 5px 12px;
            font-size: 0.8rem;
            border-radius: 8px;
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
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <h2 class="mb-0"><i class="bi bi-menu-button-wide me-2"></i>Menu Management</h2>
            <div>
                <button class="btn btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                    <i class="bi bi-folder-plus"></i> Add Category
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                    <i class="bi bi-plus-circle"></i> Add Menu Item
                </button>
            </div>
        </div>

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

        <!-- Menu Items Grouped by Category -->
        <?php 
        $currentCategory = '';
        $categoryId = '';
        $categoriesResult = $db->query("SELECT * FROM menu_categories ORDER BY sort_order, id");
        while ($cat = $categoriesResult->fetch_assoc()):
            $catItems = $db->query("SELECT * FROM menu_items WHERE category_id = {$cat['id']} ORDER BY name");
            if ($catItems->num_rows > 0):
        ?>
            <div class="category-header">
                <h4><i class="bi bi-tag-fill me-2"></i><?php echo htmlspecialchars($cat['name']); ?></h4>
                <div>
                    <button class="btn-edit-category" onclick="editCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name']); ?>', '<?php echo htmlspecialchars($cat['description'] ?? ''); ?>')">
                        <i class="bi bi-pencil-square"></i> Edit
                    </button>
                    <button class="btn-edit-category ms-2 text-danger" onclick="deleteCategory(<?php echo $cat['id']; ?>)">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                </div>
            </div>
            <div class="row">
                <?php while ($item = $catItems->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="menu-card">
                        <?php if (!empty($item['image'])): ?>
                            <img src="/DiningForge/assets/images/menu-items/<?php echo $item['image']; ?>" 
                                 class="menu-image" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 onerror="this.onerror=null; this.parentNode.querySelector('.no-image')?.style.display='flex'; this.style.display='none';">
                            <div class="no-image" style="display: none;">
                                <i class="bi bi-image"></i>
                            </div>
                        <?php else: ?>
                            <div class="no-image">
                                <i class="bi bi-image"></i>
                            </div>
                        <?php endif; ?>
                        
                        <span class="stock-badge <?php echo $item['stock_quantity'] <= 10 ? 'bg-danger' : 'bg-success'; ?>">
                            <i class="bi bi-box"></i> Stock: <?php echo $item['stock_quantity']; ?>
                        </span>
                        
                        <div class="p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <h5 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-link text-dark" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="?edit_id=<?php echo $item['id']; ?>#editModal">
                                                <i class="bi bi-pencil"></i> Edit Item
                                            </a>
                                        </li>
                                        <li>
                                            <button class="dropdown-item text-danger" onclick="deleteItem(<?php echo $item['id']; ?>)">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            
                            <p class="text-muted small mb-2"><?php echo htmlspecialchars(substr($item['description'], 0, 80)) . (strlen($item['description']) > 80 ? '...' : ''); ?></p>
                            
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="price">KES <?php echo number_format($item['price'], 2); ?></span>
                                <span class="badge bg-<?php echo $item['is_available'] ? 'success' : 'secondary'; ?> px-3 py-2">
                                    <?php echo $item['is_available'] ? 'Available' : 'Unavailable'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php 
            endif;
        endwhile; 
        ?>
        
        <?php if ($categoriesResult->num_rows == 0): ?>
            <div class="text-center py-5">
                <i class="bi bi-emoji-frown" style="font-size: 4rem; color: #ccc;"></i>
                <h4 class="mt-3 text-muted">No categories yet</h4>
                <p>Click "Add Category" to get started with your menu.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-folder-plus me-2"></i>Add New Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_category">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Category Name</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g., Appetizers, Main Course, Desserts" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Description (Optional)</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Brief description of this category"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_category">
                        <input type="hidden" name="category_id" id="edit_category_id">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Category Name</label>
                            <input type="text" name="name" id="edit_category_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Description</label>
                            <textarea name="description" id="edit_category_desc" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Menu Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_item">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Category *</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Select Category</option>
                                    <?php 
                                    $cats = $db->query("SELECT * FROM menu_categories ORDER BY name");
                                    while ($cat = $cats->fetch_assoc()): 
                                    ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Item Name *</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g., Grilled Salmon" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Describe the ingredients and preparation"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Price (KES) *</label>
                                <input type="number" name="price" step="0.01" class="form-control" placeholder="0.00" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Initial Stock *</label>
                                <input type="number" name="stock_quantity" class="form-control" value="50" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Alert Threshold</label>
                                <input type="number" name="alert_threshold" class="form-control" value="10">
                                <small class="text-muted">Get notified when stock falls below this</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Item Image</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                <small class="text-muted">JPG, PNG, GIF (Max 5MB)</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Item Modal (Shows if edit_id is in URL) -->
    <div class="modal fade" id="editItemModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Menu Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="window.location.href='menu.php'"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_item">
                        <input type="hidden" name="item_id" id="edit_item_id" value="<?php echo $editItem['id'] ?? ''; ?>">
                        <input type="hidden" name="existing_image" id="edit_existing_image" value="<?php echo $editItem['image'] ?? ''; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Category *</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Select Category</option>
                                    <?php 
                                    $cats = $db->query("SELECT * FROM menu_categories ORDER BY name");
                                    while ($cat = $cats->fetch_assoc()): 
                                    ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ($editItem && $editItem['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Item Name *</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($editItem['name'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Description</label>
                            <textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($editItem['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Price (KES) *</label>
                                <input type="number" name="price" step="0.01" class="form-control" value="<?php echo $editItem['price'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Stock Quantity *</label>
                                <input type="number" name="stock_quantity" class="form-control" value="<?php echo $editItem['stock_quantity'] ?? 0; ?>" required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Alert Threshold</label>
                                <input type="number" name="alert_threshold" class="form-control" value="<?php echo $editItem['threshold'] ?? 10; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_available" id="is_available" <?php echo ($editItem && $editItem['is_available']) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-bold" for="is_available">
                                    Item is available for ordering
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Current Image</label>
                            <?php if ($editItem && !empty($editItem['image'])): ?>
                                <div class="mb-2">
                                    <img src="/DiningForge/assets/images/menu-items/<?php echo $editItem['image']; ?>" style="max-width: 150px; border-radius: 10px;" alt="Current image">
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No image uploaded</p>
                            <?php endif; ?>
                            <input type="file" name="new_image" class="form-control" accept="image/*">
                            <small class="text-muted">Leave empty to keep current image</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="window.location.href='menu.php'">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Auto-show edit modal if edit_id is in URL
    <?php if (isset($_GET['edit_id']) && $editItem): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var editModal = new bootstrap.Modal(document.getElementById('editItemModal'));
        editModal.show();
        
        // Remove edit_id from URL without reloading
        var url = new URL(window.location.href);
        url.searchParams.delete('edit_id');
        window.history.replaceState({}, document.title, url.pathname);
    });
    <?php endif; ?>
    
    function editCategory(id, name, description) {
        document.getElementById('edit_category_id').value = id;
        document.getElementById('edit_category_name').value = name;
        document.getElementById('edit_category_desc').value = description || '';
        var modal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
        modal.show();
    }
    
    function deleteCategory(id) {
        if (confirm('⚠️ Warning: Deleting a category will also delete all menu items inside it!\n\nAre you sure you want to delete this category?')) {
            let form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_category">
                <input type="hidden" name="category_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    function deleteItem(id) {
        if (confirm('Are you sure you want to delete this menu item? This action cannot be undone.')) {
            let form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_item">
                <input type="hidden" name="item_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>
</body>
</html>