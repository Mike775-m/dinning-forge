<?php
// 1. Path Fix: Go up from /manager/ to /htdocs/ then into /includes/
require_once(__DIR__ . '/../includes/config.php');

// 2. Identify the User (Using Session if available, fallback to 1 for testing)
$user_id = $_SESSION['user_id'] ?? 1;
$user_role = $_SESSION['role'] ?? 'Admin';

// 3. Log this specific visit automatically using your config function
logStaffActivity($conn, $user_id, "Viewed Activity Logs", "Accessed staff.php monitor");

// 4. Fetch data using your new helper functions from config.php
$logs = getStaffActivityLogs($conn, 50);
$counts = getActivityCounts($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Activity | Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; margin: 0; font-family: 'Segoe UI', sans-serif; }
        .sidebar { 
            width: 260px; background: linear-gradient(180deg, #5c6bc0 0%, #7e57c2 100%); 
            position: fixed; height: 100vh; color: white; padding: 25px 15px; 
        }
        .nav-item {
            display: flex; align-items: center; color: rgba(255,255,255,0.8);
            text-decoration: none; padding: 12px 15px; margin-bottom: 5px; border-radius: 8px;
        }
        .nav-item:hover, .active-link { background: rgba(255,255,255,0.2); color: white; }
        .nav-item i { width: 30px; }
        .main-content { margin-left: 260px; padding: 40px; }
        .stat-card { border: none; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="d-flex align-items-center mb-4 ps-2">
            <i class="fas fa-shield-alt fs-4 me-2"></i>
            <h4 class="m-0 fw-bold">Dining Forge</h4>
        </div>
        <nav>
            <a href="dashboard.php" class="nav-item"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="menu.php" class="nav-item"><i class="fas fa-utensils"></i> Menu</a>
            <a href="staff.php" class="nav-item active-link"><i class="fas fa-users-cog"></i> Staff Activity</a>
            <a href="stock.php" class="nav-item"><i class="fas fa-box"></i> Stock Control</a>
            <hr style="opacity:0.2">
            <a href="../logout.php" class="nav-item text-warning"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">Staff Activity Logs</h2>
            <span class="badge bg-primary px-3 py-2">Role: <?php echo $user_role; ?></span>
        </div>

        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stat-card p-3 border-start border-primary border-4">
                    <small class="text-muted fw-bold">TOTAL ACTIONS</small>
                    <h3 class="m-0"><?php echo $counts['total']; ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card p-3 border-start border-success border-4">
                    <small class="text-muted fw-bold">MENU UPDATES</small>
                    <h3 class="m-0"><?php echo $counts['menu_actions']; ?></h3>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0" style="border-radius: 15px; overflow: hidden;">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Time</th>
                            <th>Staff Member</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th class="text-end pe-4">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logs)): ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="ps-4 text-muted small">
                                    <?php echo date('M d, H:i A', strtotime($log['created_at'])); ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($log['staff_name'] ?? 'System Admin'); ?></strong></td>
                                <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($log['action']); ?></span></td>
                                <td class="text-muted"><?php echo htmlspecialchars($log['details']); ?></td>
                                <td class="text-end pe-4"><code><?php echo $log['ip_address']; ?></code></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-5">No activity logs found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>