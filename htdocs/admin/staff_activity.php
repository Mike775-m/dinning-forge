<?php
// staff_activity.php - COMPLETE WORKING VERSION
session_start();

// Simple auth check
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

// Handle filters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$user_filter = $_GET['user_id'] ?? 'all';

// Get users for filter
$users = $db->query("SELECT id, full_name, role FROM users WHERE role IN ('admin', 'manager', 'waiter') ORDER BY full_name");

// Build query
$query = "SELECT a.*, u.full_name, u.role, u.username 
          FROM activity_logs a 
          LEFT JOIN users u ON a.user_id = u.id 
          WHERE DATE(a.created_at) BETWEEN ? AND ?";

$params = [$start_date, $end_date];
$types = "ss";

if ($user_filter !== 'all') {
    $query .= " AND a.user_id = ?";
    $params[] = $user_filter;
    $types .= "i";
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$activities = $stmt->get_result();

// Get statistics
$stats = $db->query("SELECT COUNT(*) as total FROM activity_logs")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Activity - Dining Forge</title>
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
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 12px 15px;
            display: block;
            border-radius: 10px;
            margin-bottom: 5px;
            transition: all 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.2);
            color: white;
            transform: translateX(5px);
        }
        .sidebar a i {
            margin-right: 10px;
            width: 20px;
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
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .table th {
            background: #f8f9fa;
        }
        .badge-role {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .role-admin { background: #dc3545; color: white; }
        .role-manager { background: #fd7e14; color: white; }
        .role-waiter { background: #20c997; color: white; }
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
            <a href="users.php">
                <i class="bi bi-people"></i> User Management
            </a>
            <a href="staff_activity.php" class="active">
                <i class="bi bi-activity"></i> Staff Activity
            </a>
            <a href="reports.php">
                <i class="bi bi-graph-up"></i> Sales Reports
            </a>
            <a href="mpesa_settings.php">
                <i class="bi bi-phone"></i> M-Pesa Settings
            </a>
            <hr class="bg-white opacity-25">
            <a href="../logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2 class="text-white mb-4">Staff Activity Log</h2>

        <!-- Stats Row -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <h3><?php echo $stats; ?></h3>
                    <p class="mb-0">Total Activities</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card" style="background: linear-gradient(135deg, #28a745, #20c997);">
                    <h3><?php echo $activities->num_rows; ?></h3>
                    <p class="mb-0">Filtered Results</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card" style="background: linear-gradient(135deg, #ffc107, #fd7e14);">
                    <h3><?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?></h3>
                    <p class="mb-0">Date Range</p>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Staff Member</label>
                    <select name="user_id" class="form-select">
                        <option value="all">All Staff</option>
                        <?php while($user = $users->fetch_assoc()): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo $user['full_name']; ?> (<?php echo ucfirst($user['role']); ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Apply Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Activity Table -->
        <div class="content-card">
            <h5 class="mb-3">Activity Log</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>Staff Member</th>
                            <th>Role</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($activities->num_rows > 0): ?>
                            <?php while($row = $activities->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i:s', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['full_name'] ?? 'System'); ?></strong>
                                    <br>
                                    <small class="text-muted">@<?php echo $row['username'] ?? 'system'; ?></small>
                                </td>
                                <td>
                                    <span class="badge-role role-<?php echo $row['role'] ?? 'waiter'; ?>">
                                        <?php echo ucfirst($row['role'] ?? 'System'); ?>
                                    </span>
                                </td>
                                <td><?php echo $row['action']; ?></td>
                                <td>
                                    <?php 
                                    if ($row['details']) {
                                        $details = json_decode($row['details'], true);
                                        if (is_array($details)) {
                                            echo implode(', ', $details);
                                        } else {
                                            echo substr($row['details'], 0, 50) . (strlen($row['details']) > 50 ? '...' : '');
                                        }
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td><?php echo $row['ip_address'] ?? 'N/A'; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="bi bi-activity" style="font-size: 3rem; color: #dee2e6;"></i>
                                    <p class="mt-2">No activity logs found</p>
                                    <button class="btn btn-sm btn-primary" onclick="generateSampleData()">
                                        Generate Sample Data
                                    </button>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    function generateSampleData() {
        if(confirm('Generate sample activity data?')) {
            window.location.href = 'generate_activity.php';
        }
    }
    </script>
</body>
</html>