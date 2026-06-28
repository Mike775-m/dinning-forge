<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="sidebar" style="background: linear-gradient(180deg, #5c6bc0 0%, #7e57c2 100%); width: 260px; position: fixed; left: 0; top: 0; height: 100%; color: white; padding: 25px 15px;">
    <h3 class="mb-4"><i class="fas fa-shield-alt"></i> Dining Forge</h3>
    
    <nav>
        <style>
            .nav-link { color: rgba(255,255,255,0.8); padding: 12px; display: block; text-decoration: none; border-radius: 8px; transition: 0.3s; }
            .nav-link:hover { background: rgba(255,255,255,0.1); color: white; }
            .nav-link i { width: 30px; }
        </style>

        <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large"></i> Dashboard</a>
        <a href="menu.php" class="nav-link"><i class="fas fa-utensils"></i> Menu</a>
        
        <a href="staff.php" class="nav-link"><i class="fas fa-users-cog"></i> Staff Activity</a>
        
        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="border-color: rgba(255,255,255,0.1);">
        <a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>