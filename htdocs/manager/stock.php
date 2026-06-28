<?php
require_once '../includes/session.php';
$session->requireRole(['manager', 'admin']);

$db = Database::getInstance();
$message = '';
$error = '';

// Handle stock actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_stock':
                $item_id = (int)$_POST['item_id'];
                $quantity = (int)$_POST['quantity'];
                $notes = trim($_POST['notes'] ?? '');
                
                $stmt = $db->prepare("UPDATE menu_items SET stock_quantity = ? WHERE id = ?");
                $stmt->bind_param("ii", $quantity, $item_id);
                
                if ($stmt->execute()) {
                    // Log stock update
                    $userId = $session->getUserId();
                    $logStmt = $db->prepare("
                        INSERT INTO stock_movements (item_id, quantity, type, notes, created_by, created_at) 
                        VALUES (?, ?, 'manual', ?, ?, NOW())
                    ");
                    $logStmt->bind_param("iisi", $item_id, $quantity, $notes, $userId);
                    $logStmt->execute();
                    
                    $message = "Stock updated successfully";
                } else {
                    $error = "Error updating stock";
                }
                break;
                
            case 'restock':
                $item_id = (int)$_POST['item_id'];
                $restock_quantity = (int)$_POST['restock_quantity'];
                $notes = trim($_POST['notes'] ?? 'Restocked');
                
                // Get current stock
                $getStock = $db->prepare("SELECT stock_quantity FROM menu_items WHERE id = ?");
                $getStock->bind_param("i", $item_id);
                $getStock->execute();
                $stockResult = $getStock->get_result();
                $current = $stockResult->fetch_assoc();
                
                $new_quantity = $current['stock_quantity'] + $restock_quantity;
                
                $stmt = $db->prepare("UPDATE menu_items SET stock_quantity = ? WHERE id = ?");
                $stmt->bind_param("ii", $new_quantity, $item_id);
                
                if ($stmt->execute()) {
                    // Log restock
                    $userId = $session->getUserId();
                    $logStmt = $db->prepare("
                        INSERT INTO stock_movements (item_id, quantity, type, notes, created_by, created_at) 
                        VALUES (?, ?, 'restock', ?, ?, NOW())
                    ");
                    $logStmt->bind_param("iisi", $item_id, $restock_quantity, $notes, $userId);
                    $logStmt->execute();
                    
                    $message = "Stock restocked successfully";
                } else {
                    $error = "Error restocking";
                }
                break;
                
            case 'set_alert':
                $item_id = (int)$_POST['item_id'];
                $threshold = (int)$_POST['threshold'];
                
                // Check if alert exists
                $check = $db->prepare("SELECT id FROM stock_alerts WHERE menu_item_id = ?");
                $check->bind_param("i", $item_id);
                $check->execute();
                $checkResult = $check->get_result();
                
                if ($checkResult->num_rows > 0) {
                    $stmt = $db->prepare("UPDATE stock_alerts SET threshold = ? WHERE menu_item_id = ?");
                    $stmt->bind_param("ii", $threshold, $item_id);
                } else {
                    $stmt = $db->prepare("INSERT INTO stock_alerts (menu_item_id, threshold) VALUES (?, ?)");
                    $stmt->bind_param("ii", $item_id, $threshold);
                }
                
                if ($stmt->execute()) {
                    $message = "Stock alert threshold updated";
                } else {
                    $error = "Error setting alert";
                }
                break;
                
            case 'bulk_restock':
                $items = $_POST['items'] ?? [];
                $restock_amount = (int)($_POST['bulk_restock_amount'] ?? 50);
                $userId = $session->getUserId();
                
                foreach ($items as $item_id) {
                    $item_id = (int)$item_id;
                    $getStock = $db->prepare("SELECT stock_quantity FROM menu_items WHERE id = ?");
                    $getStock->bind_param("i", $item_id);
                    $getStock->execute();
                    $stockResult = $getStock->get_result();
                    $current = $stockResult->fetch_assoc();
                    
                    $new_quantity = $current['stock_quantity'] + $restock_amount;
                    
                    $stmt = $db->prepare("UPDATE menu_items SET stock_quantity = ? WHERE id = ?");
                    $stmt->bind_param("ii", $new_quantity, $item_id);
                    $stmt->execute();
                    
                    // Log restock
                    $logStmt = $db->prepare("
                        INSERT INTO stock_movements (item_id, quantity, type, notes, created_by, created_at) 
                        VALUES (?, ?, 'bulk_restock', 'Bulk restock', ?, NOW())
                    ");
                    $logStmt->bind_param("iii", $item_id, $restock_amount, $userId);
                    $logStmt->execute();
                }
                
                $message = "Bulk restock completed";
                break;
        }
    }
}

// Get stock items with alerts - FIXED: removed problematic bind_param
$stockItemsQuery = "
    SELECT mi.*, 
           mc.name as category_name,
           sa.threshold,
           CASE 
               WHEN sa.threshold IS NOT NULL AND mi.stock_quantity <= sa.threshold THEN 'low'
               WHEN mi.stock_quantity <= 5 THEN 'critical'
               ELSE 'normal'
           END as stock_status
    FROM menu_items mi
    JOIN menu_categories mc ON mi.category_id = mc.id
    LEFT JOIN stock_alerts sa ON mi.id = sa.menu_item_id
    ORDER BY 
        CASE 
            WHEN mi.stock_quantity <= 5 THEN 1
            WHEN sa.threshold IS NOT NULL AND mi.stock_quantity <= sa.threshold THEN 2
            ELSE 3
        END,
        mi.stock_quantity ASC
";
$stockItems = $db->query($stockItemsQuery);

// Get low stock items (for alerts)
$lowStockQuery = "
    SELECT mi.*, mc.name as category_name, sa.threshold
    FROM menu_items mi
    JOIN menu_categories mc ON mi.category_id = mc.id
    JOIN stock_alerts sa ON mi.id = sa.menu_item_id
    WHERE mi.stock_quantity <= sa.threshold
    ORDER BY mi.stock_quantity ASC
";
$lowStock = $db->query($lowStockQuery);

// Get stock movement history
$movementsQuery = "
    SELECT sm.*, mi.name as item_name, u.full_name as created_by_name
    FROM stock_movements sm
    JOIN menu_items mi ON sm.item_id = mi.id
    LEFT JOIN users u ON sm.created_by = u.id
    ORDER BY sm.created_at DESC
    LIMIT 50
";
$movements = $db->query($movementsQuery);

// Get categories for filtering
$categories = $db->query("SELECT * FROM menu_categories ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
        }

        /* Sidebar Styles */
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
            transition: all 0.3s;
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

        /* Stock Cards */
        .stock-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border-left: 4px solid transparent;
        }
        
        .stock-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .stock-card.normal {
            border-left-color: #48bb78;
        }
        
        .stock-card.low {
            border-left-color: #ecc94b;
            background: #fffff0;
        }
        
        .stock-card.critical {
            border-left-color: #f56565;
            background: #fff5f5;
        }
        
        .stock-progress {
            height: 10px;
            border-radius: 5px;
            background: #edf2f7;
            margin: 10px 0;
            overflow: hidden;
        }
        
        .stock-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 5px;
            transition: width 0.3s;
        }
        
        .stock-progress-bar.low {
            background: linear-gradient(90deg, #ecc94b, #d69e2e);
        }
        
        .stock-progress-bar.critical {
            background: linear-gradient(90deg, #f56565, #e53e3e);
        }
        
        .alert-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .alert-badge.critical {
            background: #f56565;
            color: white;
        }
        
        .alert-badge.low {
            background: #ecc94b;
            color: #744210;
        }
        
        .alert-badge.normal {
            background: #48bb78;
            color: white;
        }
        
        .stock-value {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .movement-item {
            padding: 10px;
            border-bottom: 1px solid #edf2f7;
            transition: background 0.3s;
        }
        
        .movement-item:hover {
            background: #f7fafc;
        }
        
        .filter-bar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .bulk-actions {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            border-radius: 50px;
            padding: 10px 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            display: none;
            z-index: 1000;
        }
        
        .bulk-actions.show {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: none;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        h2, .text-white {
            color: #1a1a2e !important;
        }
        
        .text-white-50 {
            color: #666 !important;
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
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h3><i class="bi bi-shield-fill-check me-2"></i>Dining Forge</h3>
        <nav>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="menu.php"><i class="bi bi-menu-button-wide"></i> Menu Management</a>
            <a href="stock.php" class="active"><i class="bi bi-box-seam"></i> Stock Alerts</a>
            <a href="reservations.php"><i class="bi bi-calendar-check"></i> Reservations</a>
            <a href="reports.php"><i class="bi bi-graph-up"></i> Sales Reports</a>
            <a href="staff.php"><i class="bi bi-people"></i> Staff Activity</a>
            <hr class="bg-white opacity-25">
            <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-box-seam me-2"></i>Stock Management</h2>
                <p class="text-muted">Monitor and manage inventory levels</p>
            </div>
            <div>
                <button class="btn btn-outline-secondary me-2" onclick="exportStockReport()">
                    <i class="bi bi-download"></i> Export
                </button>
                <button class="btn btn-primary" onclick="showBulkRestock()">
                    <i class="bi bi-boxes"></i> Bulk Restock
                </button>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Low Stock Alerts -->
        <?php if ($lowStock && $lowStock->num_rows > 0): ?>
            <div class="alert alert-warning mb-4">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-3" style="font-size: 2rem;"></i>
                    <div>
                        <h5 class="mb-1">Low Stock Alert!</h5>
                        <p class="mb-0"><?php echo $lowStock->num_rows; ?> items are below their threshold. Please restock soon.</p>
                    </div>
                    <button class="btn btn-warning ms-auto" onclick="scrollToLowStock()">
                        View Items
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" action="" class="row g-3" id="filterForm">
                <div class="col-md-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select" onchange="this.form.submit()">
                        <option value="all">All Categories</option>
                        <?php 
                        if ($categories) {
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Stock Status</label>
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="all">All Items</option>
                        <option value="critical" <?php echo (isset($_GET['status']) && $_GET['status'] == 'critical') ? 'selected' : ''; ?>>Critical (≤5)</option>
                        <option value="low" <?php echo (isset($_GET['status']) && $_GET['status'] == 'low') ? 'selected' : ''; ?>>Low Stock</option>
                        <option value="normal" <?php echo (isset($_GET['status']) && $_GET['status'] == 'normal') ? 'selected' : ''; ?>>Normal</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Search items..." 
                           value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                </div>
                
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Apply Filters
                    </button>
                </div>
            </form>
        </div>

        <!-- Stock Items Grid -->
        <div class="row">
            <?php 
            if ($stockItems && $stockItems->num_rows > 0) {
                $stockItems->data_seek(0);
                while ($item = $stockItems->fetch_assoc()): 
                    // Apply additional filters
                    if (isset($_GET['category']) && $_GET['category'] != 'all' && $_GET['category'] != $item['category_id']) continue;
                    if (isset($_GET['status']) && $_GET['status'] != 'all' && $_GET['status'] != $item['stock_status']) continue;
                    if (isset($_GET['search']) && !empty($_GET['search'])) {
                        $search = strtolower($_GET['search']);
                        if (strpos(strtolower($item['name']), $search) === false && 
                            strpos(strtolower($item['category_name']), $search) === false) {
                            continue;
                        }
                    }
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="stock-card <?php echo $item['stock_status']; ?>" id="item-<?php echo $item['id']; ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <small class="text-muted"><?php echo htmlspecialchars($item['category_name']); ?></small>
                            </div>
                            <div>
                                <span class="alert-badge <?php echo $item['stock_status']; ?>">
                                    <?php 
                                    echo $item['stock_status'] == 'critical' ? 'Critical' : 
                                         ($item['stock_status'] == 'low' ? 'Low Stock' : 'Normal'); 
                                    ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="stock-value text-center my-3">
                            <?php echo (int)$item['stock_quantity']; ?> units
                        </div>
                        
                        <div class="stock-progress">
                            <?php 
                            $threshold = $item['threshold'] ?? 10;
                            $maxValue = max($threshold, (int)$item['stock_quantity']);
                            $percentage = $maxValue > 0 ? min(( (int)$item['stock_quantity'] / $maxValue) * 100, 100) : 0;
                            ?>
                            <div class="stock-progress-bar <?php echo $item['stock_status']; ?>" 
                                 style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <small class="text-muted">Alert at: <?php echo (int)$threshold; ?> units</small>
                            <small class="text-muted">Min: 0</small>
                        </div>
                        
                        <div class="btn-group w-100">
                            <button class="btn btn-sm btn-outline-primary" onclick="showUpdateStock(<?php echo $item['id']; ?>, '<?php echo addslashes($item['name']); ?>', <?php echo (int)$item['stock_quantity']; ?>)">
                                <i class="bi bi-pencil"></i> Update
                            </button>
                            <button class="btn btn-sm btn-outline-success" onclick="showRestock(<?php echo $item['id']; ?>, '<?php echo addslashes($item['name']); ?>')">
                                <i class="bi bi-plus-circle"></i> Restock
                            </button>
                            <button class="btn btn-sm btn-outline-warning" onclick="showSetAlert(<?php echo $item['id']; ?>, '<?php echo addslashes($item['name']); ?>', <?php echo (int)$threshold; ?>)">
                                <i class="bi bi-bell"></i> Alert
                            </button>
                        </div>
                        
                        <div class="form-check mt-2">
                            <input class="form-check-input bulk-select" type="checkbox" value="<?php echo $item['id']; ?>" id="bulk-<?php echo $item['id']; ?>">
                            <label class="form-check-label" for="bulk-<?php echo $item['id']; ?>">
                                Select for bulk action
                            </label>
                        </div>
                    </div>
                </div>
            <?php 
                endwhile;
            } else { 
            ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                        <h4 class="mt-3 text-muted">No menu items found</h4>
                        <p>Add menu items to start managing stock.</p>
                        <a href="menu.php" class="btn btn-primary">Go to Menu Management</a>
                    </div>
                </div>
            <?php } ?>
        </div>

        <!-- Stock Movement History -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Stock Movements</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date/Time</th>
                                        <th>Item</th>
                                        <th>Type</th>
                                        <th>Quantity</th>
                                        <th>Notes</th>
                                        <th>Updated By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if ($movements && $movements->num_rows > 0) {
                                        while ($movement = $movements->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><?php echo date('M d, Y H:i', strtotime($movement['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($movement['item_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $movement['type'] == 'restock' ? 'success' : 
                                                    ($movement['type'] == 'manual' ? 'info' : 'primary'); 
                                            ?>">
                                                <?php echo ucfirst($movement['type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo (int)$movement['quantity']; ?></td>
                                        <td><?php echo htmlspecialchars($movement['notes']); ?></td>
                                        <td><?php echo htmlspecialchars($movement['created_by_name'] ?? 'System'); ?></td>
                                    </tr>
                                    <?php 
                                        endwhile;
                                    } else { 
                                    ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No stock movements recorded yet</td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk Actions Bar -->
    <div class="bulk-actions" id="bulkActions">
        <span id="selectedCount">0</span> items selected
        <button class="btn btn-success btn-sm" onclick="bulkRestock()">
            <i class="bi bi-boxes"></i> Restock Selected
        </button>
        <button class="btn btn-secondary btn-sm" onclick="clearBulkSelection()">
            <i class="bi bi-x"></i> Clear
        </button>
    </div>

    <!-- Update Stock Modal -->
    <div class="modal fade" id="updateStockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Stock - <span id="updateItemName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_stock">
                        <input type="hidden" name="item_id" id="updateItemId">
                        
                        <div class="mb-3">
                            <label class="form-label">Current Stock</label>
                            <input type="number" class="form-control" id="currentStock" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">New Stock Quantity</label>
                            <input type="number" name="quantity" class="form-control" required min="0">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Stock</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Restock Modal -->
    <div class="modal fade" id="restockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Restock - <span id="restockItemName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="restock">
                        <input type="hidden" name="item_id" id="restockItemId">
                        
                        <div class="mb-3">
                            <label class="form-label">Quantity to Add</label>
                            <input type="number" name="restock_quantity" class="form-control" required min="1" value="50">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <input type="text" name="notes" class="form-control" value="Restocked">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Restock</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Set Alert Modal -->
    <div class="modal fade" id="setAlertModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Set Alert Threshold - <span id="alertItemName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="set_alert">
                        <input type="hidden" name="item_id" id="alertItemId">
                        
                        <div class="mb-3">
                            <label class="form-label">Alert Threshold</label>
                            <input type="number" name="threshold" class="form-control" required min="1" id="alertThreshold">
                            <small class="text-muted">You'll be notified when stock falls below this number</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Set Alert</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bulk Restock Modal -->
    <div class="modal fade" id="bulkRestockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulk Restock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="bulkRestockForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="bulk_restock">
                        
                        <div id="selectedItemsList" class="mb-3">
                            <!-- Selected items will be listed here -->
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Restock Amount (per item)</label>
                            <input type="number" name="bulk_restock_amount" class="form-control" required min="1" value="50">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Process Bulk Restock</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Bulk selection
    let selectedItems = new Set();
    
    document.querySelectorAll('.bulk-select').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                selectedItems.add(this.value);
            } else {
                selectedItems.delete(this.value);
            }
            updateBulkActions();
        });
    });
    
    function updateBulkActions() {
        const count = selectedItems.size;
        const bulkActions = document.getElementById('bulkActions');
        
        if (count > 0) {
            bulkActions.classList.add('show');
            document.getElementById('selectedCount').textContent = count;
        } else {
            bulkActions.classList.remove('show');
        }
    }
    
    function clearBulkSelection() {
        document.querySelectorAll('.bulk-select').forEach(checkbox => {
            checkbox.checked = false;
        });
        selectedItems.clear();
        updateBulkActions();
    }
    
    function bulkRestock() {
        if (selectedItems.size === 0) {
            alert('Please select items first');
            return;
        }
        
        const items = Array.from(selectedItems);
        const list = document.getElementById('selectedItemsList');
        
        let html = '<p><strong>Selected items:</strong></p><ul>';
        items.forEach(id => {
            const itemCard = document.querySelector(`#item-${id}`);
            const itemName = itemCard ? itemCard.querySelector('h5').textContent : 'Item';
            html += `<li>${itemName}</li><input type="hidden" name="items[]" value="${id}">`;
        });
        html += '</ul>';
        list.innerHTML = html;
        
        new bootstrap.Modal(document.getElementById('bulkRestockModal')).show();
    }
    
    // Stock management functions
    function showUpdateStock(id, name, current) {
        document.getElementById('updateItemId').value = id;
        document.getElementById('updateItemName').textContent = name;
        document.getElementById('currentStock').value = current;
        new bootstrap.Modal(document.getElementById('updateStockModal')).show();
    }
    
    function showRestock(id, name) {
        document.getElementById('restockItemId').value = id;
        document.getElementById('restockItemName').textContent = name;
        new bootstrap.Modal(document.getElementById('restockModal')).show();
    }
    
    function showSetAlert(id, name, current) {
        document.getElementById('alertItemId').value = id;
        document.getElementById('alertItemName').textContent = name;
        document.getElementById('alertThreshold').value = current;
        new bootstrap.Modal(document.getElementById('setAlertModal')).show();
    }
    
    function showBulkRestock() {
        if (selectedItems.size === 0) {
            alert('Please select items using the checkboxes first');
            return;
        }
        bulkRestock();
    }
    
    function scrollToLowStock() {
        const firstLowStock = document.querySelector('.stock-card.low, .stock-card.critical');
        if (firstLowStock) {
            firstLowStock.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
    
    function exportStockReport() {
        window.location.href = 'export-stock.php?' + new URLSearchParams(window.location.search).toString();
    }
    
    // Auto-refresh every 5 minutes (300000 ms)
    setTimeout(() => {
        location.reload();
    }, 300000);
    
    // Initialize bulk actions on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Add event listeners to dynamically loaded checkboxes
        const observer = new MutationObserver(function() {
            document.querySelectorAll('.bulk-select').forEach(checkbox => {
                if (!checkbox.hasListener) {
                    checkbox.addEventListener('change', function() {
                        if (this.checked) {
                            selectedItems.add(this.value);
                        } else {
                            selectedItems.delete(this.value);
                        }
                        updateBulkActions();
                    });
                    checkbox.hasListener = true;
                }
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    });
    </script>
</body>
</html>