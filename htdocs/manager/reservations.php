<?php
require_once '../includes/session.php';
$session->requireRole(['manager', 'admin']);

$db = Database::getInstance();
$message = '';
$error = '';

// Handle reservation actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                $reservation_id = (int)$_POST['reservation_id'];
                $status = $_POST['status'];
                
                $stmt = $db->prepare("UPDATE reservations SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $status, $reservation_id);
                
                if ($stmt->execute()) {
                    $message = "Reservation status updated successfully";
                    $session->logActivity('reservation_updated', "Reservation #$reservation_id status changed to $status");
                } else {
                    $error = "Error updating reservation";
                }
                break;
                
            case 'assign_table':
                $reservation_id = (int)$_POST['reservation_id'];
                $table_id = (int)$_POST['table_id'];
                
                // Check if table is available
                $checkTable = $db->prepare("SELECT status FROM tables WHERE id = ?");
                $checkTable->bind_param("i", $table_id);
                $checkTable->execute();
                $tableResult = $checkTable->get_result();
                $tableStatus = $tableResult->fetch_assoc();
                
                if (!$tableStatus || $tableStatus['status'] !== 'available') {
                    $error = "Selected table is not available";
                } else {
                    $stmt = $db->prepare("UPDATE reservations SET table_id = ?, status = 'confirmed' WHERE id = ?");
                    $stmt->bind_param("ii", $table_id, $reservation_id);
                    
                    if ($stmt->execute()) {
                        // Update table status
                        $updateTable = $db->prepare("UPDATE tables SET status = 'reserved' WHERE id = ?");
                        $updateTable->bind_param("i", $table_id);
                        $updateTable->execute();
                        
                        $message = "Table assigned successfully";
                    } else {
                        $error = "Error assigning table";
                    }
                }
                break;
                
            case 'cancel_reservation':
                $reservation_id = (int)$_POST['reservation_id'];
                
                // Get table id before cancelling
                $getTable = $db->prepare("SELECT table_id FROM reservations WHERE id = ?");
                $getTable->bind_param("i", $reservation_id);
                $getTable->execute();
                $res = $getTable->get_result()->fetch_assoc();
                
                // Update reservation status
                $stmt = $db->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
                $stmt->bind_param("i", $reservation_id);
                
                if ($stmt->execute()) {
                    // Free up the table if it was assigned
                    if ($res && $res['table_id']) {
                        $freeTable = $db->prepare("UPDATE tables SET status = 'available' WHERE id = ?");
                        $freeTable->bind_param("i", $res['table_id']);
                        $freeTable->execute();
                    }
                    
                    $message = "Reservation cancelled successfully";
                    $session->logActivity('reservation_cancelled', "Reservation #$reservation_id cancelled");
                } else {
                    $error = "Error cancelling reservation";
                }
                break;
        }
    }
}

// Get date filter
$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_status = $_GET['status'] ?? 'all';

// Build query based on filters
$query = "
    SELECT r.*, 
           u.full_name as customer_name, 
           u.email, 
           u.phone,
           t.table_number,
           t.capacity as table_capacity
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN tables t ON r.table_id = t.id
    WHERE 1=1
";

$params = [];
$types = "";

if ($filter_date !== 'all') {
    $query .= " AND DATE(r.reservation_date) = ?";
    $params[] = $filter_date;
    $types .= "s";
}

if ($filter_status !== 'all') {
    $query .= " AND r.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$query .= " ORDER BY r.reservation_date ASC, r.reservation_time ASC";

$stmt = $db->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reservations = $stmt->get_result();

// Get statistics
$stats = [];

// Today's reservations
$today = date('Y-m-d');
$todayStmt = $db->prepare("SELECT COUNT(*) as count FROM reservations WHERE DATE(reservation_date) = ?");
$todayStmt->bind_param("s", $today);
$todayStmt->execute();
$stats['today'] = $todayStmt->get_result()->fetch_assoc()['count'];

// Pending reservations
$pendingStmt = $db->prepare("SELECT COUNT(*) as count FROM reservations WHERE status = 'pending'");
$pendingStmt->execute();
$stats['pending'] = $pendingStmt->get_result()->fetch_assoc()['count'];

// Confirmed reservations
$confirmedStmt = $db->prepare("SELECT COUNT(*) as count FROM reservations WHERE status = 'confirmed'");
$confirmedStmt->execute();
$stats['confirmed'] = $confirmedStmt->get_result()->fetch_assoc()['count'];

// Total revenue from commitment fees
$revenueStmt = $db->prepare("SELECT COALESCE(SUM(commitment_fee), 0) as total FROM reservations WHERE payment_status = 'paid'");
$revenueStmt->execute();
$stats['revenue'] = $revenueStmt->get_result()->fetch_assoc()['total'];

// Get available tables for assignment
$availableTables = $db->query("SELECT * FROM tables WHERE status = 'available' ORDER BY table_number");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservations Management - Dining Forge</title>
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

        /* Statistics Cards */
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.12);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1a1a2e;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.85rem;
            margin-top: 5px;
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 16px;
            padding: 20px 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .filter-bar .form-label {
            font-weight: 600;
            color: #1a1a2e;
            margin-bottom: 8px;
        }
        
        .filter-bar .form-select, .filter-bar .form-control {
            border-radius: 12px;
            border: 1px solid #e0e0e0;
            padding: 10px 15px;
        }

        /* Reservation Cards */
        .reservation-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-left: 5px solid transparent;
        }
        
        .reservation-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
        }
        
        .reservation-card.pending {
            border-left-color: #ecc94b;
            background: linear-gradient(to right, #fff, #fffbeb);
        }
        
        .reservation-card.confirmed {
            border-left-color: #4299e1;
            background: linear-gradient(to right, #fff, #ebf4ff);
        }
        
        .reservation-card.cancelled {
            border-left-color: #f56565;
            background: linear-gradient(to right, #fff, #fff5f5);
            opacity: 0.85;
        }
        
        .reservation-card.completed {
            border-left-color: #48bb78;
            background: linear-gradient(to right, #fff, #f0fff4);
        }
        
        .customer-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 5px;
        }
        
        .customer-contact {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 15px;
        }
        
        .customer-contact i {
            margin-right: 8px;
            color: #667eea;
        }
        
        .time-badge {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 6px 14px;
            border-radius: 25px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .guest-badge {
            background: #48bb78;
            color: white;
            padding: 6px 14px;
            border-radius: 25px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .info-row {
            margin-bottom: 12px;
        }
        
        .info-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #888;
            display: block;
            margin-bottom: 3px;
        }
        
        .info-value {
            font-weight: 600;
            color: #1a1a2e;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 25px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-badge.pending {
            background: #ecc94b;
            color: #744210;
        }
        
        .status-badge.confirmed {
            background: #4299e1;
            color: white;
        }
        
        .status-badge.cancelled {
            background: #f56565;
            color: white;
        }
        
        .status-badge.completed {
            background: #48bb78;
            color: white;
        }
        
        .btn-action {
            border-radius: 12px;
            padding: 8px 16px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 8px;
            width: 100%;
            transition: all 0.3s;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
        }

        /* Table Selector Modal */
        .table-selector {
            max-height: 350px;
            overflow-y: auto;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 16px;
        }
        
        .table-option {
            display: inline-block;
            width: 90px;
            height: 90px;
            margin: 8px;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 16px;
            text-align: center;
            padding: 15px 5px;
            cursor: pointer;
            transition: all 0.3s;
            vertical-align: top;
        }
        
        .table-option:hover {
            border-color: #667eea;
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102,126,234,0.2);
        }
        
        .table-option.selected {
            border-color: #48bb78;
            background: #f0fff4;
            box-shadow: 0 5px 15px rgba(72,187,120,0.2);
        }
        
        .table-option i {
            font-size: 2rem;
            color: #667eea;
            display: block;
            margin-bottom: 8px;
        }
        
        .table-option .table-number {
            font-weight: 700;
            font-size: 1rem;
        }
        
        .table-option .table-capacity {
            font-size: 0.7rem;
            color: #888;
        }
        
        .modal-content {
            border-radius: 20px;
            overflow: hidden;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 12px;
            padding: 10px 24px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        h2 {
            color: #1a1a2e;
            font-weight: 700;
        }
        
        .text-muted-custom {
            color: #666;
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
            .stat-card {
                margin-bottom: 15px;
            }
            .reservation-card .row > div:first-child {
                margin-bottom: 20px;
            }
        }
        
        @media print {
            .sidebar, .filter-bar, .btn-group-vertical, .btn-action, .btn-primary, .btn-outline-secondary {
                display: none;
            }
            .main-content {
                margin-left: 0;
                padding: 0;
            }
            .reservation-card {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
        
        hr {
            margin: 15px 0;
            border-color: #e0e0e0;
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
            <a href="stock.php"><i class="bi bi-box-seam"></i> Stock Alerts</a>
            <a href="reservations.php" class="active"><i class="bi bi-calendar-check"></i> Reservations</a>
            <a href="reports.php"><i class="bi bi-graph-up"></i> Sales Reports</a>
            <a href="staff.php"><i class="bi bi-people"></i> Staff Activity</a>
            <hr class="bg-white opacity-25">
            <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <h2><i class="bi bi-calendar-check me-2"></i>Reservations Management</h2>
                <p class="text-muted-custom">Manage table bookings and customer reservations</p>
            </div>
            <button class="btn btn-outline-secondary" onclick="window.print()">
                <i class="bi bi-printer"></i> Print Report
            </button>
        </div>

        <!-- Alert Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-calendar-day text-primary"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['today']; ?></div>
                    <div class="stat-label">Today's Reservations</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-hourglass-split text-warning"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">Pending Approval</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle text-success"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['confirmed']; ?></div>
                    <div class="stat-label">Confirmed Bookings</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-cash-stack text-info"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($stats['revenue'], 0); ?></div>
                    <div class="stat-label">Commitment Fees</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" action="" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-funnel"></i> Filter by Date</label>
                    <select name="date" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_date == 'all' ? 'selected' : ''; ?>>All Dates</option>
                        <option value="<?php echo date('Y-m-d'); ?>" <?php echo $filter_date == date('Y-m-d') ? 'selected' : ''; ?>>Today</option>
                        <option value="<?php echo date('Y-m-d', strtotime('tomorrow')); ?>" <?php echo $filter_date == date('Y-m-d', strtotime('tomorrow')) ? 'selected' : ''; ?>>Tomorrow</option>
                        <option value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" <?php echo $filter_date == date('Y-m-d', strtotime('+7 days')) ? 'selected' : ''; ?>>Next 7 Days</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-tag"></i> Filter by Status</label>
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $filter_status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <button type="button" class="btn btn-primary w-100" onclick="exportReservations()">
                        <i class="bi bi-download"></i> Export Report
                    </button>
                </div>
            </form>
        </div>

        <!-- Reservations List -->
        <?php if ($reservations->num_rows > 0): ?>
            <?php while ($reservation = $reservations->fetch_assoc()): ?>
                <div class="reservation-card <?php echo $reservation['status']; ?>">
                    <div class="row">
                        <!-- Left Column - Customer Info -->
                        <div class="col-lg-7 col-md-12">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                <div>
                                    <div class="customer-name">
                                        <?php echo htmlspecialchars($reservation['customer_name']); ?>
                                    </div>
                                    <div class="customer-contact">
                                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($reservation['email']); ?> &nbsp;|&nbsp;
                                        <i class="bi bi-phone"></i> <?php echo htmlspecialchars($reservation['phone']); ?>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <span class="time-badge">
                                        <i class="bi bi-clock"></i> <?php echo date('h:i A', strtotime($reservation['reservation_time'])); ?>
                                    </span>
                                    <span class="guest-badge">
                                        <i class="bi bi-people"></i> <?php echo $reservation['guests']; ?> Guests
                                    </span>
                                </div>
                            </div>
                            
                            <div class="row g-3">
                                <div class="col-md-4 col-sm-6">
                                    <div class="info-row">
                                        <span class="info-label"><i class="bi bi-calendar3"></i> Reservation Date</span>
                                        <span class="info-value"><?php echo date('F j, Y', strtotime($reservation['reservation_date'])); ?></span>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="info-row">
                                        <span class="info-label"><i class="bi bi-table"></i> Table Assignment</span>
                                        <span class="info-value">
                                            <?php if ($reservation['table_number']): ?>
                                                Table <?php echo $reservation['table_number']; ?> 
                                                <small class="text-muted">(Cap: <?php echo $reservation['table_capacity']; ?>)</small>
                                            <?php else: ?>
                                                <span class="text-warning"><i class="bi bi-exclamation-triangle"></i> Not Assigned</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-12">
                                    <div class="info-row">
                                        <span class="info-label"><i class="bi bi-cash"></i> Commitment Fee</span>
                                        <span class="info-value <?php echo $reservation['payment_status'] == 'paid' ? 'text-success' : 'text-warning'; ?>">
                                            KES <?php echo number_format($reservation['commitment_fee'], 2); ?>
                                            <small>(<?php echo ucfirst($reservation['payment_status']); ?>)</small>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($reservation['special_requests']): ?>
                                <div class="mt-3 p-2 bg-light rounded" style="background: #f8f9fa; border-radius: 12px;">
                                    <span class="info-label"><i class="bi bi-chat-text"></i> Special Requests</span>
                                    <p class="mb-0 mt-1 small"><?php echo htmlspecialchars($reservation['special_requests']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($reservation['mpesa_transaction_id']): ?>
                                <div class="mt-2">
                                    <span class="info-label"><i class="bi bi-phone"></i> M-Pesa Transaction</span>
                                    <code class="small"><?php echo htmlspecialchars($reservation['mpesa_transaction_id']); ?></code>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Right Column - Actions -->
                        <div class="col-lg-5 col-md-12">
                            <div class="d-flex flex-column h-100">
                                <div class="text-end mb-3">
                                    <span class="status-badge <?php echo $reservation['status']; ?>">
                                        <i class="bi bi-<?php 
                                            echo $reservation['status'] == 'confirmed' ? 'check-circle' : 
                                                ($reservation['status'] == 'pending' ? 'clock' : 
                                                ($reservation['status'] == 'cancelled' ? 'x-circle' : 'check-all')); 
                                        ?>"></i>
                                        <?php echo ucfirst($reservation['status']); ?>
                                    </span>
                                </div>
                                
                                <div class="mt-auto">
                                    <?php if ($reservation['status'] == 'pending'): ?>
                                        <button type="button" class="btn btn-primary btn-action" 
                                                onclick="showAssignTable(<?php echo $reservation['id']; ?>)">
                                            <i class="bi bi-table"></i> Assign Table & Confirm
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($reservation['status'] == 'pending' || $reservation['status'] == 'confirmed'): ?>
                                        <div class="row g-2 mb-2">
                                            <div class="col-6">
                                                <button type="button" class="btn btn-success btn-action" 
                                                        onclick="updateStatus(<?php echo $reservation['id']; ?>, 'confirmed')">
                                                    <i class="bi bi-check-circle"></i> Confirm
                                                </button>
                                            </div>
                                            <div class="col-6">
                                                <button type="button" class="btn btn-danger btn-action" 
                                                        onclick="updateStatus(<?php echo $reservation['id']; ?>, 'cancelled')">
                                                    <i class="bi bi-x-circle"></i> Cancel
                                                </button>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($reservation['status'] == 'confirmed'): ?>
                                        <button type="button" class="btn btn-info btn-action" 
                                                onclick="updateStatus(<?php echo $reservation['id']; ?>, 'completed')">
                                            <i class="bi bi-check-all"></i> Mark Completed
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button type="button" class="btn btn-outline-secondary btn-action" 
                                            onclick="viewDetails(<?php echo $reservation['id']; ?>)">
                                        <i class="bi bi-eye"></i> View Full Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-5 bg-white rounded-4 shadow-sm">
                <i class="bi bi-calendar-x" style="font-size: 4rem; color: #cbd5e0;"></i>
                <h4 class="mt-3 text-secondary">No Reservations Found</h4>
                <p class="text-muted">No reservations match your filter criteria</p>
                <button class="btn btn-outline-primary mt-2" onclick="window.location.href='reservations.php'">
                    <i class="bi bi-arrow-repeat"></i> Clear Filters
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Assign Table Modal -->
    <div class="modal fade" id="assignTableModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-table me-2"></i>Assign Table to Reservation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="assignTableForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="assign_table">
                        <input type="hidden" name="reservation_id" id="assign_reservation_id">
                        
                        <p class="text-muted mb-3">Select an available table to assign to this reservation:</p>
                        
                        <div class="table-selector text-center">
                            <?php 
                            $availableTables->data_seek(0);
                            if ($availableTables->num_rows > 0): 
                                while ($table = $availableTables->fetch_assoc()): 
                            ?>
                                <div class="table-option" onclick="selectTable(this, <?php echo $table['id']; ?>)">
                                    <i class="bi bi-table"></i>
                                    <div class="table-number">Table <?php echo $table['table_number']; ?></div>
                                    <div class="table-capacity"><i class="bi bi-people"></i> <?php echo $table['capacity']; ?> seats</div>
                                    <input type="radio" name="table_id" value="<?php echo $table['id']; ?>" style="display: none;">
                                </div>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-emoji-frown" style="font-size: 3rem; color: #cbd5e0;"></i>
                                    <p class="mt-2 text-muted">No available tables at the moment</p>
                                    <small class="text-warning">Please check back later or free up some tables</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" <?php echo $availableTables->num_rows == 0 ? 'disabled' : ''; ?>>
                            <i class="bi bi-check-lg"></i> Assign Table
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function showAssignTable(reservationId) {
        document.getElementById('assign_reservation_id').value = reservationId;
        // Reset selected table
        document.querySelectorAll('.table-option').forEach(opt => {
            opt.classList.remove('selected');
            const radio = opt.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        });
        new bootstrap.Modal(document.getElementById('assignTableModal')).show();
    }
    
    function selectTable(element, tableId) {
        // Remove selected class from all options
        document.querySelectorAll('.table-option').forEach(opt => {
            opt.classList.remove('selected');
            const radio = opt.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        });
        
        // Add selected class to clicked option
        element.classList.add('selected');
        
        // Check the radio button
        const radio = element.querySelector('input[type="radio"]');
        if (radio) {
            radio.checked = true;
        }
    }
    
    function updateStatus(reservationId, status) {
        let confirmMessage = '';
        switch(status) {
            case 'confirmed':
                confirmMessage = 'Confirm this reservation?';
                break;
            case 'cancelled':
                confirmMessage = 'Cancel this reservation? This action can be undone.';
                break;
            case 'completed':
                confirmMessage = 'Mark this reservation as completed?';
                break;
            default:
                confirmMessage = `Are you sure you want to mark this reservation as ${status}?`;
        }
        
        if (confirm(confirmMessage)) {
            let form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="reservation_id" value="${reservationId}">
                <input type="hidden" name="status" value="${status}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    function viewDetails(reservationId) {
        window.location.href = 'reservation-details.php?id=' + reservationId;
    }
    
    function exportReservations() {
        const date = '<?php echo $filter_date; ?>';
        const status = '<?php echo $filter_status; ?>';
        window.location.href = `export-reservations.php?date=${date}&status=${status}`;
    }
    
    // Auto-refresh every 60 seconds (optional)
    let autoRefresh = true;
    if (autoRefresh) {
        setTimeout(() => {
            location.reload();
        }, 60000);
    }
    </script>
</body>
</html>