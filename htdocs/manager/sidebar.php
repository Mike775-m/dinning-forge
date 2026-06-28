<?php
// manager/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Manager Sidebar -->
<div class="sidebar">
    <div class="text-center mb-4">
        <div class="bg-white text-primary rounded-circle d-inline-flex p-3 mb-3">
            <i class="bi bi-shield-fill-check" style="font-size: 2rem;"></i>
        </div>
        <h4>Dining Forge</h4>
        <p class="text-white-50 small">Manager Panel</p>
    </div>
    
    <nav>
        <a href="dashboard.php" class="<?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <a href="menu.php" class="<?= ($current_page == 'menu.php') ? 'active' : '' ?>">
            <i class="bi bi-menu-button-wide"></i> Menu
        </a>

        <a href="stock.php" class="<?= ($current_page == 'stock.php') ? 'active' : '' ?>">
            <i class="bi bi-box-seam"></i> Stock
        </a>

        <a href="reservations.php" class="<?= ($current_page == 'reservations.php') ? 'active' : '' ?>">
            <i class="bi bi-calendar-check"></i> Reservations
        </a>

        <a href="reports.php" class="<?= ($current_page == 'reports.php') ? 'active' : '' ?>">
            <i class="bi bi-graph-up"></i> Reports
        </a>

       
        </a>

        <hr class="bg-white opacity-25">

        <a href="../logout.php">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </nav>
</div>

<style>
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
    overflow-y: auto;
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
</style>