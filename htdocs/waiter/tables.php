<?php
require_once '../includes/session.php';
$session->requireRole(['waiter', 'manager', 'admin']);

$db = Database::getInstance();
$message = '';
$error = '';

// Handle table actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                $table_id = $_POST['table_id'];
                $status = $_POST['status'];
                
                $stmt = $db->prepare("UPDATE tables SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $status, $table_id);
                
                if ($stmt->execute()) {
                    $message = "Table status updated successfully";
                    $session->logActivity('table_updated', "Table #$table_id status changed to $status");
                } else {
                    $error = "Error updating table status";
                }
                break;
                
            case 'assign_order':
                $table_id = $_POST['table_id'];
                $order_id = $_POST['order_id'];
                
                $stmt = $db->prepare("UPDATE orders SET table_id = ? WHERE id = ?");
                $stmt->bind_param("ii", $table_id, $order_id);
                
                if ($stmt->execute()) {
                    // Update table status to occupied
                    $tableStmt = $db->prepare("UPDATE tables SET status = 'occupied' WHERE id = ?");
                    $tableStmt->bind_param("i", $table_id);
                    $tableStmt->execute();
                    
                    $message = "Order assigned to table successfully";
                } else {
                    $error = "Error assigning order to table";
                }
                break;
                
            case 'clear_table':
                $table_id = $_POST['table_id'];
                
                // Check if table has active orders
                $checkOrders = $db->prepare("
                    SELECT id FROM orders 
                    WHERE table_id = ? AND status NOT IN ('completed', 'cancelled')
                ");
                $checkOrders->bind_param("i", $table_id);
                $checkOrders->execute();
                $checkOrders->store_result();
                
                if ($checkOrders->num_rows > 0) {
                    $error = "Cannot clear table with active orders";
                } else {
                    $stmt = $db->prepare("UPDATE tables SET status = 'available' WHERE id = ?");
                    $stmt->bind_param("i", $table_id);
                    
                    if ($stmt->execute()) {
                        $message = "Table cleared successfully";
                        $session->logActivity('table_cleared', "Table #$table_id cleared");
                    } else {
                        $error = "Error clearing table";
                    }
                }
                break;
                
            case 'reserve_table':
                $table_id = $_POST['table_id'];
                $customer_name = $_POST['customer_name'];
                $customer_phone = $_POST['customer_phone'];
                $guests = $_POST['guests'];
                $notes = $_POST['notes'] ?? '';
                
                // Create walk-in reservation
                $stmt = $db->prepare("
                    INSERT INTO reservations (
                        user_id, table_id, reservation_date, reservation_time, 
                        guests, special_requests, status, created_at
                    ) VALUES (
                        NULL, ?, CURDATE(), CURTIME(), ?, ?, 'confirmed', NOW()
                    )
                ");
                $stmt->bind_param("iis", $table_id, $guests, $notes);
                
                if ($stmt->execute()) {
                    // Update table status
                    $tableStmt = $db->prepare("UPDATE tables SET status = 'reserved' WHERE id = ?");
                    $tableStmt->bind_param("i", $table_id);
                    $tableStmt->execute();
                    
                    $message = "Table reserved successfully for $customer_name";
                } else {
                    $error = "Error reserving table";
                }
                break;
        }
    }
}

// Get all tables with current orders
$tables = $db->query("
    SELECT t.*, 
           COUNT(DISTINCT o.id) as active_orders,
           GROUP_CONCAT(DISTINCT o.order_number SEPARATOR ', ') as order_numbers,
           SUM(CASE WHEN o.status NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END) as pending_orders
    FROM tables t
    LEFT JOIN orders o ON t.id = o.table_id AND o.status NOT IN ('completed', 'cancelled')
    GROUP BY t.id
    ORDER BY t.table_number
");

// Get active orders without table assignment
$unassignedOrders = $db->query("
    SELECT o.*, u.full_name as customer_name 
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.table_id IS NULL AND o.status NOT IN ('completed', 'cancelled')
    ORDER BY o.created_at DESC
");

// Get today's reservations
$today = date('Y-m-d');
$reservations = $db->prepare("
    SELECT r.*, t.table_number, u.full_name as customer_name 
    FROM reservations r
    JOIN tables t ON r.table_id = t.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE DATE(r.reservation_date) = ? AND r.status = 'confirmed'
    ORDER BY r.reservation_time
");
$reservations->bind_param("s", $today);
$reservations->execute();
$todayReservations = $reservations->get_result();

// Get table statistics
$stats = [];
$stats['total'] = $db->query("SELECT COUNT(*) as count FROM tables")->fetch_assoc()['count'];
$stats['available'] = $db->query("SELECT COUNT(*) as count FROM tables WHERE status = 'available'")->fetch_assoc()['count'];
$stats['occupied'] = $db->query("SELECT COUNT(*) as count FROM tables WHERE status = 'occupied'")->fetch_assoc()['count'];
$stats['reserved'] = $db->query("SELECT COUNT(*) as count FROM tables WHERE status = 'reserved'")->fetch_assoc()['count'];
$stats['maintenance'] = $db->query("SELECT COUNT(*) as count FROM tables WHERE status = 'maintenance'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table Management - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .dashboard-container {
            padding: 80px 20px 40px;
        }
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            text-align: center;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 1.5rem;
        }
        
        .stats-value {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
        }
        
        .stats-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        
        .table-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .table-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
            border-left: 6px solid transparent;
        }
        
        .table-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        
        .table-card.available {
            border-left-color: #48bb78;
        }
        
        .table-card.occupied {
            border-left-color: #f56565;
            background: #fff5f5;
        }
        
        .table-card.reserved {
            border-left-color: #ecc94b;
            background: #fffff0;
        }
        
        .table-card.maintenance {
            border-left-color: #a0aec0;
            opacity: 0.7;
            background: #f7fafc;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .table-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }
        
        .table-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .badge-available {
            background: #48bb78;
            color: white;
        }
        
        .badge-occupied {
            background: #f56565;
            color: white;
        }
        
        .badge-reserved {
            background: #ecc94b;
            color: #744210;
        }
        
        .badge-maintenance {
            background: #a0aec0;
            color: white;
        }
        
        .table-details {
            margin-bottom: 15px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            color: #666;
            font-size: 0.9rem;
        }
        
        .detail-item i {
            width: 20px;
            color: #667eea;
        }
        
        .order-preview {
            background: #f7fafc;
            border-radius: 10px;
            padding: 10px;
            margin-top: 10px;
            font-size: 0.85rem;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
        }
        
        .quick-actions {
            display: flex;
            gap: 5px;
            margin-top: 15px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .table-card:hover .quick-actions {
            opacity: 1;
        }
        
        .quick-action-btn {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 8px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .quick-action-btn:hover {
            transform: scale(1.05);
        }
        
        .btn-available {
            background: #48bb78;
            color: white;
        }
        
        .btn-occupied {
            background: #f56565;
            color: white;
        }
        
        .btn-reserved {
            background: #ecc94b;
            color: #744210;
        }
        
        .section-title {
            color: white;
            margin: 30px 0 20px;
            font-size: 1.5rem;
        }
        
        .unassigned-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 4px solid #ecc94b;
        }
        
        .unassigned-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .reservation-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #48bb78;
        }
        
        .floating-action-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        
        .floating-action-btn .btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        
        .filter-bar {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .filter-btn {
            padding: 8px 15px;
            border-radius: 20px;
            margin-right: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-btn.active {
            background: #667eea;
            color: white;
        }
        
        @media (max-width: 768px) {
            .table-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                opacity: 1;
            }
            
            .floating-action-btn {
                bottom: 20px;
                right: 20px;
            }
        }
    </style>
</head>
<body data-page="tables">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-shield-fill-check me-2"></i>
                Dining Forge
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">
                            <i class="bi bi-list-task"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="tables.php">
                            <i class="bi bi-table"></i> Tables
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="billing.php">
                            <i class="bi bi-receipt"></i> Billing
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="dashboard-container">
        <div class="container">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="text-white">Table Management</h2>
                    <p class="text-white-50">Monitor and manage restaurant tables</p>
                </div>
                <button class="btn btn-light" onclick="location.reload()">
                    <i class="bi bi-arrow-repeat"></i> Refresh
                </button>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row">
                <div class="col-md-2 col-6">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: #e6f7ff; color: #1890ff;">
                            <i class="bi bi-grid-3x3-gap-fill"></i>
                        </div>
                        <div class="stats-value"><?php echo $stats['total']; ?></div>
                        <div class="stats-label">Total Tables</div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: #f6ffed; color: #52c41a;">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <div class="stats-value"><?php echo $stats['available']; ?></div>
                        <div class="stats-label">Available</div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: #fff2f0; color: #f5222d;">
                            <i class="bi bi-x-circle-fill"></i>
                        </div>
                        <div class="stats-value"><?php echo $stats['occupied']; ?></div>
                        <div class="stats-label">Occupied</div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: #fff7e6; color: #fa8c16;">
                            <i class="bi bi-clock-fill"></i>
                        </div>
                        <div class="stats-value"><?php echo $stats['reserved']; ?></div>
                        <div class="stats-label">Reserved</div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: #f5f5f5; color: #8c8c8c;">
                            <i class="bi bi-tools"></i>
                        </div>
                        <div class="stats-value"><?php echo $stats['maintenance']; ?></div>
                        <div class="stats-label">Maintenance</div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: #f0f5ff; color: #2f54eb;">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="stats-value"><?php echo $todayReservations->num_rows; ?></div>
                        <div class="stats-label">Today's Guests</div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <span class="filter-btn active" onclick="filterTables('all')" id="filter-all">All Tables</span>
                        <span class="filter-btn" onclick="filterTables('available')" id="filter-available">Available</span>
                        <span class="filter-btn" onclick="filterTables('occupied')" id="filter-occupied">Occupied</span>
                        <span class="filter-btn" onclick="filterTables('reserved')" id="filter-reserved">Reserved</span>
                        <span class="filter-btn" onclick="filterTables('maintenance')" id="filter-maintenance">Maintenance</span>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-primary" onclick="changeView('grid')">
                                <i class="bi bi-grid-3x3-gap-fill"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-primary" onclick="changeView('list')">
                                <i class="bi bi-list-ul"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tables Grid -->
            <div class="table-grid" id="tablesContainer">
                <?php while ($table = $tables->fetch_assoc()): ?>
                    <div class="table-card <?php echo $table['status']; ?>" data-status="<?php echo $table['status']; ?>" 
                         onclick="showTableDetails(<?php echo $table['id']; ?>)">
                        
                        <div class="table-header">
                            <span class="table-number">Table <?php echo $table['table_number']; ?></span>
                            <span class="table-badge badge-<?php echo $table['status']; ?>">
                                <?php echo ucfirst($table['status']); ?>
                            </span>
                        </div>
                        
                        <div class="table-details">
                            <div class="detail-item">
                                <i class="bi bi-people"></i>
                                <span>Capacity: <?php echo $table['capacity']; ?> persons</span>
                            </div>
                            
                            <?php if ($table['status'] == 'occupied'): ?>
                                <div class="detail-item">
                                    <i class="bi bi-cart"></i>
                                    <span>Active Orders: <?php echo $table['active_orders']; ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($table['status'] == 'reserved'): ?>
                                <div class="detail-item">
                                    <i class="bi bi-clock"></i>
                                    <span>Reserved for later</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($table['status'] == 'occupied' && $table['pending_orders'] > 0): ?>
                            <div class="order-preview">
                                <?php
                                // Get recent orders for this table
                                $orderQuery = $db->prepare("
                                    SELECT oi.quantity, mi.name 
                                    FROM orders o
                                    JOIN order_items oi ON o.id = oi.order_id
                                    JOIN menu_items mi ON oi.menu_item_id = mi.id
                                    WHERE o.table_id = ? AND o.status NOT IN ('completed', 'cancelled')
                                    ORDER BY o.created_at DESC
                                    LIMIT 3
                                ");
                                $orderQuery->bind_param("i", $table['id']);
                                $orderQuery->execute();
                                $recentItems = $orderQuery->get_result();
                                ?>
                                
                                <small class="text-muted">Recent orders:</small>
                                <?php while ($item = $recentItems->fetch_assoc()): ?>
                                    <div class="order-item">
                                        <span><?php echo $item['quantity']; ?>x <?php echo substr($item['name'], 0, 15); ?></span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Quick Actions -->
                        <div class="quick-actions" onclick="event.stopPropagation()">
                            <?php if ($table['status'] != 'available'): ?>
                                <button class="quick-action-btn btn-available" onclick="updateTableStatus(<?php echo $table['id']; ?>, 'available')">
                                    <i class="bi bi-check-circle"></i> Available
                                </button>
                            <?php endif; ?>
                            
                            <?php if ($table['status'] != 'occupied'): ?>
                                <button class="quick-action-btn btn-occupied" onclick="updateTableStatus(<?php echo $table['id']; ?>, 'occupied')">
                                    <i class="bi bi-x-circle"></i> Occupied
                                </button>
                            <?php endif; ?>
                            
                            <?php if ($table['status'] != 'reserved'): ?>
                                <button class="quick-action-btn btn-reserved" onclick="quickReserve(<?php echo $table['id']; ?>, '<?php echo $table['table_number']; ?>')">
                                    <i class="bi bi-clock"></i> Reserve
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Order Count Badge for Occupied Tables -->
                        <?php if ($table['status'] == 'occupied' && $table['pending_orders'] > 0): ?>
                            <div class="position-absolute top-0 end-0 m-2">
                                <span class="badge bg-danger rounded-pill">
                                    <?php echo $table['pending_orders']; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>

            <!-- Two Column Layout for Additional Info -->
            <div class="row mt-5">
                <!-- Unassigned Orders -->
                <div class="col-md-6">
                    <h4 class="section-title">
                        <i class="bi bi-question-circle"></i> Orders Without Table
                    </h4>
                    
                    <?php if ($unassignedOrders->num_rows > 0): ?>
                        <?php while ($order = $unassignedOrders->fetch_assoc()): ?>
                            <div class="unassigned-card" onclick="assignToTable(<?php echo $order['id']; ?>)">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">Order #<?php echo $order['order_number']; ?></h6>
                                        <p class="mb-1 small">
                                            <i class="bi bi-person"></i> <?php echo $order['customer_name'] ?? 'Walk-in'; ?> |
                                            <i class="bi bi-clock"></i> <?php echo date('h:i A', strtotime($order['created_at'])); ?> |
                                            <i class="bi bi-cash"></i> KES <?php echo number_format($order['total'], 2); ?>
                                        </p>
                                        <span class="badge bg-<?php 
                                            echo $order['status'] == 'pending' ? 'warning' : 
                                                ($order['status'] == 'confirmed' ? 'info' : 'primary'); 
                                        ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </div>
                                    <i class="bi bi-arrow-right-circle text-primary"></i>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center text-white-50 py-4">
                            <i class="bi bi-check-circle" style="font-size: 3rem;"></i>
                            <p class="mt-2">All orders have tables assigned</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Today's Reservations -->
                <div class="col-md-6">
                    <h4 class="section-title">
                        <i class="bi bi-calendar-check"></i> Today's Reservations
                    </h4>
                    
                    <?php if ($todayReservations->num_rows > 0): ?>
                        <?php while ($res = $todayReservations->fetch_assoc()): ?>
                            <div class="reservation-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($res['customer_name'] ?? 'Guest'); ?></h6>
                                        <p class="mb-1 small">
                                            <i class="bi bi-clock"></i> <?php echo date('h:i A', strtotime($res['reservation_time'])); ?> |
                                            <i class="bi bi-people"></i> <?php echo $res['guests']; ?> guests |
                                            <i class="bi bi-table"></i> Table <?php echo $res['table_number']; ?>
                                        </p>
                                        <?php if ($res['special_requests']): ?>
                                            <p class="small text-muted mb-0">
                                                <i class="bi bi-chat"></i> <?php echo htmlspecialchars($res['special_requests']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <button class="btn btn-sm btn-success" onclick="seatReservation(<?php echo $res['id']; ?>, <?php echo $res['table_id']; ?>)">
                                        <i class="bi bi-person-check"></i> Seat Guest
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center text-white-50 py-4">
                            <i class="bi bi-calendar-x" style="font-size: 3rem;"></i>
                            <p class="mt-2">No reservations for today</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Action Button -->
    <div class="floating-action-btn">
        <button class="btn btn-primary" onclick="quickReserve()" data-bs-toggle="tooltip" title="Quick Reserve">
            <i class="bi bi-plus-lg"></i>
        </button>
    </div>

    <!-- Table Details Modal -->
    <div class="modal fade" id="tableDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Table <span id="modalTableNumber"></span> Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="tableDetailsContent">
                    <!-- Content will be loaded dynamically -->
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Reserve Modal -->
    <div class="modal fade" id="quickReserveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Quick Table Reservation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="reserve_table">
                        <input type="hidden" name="table_id" id="reserveTableId">
                        
                        <div class="mb-3">
                            <label class="form-label">Table</label>
                            <select name="table_id" class="form-select" required id="reserveTableSelect" <?php echo isset($_GET['table']) ? '' : ''; ?>>
                                <option value="">Select Table</option>
                                <?php 
                                $availableTables = $db->query("SELECT * FROM tables WHERE status = 'available' ORDER BY table_number");
                                while ($t = $availableTables->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $t['id']; ?>">
                                    Table <?php echo $t['table_number']; ?> (Capacity: <?php echo $t['capacity']; ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Customer Name</label>
                            <input type="text" name="customer_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Customer Phone</label>
                            <input type="tel" name="customer_phone" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Number of Guests</label>
                            <input type="number" name="guests" class="form-control" required min="1" max="20">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Special Requests</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Reserve Table</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Assign Order Modal -->
    <div class="modal fade" id="assignOrderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Assign Order to Table</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Select a table for this order:</p>
                    
                    <div class="table-grid-mini" id="tableSelectionGrid">
                        <?php
                        $availableForAssignment = $db->query("
                            SELECT * FROM tables 
                            WHERE status IN ('available', 'occupied') 
                            ORDER BY table_number
                        ");
                        
                        while ($t = $availableForAssignment->fetch_assoc()):
                        ?>
                            <div class="table-option <?php echo $t['status']; ?>" 
                                 onclick="selectTableForOrder(<?php echo $t['id']; ?>, '<?php echo $t['table_number']; ?>')">
                                <div class="table-option-number">Table <?php echo $t['table_number']; ?></div>
                                <div class="table-option-status"><?php echo ucfirst($t['status']); ?></div>
                                <div class="table-option-capacity">Capacity: <?php echo $t['capacity']; ?></div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <form method="POST" id="assignOrderForm" class="mt-3" style="display: none;">
                        <input type="hidden" name="action" value="assign_order">
                        <input type="hidden" name="table_id" id="selectedTableId">
                        <input type="hidden" name="order_id" id="selectedOrderId">
                        
                        <div class="alert alert-info" id="assignmentSummary"></div>
                        
                        <button type="submit" class="btn btn-primary w-100">Confirm Assignment</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentOrderId = null;
        
        // Filter tables
        function filterTables(status) {
            // Update active filter button
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.getElementById(`filter-${status}`).classList.add('active');
            
            // Filter table cards
            document.querySelectorAll('.table-card').forEach(card => {
                if (status === 'all' || card.dataset.status === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        // Change view (grid/list)
        function changeView(view) {
            const container = document.getElementById('tablesContainer');
            if (view === 'grid') {
                container.classList.remove('table-list-view');
                container.classList.add('table-grid');
            } else {
                container.classList.remove('table-grid');
                container.classList.add('table-list-view');
            }
        }
        
        // Update table status
        function updateTableStatus(tableId, status) {
            if (confirm(`Are you sure you want to mark this table as ${status}?`)) {
                let form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="table_id" value="${tableId}">
                    <input type="hidden" name="status" value="${status}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Quick reserve
        function quickReserve(tableId = null, tableNumber = null) {
            const modal = new bootstrap.Modal(document.getElementById('quickReserveModal'));
            
            if (tableId) {
                document.getElementById('reserveTableId').value = tableId;
                const select = document.getElementById('reserveTableSelect');
                for (let option of select.options) {
                    if (option.value == tableId) {
                        option.selected = true;
                        break;
                    }
                }
            }
            
            modal.show();
        }
        
        // Show table details
        function showTableDetails(tableId) {
            const modal = new bootstrap.Modal(document.getElementById('tableDetailsModal'));
            
            // Load table details via AJAX
            fetch(`get-table-details.php?id=${tableId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('tableDetailsContent').innerHTML = html;
                });
            
            modal.show();
        }
        
        // Assign order to table
        function assignToTable(orderId) {
            currentOrderId = orderId;
            document.getElementById('selectedOrderId').value = orderId;
            
            // Show assign order modal
            new bootstrap.Modal(document.getElementById('assignOrderModal')).show();
        }
        
        // Select table for order
        function selectTableForOrder(tableId, tableNumber) {
            document.getElementById('selectedTableId').value = tableId;
            
            // Show assignment summary
            document.getElementById('assignmentSummary').innerHTML = `
                <strong>Order #${currentOrderId}</strong> will be assigned to <strong>Table ${tableNumber}</strong>
            `;
            
            // Show confirm button
            document.getElementById('assignOrderForm').style.display = 'block';
            
            // Highlight selected table
            document.querySelectorAll('.table-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }
        
        // Seat reservation
        function seatReservation(reservationId, tableId) {
            if (confirm('Mark this reservation as seated?')) {
                // Update table status to occupied
                updateTableStatus(tableId, 'occupied');
            }
        }
        
        // Auto-refresh every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
        
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>

    <style>
        /* Additional styles for the complete tables page */
        .table-list-view {
            display: block;
        }
        
        .table-list-view .table-card {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .table-list-view .table-header {
            width: 150px;
            margin-bottom: 0;
            margin-right: 20px;
        }
        
        .table-list-view .table-details {
            flex: 1;
            display: flex;
            gap: 20px;
            margin-bottom: 0;
        }
        
        .table-list-view .quick-actions {
            width: 300px;
            opacity: 1;
            margin-top: 0;
        }
        
        .table-grid-mini {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .table-option {
            background: white;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .table-option:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        
        .table-option.selected {
            border-color: #48bb78;
            background: #f0fff4;
        }
        
        .table-option.available {
            border-left-color: #48bb78;
        }
        
        .table-option.occupied {
            border-left-color: #f56565;
        }
        
        .table-option-number {
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .table-option-status {
            font-size: 0.8rem;
            color: #666;
        }
        
        .table-option-capacity {
            font-size: 0.8rem;
            color: #999;
        }
        
        @media (max-width: 768px) {
            .table-list-view .table-card {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .table-list-view .table-header {
                width: 100%;
                margin-bottom: 10px;
            }
            
            .table-list-view .table-details {
                width: 100%;
                margin-bottom: 10px;
            }
            
            .table-list-view .quick-actions {
                width: 100%;
            }
            
            .table-grid-mini {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>