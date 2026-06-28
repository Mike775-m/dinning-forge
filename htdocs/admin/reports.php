<?php
// SUPER SIMPLE WORKING REPORTS PAGE
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

require_once '../includes/db_connection.php';
$db = Database::getInstance();

// Check if user is admin
$stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

// Simple date range
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: Arial, sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            color: white;
            padding: 20px;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 10px;
            display: block;
            border-radius: 5px;
            margin-bottom: 5px;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.2);
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .summary-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center mb-4">
            <h4>Dining Forge</h4>
            <p>Admin Panel</p>
        </div>
        <nav>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="reports.php" class="active"><i class="bi bi-graph-up"></i> Reports</a>
            <a href="../manager/menu.php"><i class="bi bi-menu-button-wide"></i> Menu</a>
            <a href="../manager/stock.php"><i class="bi bi-box-seam"></i> Stock</a>
            <hr>
            <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2 class="text-white mb-4">Sales Reports</h2>

        <!-- Filter Form -->
        <div class="card">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-4">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Generate</button>
                </div>
            </form>
        </div>

        <?php
        // Get summary data
        $summary = $db->prepare("
            SELECT 
                COUNT(*) as total_orders,
                COALESCE(SUM(total), 0) as total_revenue
            FROM orders 
            WHERE DATE(created_at) BETWEEN ? AND ? 
                AND payment_status = 'paid'
        ");
        $summary->bind_param("ss", $start_date, $end_date);
        $summary->execute();
        $totals = $summary->get_result()->fetch_assoc();

        // Get daily data
        $daily = $db->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as orders,
                COALESCE(SUM(total), 0) as revenue
            FROM orders 
            WHERE DATE(created_at) BETWEEN ? AND ? 
                AND payment_status = 'paid'
            GROUP BY DATE(created_at)
            ORDER BY date DESC
        ");
        $daily->bind_param("ss", $start_date, $end_date);
        $daily->execute();
        $daily_data = $daily->get_result();
        ?>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="summary-box">
                    <h3>KES <?php echo number_format($totals['total_revenue'], 2); ?></h3>
                    <p class="mb-0">Total Revenue</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="summary-box" style="background: #28a745;">
                    <h3><?php echo $totals['total_orders']; ?></h3>
                    <p class="mb-0">Total Orders</p>
                </div>
            </div>
        </div>

        <!-- Daily Sales Table -->
        <div class="card">
            <h5 class="mb-3">Daily Sales Breakdown</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Orders</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($daily_data->num_rows > 0): ?>
                            <?php while($row = $daily_data->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                <td><?php echo $row['orders']; ?></td>
                                <td><strong>KES <?php echo number_format($row['revenue'], 2); ?></strong></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center py-4">No sales data found for this period</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Back Button -->
        <div class="mt-3">
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>