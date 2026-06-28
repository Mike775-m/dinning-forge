<?php
require_once '../includes/session.php';
$session->requireRole(['admin']);

if (!isset($_GET['id'])) {
    header('Location: users.php');
    exit();
}

$db = Database::getInstance();
$userId = $_GET['id'];

// Get user details
$userStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

if (!$user) {
    header('Location: users.php');
    exit();
}

// Get user orders
$ordersStmt = $db->prepare("
    SELECT * FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 20
");
$ordersStmt->bind_param("i", $userId);
$ordersStmt->execute();
$orders = $ordersStmt->get_result();

// Get user activity
$activityStmt = $db->prepare("
    SELECT * FROM activity_logs 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$activityStmt->bind_param("i", $userId);
$activityStmt->execute();
$activities = $activityStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 12px 15px;
            display: block;
            border-radius: 10px;
            margin-bottom: 5px;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .profile-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
        }
        .info-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                min-height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center mb-4">
            <div class="bg-white text-primary rounded-circle d-inline-flex p-3 mb-3">
                <i class="bi bi-shield-fill-check" style="font-size: 2rem;"></i>
            </div>
            <h4>Dining Forge</h4>
            <p class="text-white-50 small">Admin Panel</p>
        </div>
        
        <nav>
            <a href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="users.php" class="active">
                <i class="bi bi-people"></i> User Management
            </a>
            <a href="reports.php">
                <i class="bi bi-graph-up"></i> Reports & Analytics
            </a>
            <hr class="bg-white opacity-25">
            <a href="../logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <a href="users.php" class="btn btn-light mb-3">
            <i class="bi bi-arrow-left"></i> Back to Users
        </a>
        
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="row">
                <div class="col-md-2 text-center">
                    <div class="profile-avatar mx-auto">
                        <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                    </div>
                </div>
                <div class="col-md-10">
                    <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></p>
                    
                    <div class="row mt-3">
                        <div class="col-md-3">
                            <small class="text-muted">Email</small>
                            <p><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Phone</small>
                            <p><i class="bi bi-phone"></i> <?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></p>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Role</small>
                            <p><span class="badge bg-primary"><?php echo ucfirst($user['role']); ?></span></p>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Status</small>
                            <p>
                                <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="info-card">
                    <h5 class="mb-3">Recent Orders</h5>
                    <?php if ($orders->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($order = $orders->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $order['order_number']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td>KES <?php echo number_format($order['total'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $order['status'] == 'completed' ? 'success' : 
                                                    ($order['status'] == 'pending' ? 'warning' : 'primary'); 
                                            ?>">
                                                <?php echo $order['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No orders found</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="info-card">
                    <h5 class="mb-3">Activity Log</h5>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php if ($activities->num_rows > 0): ?>
                            <?php while ($activity = $activities->fetch_assoc()): ?>
                            <div class="border-bottom py-2">
                                <small class="text-muted"><?php echo date('M d, Y H:i:s', strtotime($activity['created_at'])); ?></small>
                                <p class="mb-0"><?php echo htmlspecialchars($activity['action']); ?></p>
                                <?php if ($activity['details']): ?>
                                    <small class="text-muted"><?php echo htmlspecialchars($activity['details']); ?></small>
                                <?php endif; ?>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No activity found</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>