<?php
require_once '../includes/session.php';
$session->requireRole(['manager', 'admin']);

$db = Database::getInstance();

// Date range
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get sales data
$sales = $db->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as order_count,
        SUM(total) as total_sales,
        AVG(total) as avg_order,
        SUM(CASE WHEN payment_method = 'mpesa' THEN total ELSE 0 END) as mpesa_sales,
        SUM(CASE WHEN payment_method = 'cash' THEN total ELSE 0 END) as cash_sales
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ? 
        AND payment_status = 'paid'
    GROUP BY DATE(created_at)
    ORDER BY date DESC
");
$sales->bind_param("ss", $start_date, $end_date);
$sales->execute();
$daily_sales = $sales->get_result();

// Totals
$totals = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(total) as total_revenue,
        AVG(total) as avg_order,
        SUM(CASE WHEN payment_method = 'mpesa' THEN total ELSE 0 END) as total_mpesa,
        SUM(CASE WHEN payment_method = 'cash' THEN total ELSE 0 END) as total_cash
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ? 
        AND payment_status = 'paid'
");
$totals->bind_param("ss", $start_date, $end_date);
$totals->execute();
$summary = $totals->get_result()->fetch_assoc();

// Include sidebar
include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Reports - Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .filter-bar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            margin-bottom: 15px;
        }
        .summary-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: #333;
        }
        .summary-label {
            color: #666;
            font-size: 0.9rem;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar is already included -->
    
    <div class="main-content">
        <h2 class="text-white mb-4">Sales Reports</h2>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="summary-card">
                    <div class="summary-value">KES <?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
                    <div class="summary-label">Total Revenue</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card">
                    <div class="summary-value"><?php echo $summary['total_orders'] ?? 0; ?></div>
                    <div class="summary-label">Total Orders</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card">
                    <div class="summary-value">KES <?php echo number_format($summary['avg_order'] ?? 0, 2); ?></div>
                    <div class="summary-label">Average Order</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card">
                    <div class="summary-value">KES <?php echo number_format($summary['total_mpesa'] ?? 0, 2); ?></div>
                    <div class="summary-label">M-Pesa Revenue</div>
                </div>
            </div>
        </div>

        <!-- Daily Sales Table -->
        <div class="content-card">
            <h5 class="mb-3">Daily Sales Breakdown</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Orders</th>
                            <th>M-Pesa</th>
                            <th>Cash</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($daily_sales->num_rows > 0): ?>
                            <?php while($row = $daily_sales->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                <td><?php echo $row['order_count']; ?></td>
                                <td>KES <?php echo number_format($row['mpesa_sales'], 2); ?></td>
                                <td>KES <?php echo number_format($row['cash_sales'], 2); ?></td>
                                <td><strong>KES <?php echo number_format($row['total_sales'], 2); ?></strong></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4">No sales data found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>