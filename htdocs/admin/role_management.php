<?php
require_once '../includes/session.php';
$session->requireRole(['admin']);

$db = Database::getInstance();
$message = '';
$error = '';

// Handle user deletion
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    if ($user_id != $session->getUserId()) {
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $message = "User deleted successfully";
            $session->logActivity('user_deleted', "Deleted user ID: $user_id");
        } else {
            $error = "Error deleting user";
        }
    } else {
        $error = "You cannot delete your own account";
    }
}

// Handle role update
if (isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['role'];
    
    $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->bind_param("si", $new_role, $user_id);
    
    if ($stmt->execute()) {
        $message = "User role updated to $new_role";
        $session->logActivity('role_updated', "User ID: $user_id role changed to $new_role");
    } else {
        $error = "Error updating role";
    }
}

// Get all users
$users = $db->query("
    SELECT u.*, 
           COUNT(DISTINCT o.id) as order_count 
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id
    GROUP BY u.id
    ORDER BY u.role, u.created_at DESC
");

// Get statistics by role
$stats = $db->query("
    SELECT role, COUNT(*) as count 
    FROM users 
    GROUP BY role
");
$role_stats = [];
while ($stat = $stats->fetch_assoc()) {
    $role_stats[$stat['role']] = $stat['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Management - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .role-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .role-admin { background: #dc3545; color: white; }
        .role-manager { background: #fd7e14; color: white; }
        .role-waiter { background: #20c997; color: white; }
        .role-customer { background: #6c757d; color: white; }
        .stat-icon {
            font-size: 2rem;
            margin-right: 15px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h2 class="text-white mb-4">Role-Based User Management</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card d-flex align-items-center">
                    <div class="stat-icon text-danger">
                        <i class="bi bi-shield-lock"></i>
                    </div>
                    <div>
                        <h3><?php echo $role_stats['admin'] ?? 0; ?></h3>
                        <p class="mb-0 text-muted">Administrators</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card d-flex align-items-center">
                    <div class="stat-icon text-warning">
                        <i class="bi bi-briefcase"></i>
                    </div>
                    <div>
                        <h3><?php echo $role_stats['manager'] ?? 0; ?></h3>
                        <p class="mb-0 text-muted">Managers</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card d-flex align-items-center">
                    <div class="stat-icon text-success">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <div>
                        <h3><?php echo $role_stats['waiter'] ?? 0; ?></h3>
                        <p class="mb-0 text-muted">Waiters</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card d-flex align-items-center">
                    <div class="stat-icon text-secondary">
                        <i class="bi bi-person"></i>
                    </div>
                    <div>
                        <h3><?php echo $role_stats['customer'] ?? 0; ?></h3>
                        <p class="mb-0 text-muted">Customers</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="stats-card">
            <h5 class="mb-3">Registered Users by Role</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Current Role</th>
                            <th>Orders</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $user['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                <br>
                                <small class="text-muted">@<?php echo $user['username']; ?></small>
                            </td>
                            <td>
                                <i class="bi bi-envelope"></i> <?php echo $user['email']; ?><br>
                                <i class="bi bi-phone"></i> <?php echo $user['phone']; ?>
                            </td>
                            <td>
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo $user['order_count']; ?></td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php if ($user['id'] != $session->getUserId()): ?>
                                    <!-- Role Update Form -->
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <select name="role" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()">
                                            <option value="customer" <?php echo $user['role'] == 'customer' ? 'selected' : ''; ?>>Customer</option>
                                            <option value="waiter" <?php echo $user['role'] == 'waiter' ? 'selected' : ''; ?>>Waiter</option>
                                            <option value="manager" <?php echo $user['role'] == 'manager' ? 'selected' : ''; ?>>Manager</option>
                                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                        <input type="hidden" name="update_role" value="1">
                                    </form>
                                    
                                    <a href="?delete=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger ms-2" 
                                       onclick="return confirm('Delete this user?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-info">Current User</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Quick Registration Links -->
        <div class="stats-card mt-4">
            <h5 class="mb-3">Quick Actions</h5>
            <div class="row">
                <div class="col-md-3">
                    <a href="../register.php?role=admin" class="btn btn-danger w-100">
                        <i class="bi bi-shield-lock"></i> Register Admin
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="../register.php?role=manager" class="btn btn-warning w-100">
                        <i class="bi bi-briefcase"></i> Register Manager
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="../register.php?role=waiter" class="btn btn-success w-100">
                        <i class="bi bi-person-badge"></i> Register Waiter
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="../register.php?role=customer" class="btn btn-secondary w-100">
                        <i class="bi bi-person"></i> Register Customer
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>