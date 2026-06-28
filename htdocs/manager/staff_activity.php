<?php
// manager/staff_activity.php - Staff Activity Page with Sidebar

// Include your existing config
require_once dirname(__DIR__) . '/config.php';

// ========== HANDLE ACTIONS ==========

// Handle Logout
if (isset($_GET['logout'])) {
    if (isset($_SESSION['staff_id'])) {
        logStaffActivity($conn, $_SESSION['staff_id'], 'Logged Out', 'Staff member logged out');
    }
    session_destroy();
    header("Location: staff_activity.php");
    exit();
}

// Handle Login
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    // Check staff credentials - only active staff can login
    $sql = "SELECT id, name, role FROM staff WHERE email = ? AND password = MD5(?) AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $_SESSION['staff_id'] = $row['id'];
        $_SESSION['staff_name'] = $row['name'];
        $_SESSION['staff_role'] = $row['role'];
        
        // RECORD LOGIN ACTIVITY
        logStaffActivity($conn, $row['id'], 'Logged In', 'Staff member logged in from IP: ' . $_SERVER['REMOTE_ADDR']);
        
        header("Location: staff_activity.php");
        exit();
    } else {
        $login_error = "Invalid email or password";
    }
}

// Get activity logs if logged in
$activityLogs = [];
if (isset($_SESSION['staff_id'])) {
    $sql = "SELECT a.id, s.name as staff_name, a.action, a.ip_address, a.details, a.created_at 
            FROM staff_activity a
            LEFT JOIN staff s ON a.staff_id = s.id
            ORDER BY a.created_at DESC
            LIMIT 100";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $activityLogs[] = $row;
    }
}

// Get statistics
$stats = ['total' => 0, 'logins' => 0];
if (isset($_SESSION['staff_id'])) {
    $total = $conn->query("SELECT COUNT(*) as total FROM staff_activity")->fetch_assoc();
    $logins = $conn->query("SELECT COUNT(*) as logins FROM staff_activity WHERE action LIKE '%Logged In%'")->fetch_assoc();
    $stats['total'] = $total['total'];
    $stats['logins'] = $logins['logins'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Activity - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 260px;
            position: fixed;
            left: 0;
            top: 0;
            height: 100%;
            color: white;
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 100;
            overflow-y: auto;
        }
        
        .sidebar h4 {
            text-align: center;
            font-size: 22px;
            margin-bottom: 5px;
            padding: 0 20px;
        }
        
        .sidebar p {
            text-align: center;
            font-size: 12px;
            opacity: 0.8;
            margin-bottom: 20px;
        }
        
        .sidebar hr {
            margin: 15px 20px;
            border-color: rgba(255,255,255,0.2);
        }
        
        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 12px 25px;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .sidebar a:hover {
            background: rgba(255,255,255,0.1);
            padding-left: 30px;
        }
        
        .sidebar a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid white;
        }
        
        .sidebar a i {
            margin-right: 10px;
            width: 20px;
            display: inline-block;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px;
            min-height: 100vh;
        }
        
        /* Login Box Styles */
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin-left: 260px;
        }
        
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            width: 380px;
        }
        
        .login-box h2 {
            text-align: center;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .login-box .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid #dc3545;
        }
        
        /* Activity Page Styles */
        .header {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .header h2 {
            color: #333;
            margin-bottom: 5px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
        }
        
        .stat-label {
            font-size: 12px;
            margin-top: 5px;
            opacity: 0.9;
        }
        
        .card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .card h3 {
            color: #667eea;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th, table td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
            text-align: left;
        }
        
        table th {
            background: #f8f9fa;
            color: #555;
            font-weight: 600;
        }
        
        table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-login {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-logout {
            background: #f8d7da;
            color: #721c24;
        }
        
        .ip-address {
            font-family: monospace;
            font-size: 12px;
            color: #666;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            color: #999;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 15px;
            display: block;
        }
        
        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 8px 20px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }
        
        .logout-btn:hover {
            background: #c82333;
            color: white;
        }
        
        .welcome-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            .sidebar h4, .sidebar p, .sidebar a span {
                display: none;
            }
            .sidebar a i {
                font-size: 20px;
                margin-right: 0;
            }
            .main-content, .login-container {
                margin-left: 70px;
            }
            table {
                font-size: 12px;
            }
            table th, table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>

<?php if (!isset($_SESSION['staff_id'])): ?>
    <!-- LOGIN PAGE -->
    <div class="login-container">
        <div class="login-box">
            <h2><i class="bi bi-egg-fried"></i> Dining Forge</h2>
            <div class="subtitle">Staff Login Portal</div>
            
            <?php if ($login_error): ?>
                <div class="error"><?php echo $login_error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label><i class="bi bi-envelope"></i> Email Address</label>
                    <input type="email" name="email" required placeholder="Enter your email">
                </div>
                <div class="form-group">
                    <label><i class="bi bi-lock"></i> Password</label>
                    <input type="password" name="password" required placeholder="Enter your password">
                </div>
                <button type="submit" name="login"><i class="bi bi-box-arrow-in-right"></i> Login</button>
            </form>
        </div>
    </div>

<?php else: ?>
    <!-- STAFF ACTIVITY PAGE WITH SIDEBAR -->
    
    <!-- Sidebar -->
    <div class="sidebar">
        <h4><i class="bi bi-egg-fried"></i> Dining Forge</h4>
        <p>Manager Panel</p>
        <hr>
        <a href="dashboard.php">
            <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
        </a>
        <a href="menu.php">
            <i class="bi bi-menu-app"></i> <span>Menu</span>
        </a>
        <a href="stock.php">
            <i class="bi bi-boxes"></i> <span>Stock</span>
        </a>
        <a href="reservations.php">
            <i class="bi bi-calendar-check"></i> <span>Reservations</span>
        </a>
        <a href="reports.php">
            <i class="bi bi-graph-up"></i> <span>Reports</span>
        </a>
        <a href="staff_activity.php" class="active">
            <i class="bi bi-people"></i> <span>Staff Activity</span>
        </a>
        <hr>
        <a href="?logout=1">
            <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
        </a>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="welcome-bar">
            <div class="header" style="margin-bottom: 0; flex: 1;">
                <h2><i class="bi bi-people"></i> Staff Activity Monitor</h2>
                <p style="color: #666; margin-top: 5px;">Real-time tracking of all staff activities</p>
            </div>
            <div style="background: #667eea; padding: 10px 20px; border-radius: 8px; color: white;">
                <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['staff_name']); ?>
                <small>(<?php echo htmlspecialchars($_SESSION['staff_role']); ?>)</small>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Activities</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                <div class="stat-number"><?php echo $stats['logins']; ?></div>
                <div class="stat-label">Total Logins</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
                <div class="stat-number"><?php echo count($activityLogs); ?></div>
                <div class="stat-label">Recent Activities</div>
            </div>
        </div>
        
        <!-- Activity Log Table -->
        <div class="card">
            <h3><i class="bi bi-clock-history"></i> Recent Activity Logs</h3>
            
            <?php if (count($activityLogs) > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Staff Name</th>
                                <th>Action</th>
                                <th>IP Address</th>
                                <th>Details</th>
                                <th>Date & Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $count = 1; foreach ($activityLogs as $log): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($log['staff_name'] ?? 'Unknown'); ?></strong></td>
                                    <td>
                                        <?php
                                        $badge_class = strpos($log['action'], 'Logged In') !== false ? 'badge-login' : 'badge-logout';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($log['action']); ?>
                                        </span>
                                    </td>
                                    <td class="ip-address"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    <td><?php echo htmlspecialchars($log['details'] ?: '—'); ?></td>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <p>No activity records found yet.</p>
                    <p style="font-size: 12px;">Staff activities will appear here automatically when they log in.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Info Card -->
        <div class="card">
            <h3><i class="bi bi-info-circle"></i> How It Works</h3>
            <p style="color: #666; line-height: 1.6;">
                <i class="bi bi-check-circle-fill" style="color: #28a745;"></i> Every staff login is automatically recorded<br>
                <i class="bi bi-check-circle-fill" style="color: #28a745;"></i> IP addresses and timestamps are captured for security<br>
                <i class="bi bi-check-circle-fill" style="color: #28a745;"></i> All staff actions are tracked in real-time<br>
                <i class="bi bi-check-circle-fill" style="color: #28a745;"></i> Activity logs are stored securely in the database
            </p>
        </div>
    </div>
    
<?php endif; ?>

</body>
</html>