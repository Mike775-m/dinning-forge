<?php
    require_once '../includes/session.php';


$db = Database::getInstance();
$categories = $db->query("SELECT * FROM menu_categories WHERE is_active = 1 ORDER BY sort_order");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dining Forge | Exquisite Culinary Experience</title>
    <!-- Google Fonts for Elegance -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        /* ===== RESET & LUXURY BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #faf7f2; /* Warm cream background */
            color: #2c1810; /* Rich dark brown */
            overflow-x: hidden;
            position: relative;
        }
        
        /* Elegant background pattern */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(212, 175, 55, 0.02) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(212, 175, 55, 0.02) 0%, transparent 20%);
            pointer-events: none;
            z-index: -1;
        }
        
        /* ===== LUXURY NAVIGATION ===== */
        .navbar {
            background: rgba(44, 24, 16, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 20px 0;
            transition: all 0.4s ease;
            border-bottom: 1px solid rgba(212, 175, 55, 0.3);
        }
        
        .navbar.scrolled {
            padding: 12px 0;
            background: rgba(44, 24, 16, 0.98);
        }
        
        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #d4af37, #f9e076);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 1px;
        }
        
        .navbar-brand i {
            background: linear-gradient(135deg, #d4af37, #f9e076);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-right: 5px;
        }
        
        .nav-link {
            color: #f8f0e6 !important;
            font-weight: 400;
            margin: 0 15px;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, #d4af37, #f9e076);
            transition: width 0.3s ease;
        }
        
        .nav-link:hover::after,
        .nav-link.active::after {
            width: 80%;
        }
        
        .nav-link:hover,
        .nav-link.active {
            color: #d4af37 !important;
        }
        
        .cart-badge {
            background: #d4af37;
            color: #2c1810;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 5px;
        }
        
        /* ===== HERO SECTION ===== */
        .menu-hero {
            background: linear-gradient(rgba(44, 24, 16, 0.85), rgba(44, 24, 16, 0.85)), 
                        url('https://images.unsplash.com/photo-1414235077428-338989a2e8c0?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            padding: 180px 0 100px;
            margin-bottom: 60px;
            text-align: center;
            position: relative;
            border-bottom: 3px solid #d4af37;
        }
        
        .menu-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 4rem;
            font-weight: 700;
            color: #f8f0e6;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .menu-hero p {
            font-size: 1.2rem;
            color: #d4af37;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        
        .hero-divider {
            width: 100px;
            height: 2px;
            background: linear-gradient(90deg, transparent, #d4af37, transparent);
            margin: 25px auto;
        }
        
        /* ===== CATEGORY TABS ===== */
        .category-tabs {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 50px;
            padding: 0 20px;
        }
        
        .category-tab {
            padding: 12px 30px;
            background: white;
            border: 2px solid #e0d6cc;
            border-radius: 50px;
            font-family: 'Playfair Display', serif;
            font-weight: 600;
            color: #2c1810;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        .category-tab:hover,
        .category-tab.active {
            background: #2c1810;
            border-color: #d4af37;
            color: #d4af37;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.2);
        }
        
        /* ===== CATEGORY SECTIONS ===== */
        .category-section {
            margin-bottom: 80px;
            scroll-margin-top: 100px;
        }
        
        .category-header {
            text-align: center;
            margin-bottom: 50px;
            position: relative;
        }
        
        .category-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.8rem;
            font-weight: 700;
            color: #2c1810;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        .category-title-decoration {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .category-title-decoration span {
            width: 50px;
            height: 2px;
            background: linear-gradient(90deg, transparent, #d4af37, transparent);
        }
        
        .category-title-decoration i {
            color: #d4af37;
            font-size: 1.2rem;
        }
        
        /* ===== LUXURY MENU CARD ===== */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            padding: 20px;
        }
        
        .menu-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            position: relative;
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .menu-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 45px rgba(212, 175, 55, 0.15);
            border-color: rgba(212, 175, 55, 0.3);
        }
        
        /* Image container with artistic overlay */
        .menu-image-container {
            position: relative;
            width: 100%;
            padding-top: 75%;
            overflow: hidden;
        }
        
        .menu-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }
        
        .menu-card:hover .menu-image {
            transform: scale(1.1);
        }
        
        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, transparent 0%, rgba(44, 24, 16, 0.4) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .menu-card:hover .image-overlay {
            opacity: 1;
        }
        
        /* Stock badge with elegant design */
        .stock-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 10;
            color: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .stock-badge.bg-danger { background: rgba(220, 53, 69, 0.9); }
        .stock-badge.bg-success { background: rgba(40, 167, 69, 0.9); }
        
        /* No image placeholder */
        .no-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #2c1810, #4a3328);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #d4af37;
        }
        
        .no-image i {
            font-size: 3rem;
            margin-bottom: 10px;
            opacity: 0.5;
        }
        
        /* Card content */
        .menu-content {
            padding: 25px;
            background: white;
        }
        
        .menu-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c1810;
            margin-bottom: 10px;
        }
        
        .menu-description {
            color: #6b4f3c;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 20px;
            font-weight: 300;
        }
        
        .menu-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 20px;
            border-top: 1px solid rgba(212, 175, 55, 0.2);
        }
        
        .menu-price {
            font-size: 1.6rem;
            font-weight: 700;
            color: #2c1810;
        }
        
        .menu-price small {
            font-size: 0.9rem;
            color: #d4af37;
            font-weight: 400;
        }
        
        /* Quantity selector - elegant */
        .quantity-selector {
            display: flex;
            align-items: center;
            background: #f8f0e6;
            border-radius: 30px;
            padding: 3px;
            border: 1px solid rgba(212, 175, 55, 0.2);
        }
        
        .quantity-selector button {
            width: 30px;
            height: 30px;
            border: none;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #2c1810;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .quantity-selector button:hover {
            background: #d4af37;
            color: #2c1810;
        }
        
        .quantity-selector span {
            min-width: 35px;
            text-align: center;
            font-weight: 600;
            color: #2c1810;
        }
        
        /* Add to cart button - elegant */
        .add-to-cart {
            background: linear-gradient(135deg, #2c1810, #4a3328);
            color: #d4af37;
            border: 1px solid #d4af37;
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
        }
        
        .add-to-cart:hover {
            background: #d4af37;
            color: #2c1810;
            transform: scale(1.05);
        }
        
        .add-to-cart i {
            font-size: 1.1rem;
        }
        
        /* ===== LUXURY MODALS ===== */
        .modal-content {
            border: none;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
        }
        
        .modal-header {
            background: #2c1810;
            color: #d4af37;
            padding: 20px 25px;
            border-bottom: 2px solid #d4af37;
        }
        
        .modal-header .modal-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .modal-header .btn-close {
            background: none;
            color: #d4af37;
            font-size: 1.2rem;
            opacity: 1;
        }
        
        .modal-body {
            padding: 25px;
            background: #f8f0e6;
        }
        
        /* Cart item */
        .cart-item {
            padding: 20px;
            background: white;
            border-radius: 15px;
            margin-bottom: 15px;
            border: 1px solid rgba(212, 175, 55, 0.2);
            animation: fadeInUp 0.3s ease;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .cart-item h6 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            font-weight: 700;
            color: #2c1810;
            margin-bottom: 5px;
        }
        
        .cart-quantity {
            display: flex;
            align-items: center;
            background: #f8f0e6;
            border-radius: 30px;
            padding: 2px;
            margin-right: 15px;
        }
        
        .cart-quantity button {
            width: 25px;
            height: 25px;
            border: none;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .cart-quantity button:hover {
            background: #d4af37;
            color: #2c1810;
        }
        
        .cart-total {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c1810;
        }
        
        /* ===== TOAST NOTIFICATION ===== */
        .toast-notification {
            position: fixed;
            top: 30px;
            right: 30px;
            padding: 15px 25px;
            background: #2c1810;
            color: #d4af37;
            border-radius: 50px;
            font-weight: 500;
            z-index: 9999;
            animation: slideInRight 0.3s ease, fadeOut 0.3s ease 1.7s;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            border: 1px solid #d4af37;
            backdrop-filter: blur(10px);
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: translateY(-20px);
            }
        }
        
        /* ===== ORDER TYPE CARDS ===== */
        .order-type-card,
        .payment-option-card {
            border: 2px solid #e0d6cc;
            border-radius: 15px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            background: white;
        }
        
        .order-type-card:hover,
        .payment-option-card:hover {
            border-color: #d4af37;
            background: #fff9f0;
            transform: translateY(-2px);
        }
        
        .order-type-card.selected,
        .payment-option-card.selected {
            border-color: #d4af37;
            background: #fff9f0;
            box-shadow: 0 5px 20px rgba(212, 175, 55, 0.2);
        }
        
        .order-type-card i,
        .payment-option-card i {
            font-size: 2rem;
            color: #d4af37;
            margin-bottom: 10px;
        }
        
        /* ===== PHONE INPUT ===== */
        .phone-input-group {
            display: flex;
            align-items: center;
            border: 2px solid #e0d6cc;
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s ease;
            background: white;
        }
        
        .phone-input-group:focus-within {
            border-color: #d4af37;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        
        .phone-prefix {
            background: #2c1810;
            padding: 12px 20px;
            font-weight: 600;
            color: #d4af37;
            border-right: 2px solid #d4af37;
        }
        
        .phone-input {
            flex: 1;
            border: none;
            padding: 12px 20px;
            outline: none;
            font-size: 1rem;
        }
        
        /* ===== GUEST SELECTOR ===== */
        .guest-selector {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin: 20px 0;
            border: 2px solid #e0d6cc;
        }
        
        .guest-selector select {
            border: 2px solid #e0d6cc;
            border-radius: 10px;
            padding: 10px;
            width: 100%;
            outline: none;
            transition: all 0.3s ease;
        }
        
        .guest-selector select:focus {
            border-color: #d4af37;
        }
        
        /* ===== BUTTONS ===== */
        .btn-primary {
            background: #2c1810;
            border: 2px solid #d4af37;
            color: #d4af37;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: #d4af37;
            border-color: #2c1810;
            color: #2c1810;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(212, 175, 55, 0.3);
        }
        
        .btn-secondary {
            background: #e0d6cc;
            border: none;
            color: #2c1810;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: #c9bcaf;
            transform: translateY(-2px);
        }
        
        /* ===== LOADING ANIMATION ===== */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(212, 175, 55, 0.3);
            border-radius: 50%;
            border-top-color: #d4af37;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* ===== FOOTER ===== */
        .menu-footer-section {
            background: #2c1810;
            color: #f8f0e6;
            padding: 60px 0 30px;
            margin-top: 80px;
            border-top: 3px solid #d4af37;
        }
        
        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 768px) {
            .menu-hero h1 {
                font-size: 2.5rem;
            }
            
            .menu-hero p {
                font-size: 1rem;
            }
            
            .category-title {
                font-size: 2rem;
            }
            
            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 20px;
                padding: 10px;
            }
            
            .category-tab {
                padding: 8px 20px;
                font-size: 0.9rem;
            }
            
            .navbar-brand {
                font-size: 1.4rem;
            }
        }
        
        @media (max-width: 480px) {
            .menu-grid {
                grid-template-columns: 1fr;
            }
            
            .menu-footer {
                flex-direction: column;
                gap: 15px;
            }
            
            .quantity-selector,
            .add-to-cart {
                width: 100%;
            }
        }
        
        /* ===== SCROLLBAR STYLING ===== */
        ::-webkit-scrollbar {
            width: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f8f0e6;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #2c1810;
            border-radius: 5px;
            border: 2px solid #d4af37;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #4a3328;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg fixed-top" id="mainNav">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-shield-fill-check"></i>
                Dining Forge
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" style="background: #d4af37;">
                <i class="bi bi-list" style="color: #2c1810;"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="menu.php">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="booking.php">Reservations</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">My Orders</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#cartModal">
                            <i class="bi bi-cart"></i>
                            <span class="cart-badge" id="cartCount">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="menu-hero">
        <div class="container">
            <h1 data-aos="fade-down">Our Culinary Journey</h1>
            <div class="hero-divider" data-aos="fade-up" data-aos-delay="100"></div>
            <p data-aos="fade-up" data-aos-delay="200">Experience the art of fine dining</p>
        </div>
    </section>

    <!-- Main Content -->
    <div class="container">
        <!-- Category Navigation Tabs -->
        <div class="category-tabs" data-aos="fade-up">
            <?php 
            $categories->data_seek(0);
            while ($category = $categories->fetch_assoc()): 
            ?>
                <div class="category-tab" onclick="scrollToCategory('category-<?php echo $category['id']; ?>')">
                    <?php echo htmlspecialchars($category['name']); ?>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Menu Categories -->
        <?php 
        $categories->data_seek(0);
        while ($category = $categories->fetch_assoc()): 
            $items = $db->prepare("SELECT * FROM menu_items WHERE category_id = ? AND is_available = 1 ORDER BY name");
            $items->bind_param("i", $category['id']);
            $items->execute();
            $menuItems = $items->get_result();
        ?>
            <?php if ($menuItems->num_rows > 0): ?>
                <section id="category-<?php echo $category['id']; ?>" class="category-section">
                    <div class="category-header" data-aos="fade-up">
                        <h2 class="category-title"><?php echo htmlspecialchars($category['name']); ?></h2>
                        <div class="category-title-decoration">
                            <span></span>
                            <i class="bi bi-diamond-fill"></i>
                            <span></span>
                        </div>
                    </div>
                    
                    <div class="menu-grid">
                        <?php while ($item = $menuItems->fetch_assoc()): ?>
                        <div class="menu-card" data-aos="fade-up" data-aos-delay="100">
                            <!-- Image Container -->
                            <div class="menu-image-container">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="/DiningForge/assets/images/menu-items/<?php echo $item['image']; ?>" 
                                         class="menu-image" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                         loading="lazy">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="bi bi-image"></i>
                                        <span>Artisan Creation</span>
                                    </div>
                                <?php endif; ?>
                                <div class="image-overlay"></div>
                            </div>
                            
                            <!-- Stock Badge -->
                            <span class="stock-badge <?php echo $item['stock_quantity'] <= 10 ? 'bg-danger' : 'bg-success'; ?>">
                                <i class="bi bi-box"></i> 
                                <?php echo $item['stock_quantity'] <= 10 ? 'Limited' : 'Available'; ?>
                            </span>
                            
                            <!-- Content -->
                            <div class="menu-content">
                                <h5 class="menu-name"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <p class="menu-description"><?php echo htmlspecialchars($item['description']); ?></p>
                                
                                <div class="menu-footer">
                                    <div class="menu-price">
                                        KES <?php echo number_format($item['price']); ?>
                                        <small>/ plate</small>
                                    </div>
                                    
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="quantity-selector">
                                            <button onclick="decreaseQuantity(<?php echo $item['id']; ?>, event)">−</button>
                                            <span id="qty-<?php echo $item['id']; ?>">1</span>
                                            <button onclick="increaseQuantity(<?php echo $item['id']; ?>, event)">+</button>
                                        </div>
                                        <button class="add-to-cart" onclick="addToCart(<?php echo $item['id']; ?>, event)">
                                            <i class="bi bi-cart-plus"></i>
                                            <span>Add</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endwhile; ?>
    </div>

    <!-- Footer Section -->
    <footer class="menu-footer-section">
        <div class="container text-center">
            <p class="mb-0">&copy; 2026 Dining Forge. All rights reserved.</p>
            <p class="mt-2" style="color: #d4af37;">Crafted with passion, served with elegance</p>
        </div>
    </footer>

    <!-- Cart Modal -->
    <div class="modal fade" id="cartModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-cart"></i> Your Selections
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" style="color: #d4af37;">×</button>
                </div>
                <div class="modal-body" id="cartItems">
                    <p class="text-center text-muted py-5">Your cart is empty</p>
                </div>
                <div class="modal-footer">
                    <div class="d-flex justify-content-between align-items-center w-100">
                        <div>
                            <span class="cart-total" id="cartTotal">KES 0</span>
                            <small class="text-muted ms-2">total</small>
                        </div>
                        <div>
                            <button class="btn btn-secondary me-2" data-bs-dismiss="modal">Continue</button>
                            <button class="btn btn-primary" onclick="checkout()">Proceed</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Checkout Modal -->
    <div class="modal fade" id="checkoutModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-check-circle"></i> Complete Order
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Order Type -->
                    <div class="mb-4">
                        <label class="fw-bold mb-3">Dining Preference</label>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="order-type-card selected" onclick="selectOrderType('dine_in')" id="type-dine_in">
                                    <i class="bi bi-table"></i>
                                    <div class="fw-bold">Dine In</div>
                                    <small class="text-muted">Restaurant experience</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="order-type-card" onclick="selectOrderType('takeaway')" id="type-takeaway">
                                    <i class="bi bi-bag"></i>
                                    <div class="fw-bold">Takeaway</div>
                                    <small class="text-muted">Enjoy at home</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Guest Selector -->
                    <div id="guestSelector" class="guest-selector">
                        <label class="fw-bold mb-2">Number of Guests</label>
                        <select class="form-select" id="guestCount">
                            <?php for($i=1; $i<=8; $i++): ?>
                            <option value="<?php echo $i; ?>">
                                <?php echo $i; ?> <?php echo $i === 1 ? 'Guest' : 'Guests'; ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <!-- Phone -->
                    <div class="mb-4">
                        <label class="fw-bold mb-2">Contact Number</label>
                        <div class="phone-input-group">
                            <span class="phone-prefix">+254</span>
                            <input type="tel" id="customerPhone" class="phone-input" 
                                   placeholder="712 345 678" value="708374149" maxlength="9">
                        </div>
                        <small class="text-muted">For order confirmation</small>
                    </div>
                    
                    <!-- Payment -->
                    <label class="fw-bold mb-3">Payment Method</label>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="payment-option-card selected" onclick="selectPaymentMethod('mpesa')" id="payment-mpesa">
                                <i class="bi bi-phone"></i>
                                <div class="fw-bold">M-Pesa</div>
                                <small class="text-muted">Mobile money</small>
                                <input type="radio" name="payment_method" value="mpesa" id="radio-mpesa" checked class="d-none">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="payment-option-card" onclick="selectPaymentMethod('cash')" id="payment-cash">
                                <i class="bi bi-cash"></i>
                                <div class="fw-bold">Cash</div>
                                <small class="text-muted">Pay on arrival</small>
                                <input type="radio" name="payment_method" value="cash" id="radio-cash" class="d-none">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" onclick="placeOrder()" id="placeOrderBtn">
                        <span>Place Order</span>
                        <span class="loading-spinner d-none" id="orderSpinner"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const nav = document.getElementById('mainNav');
            if (window.scrollY > 100) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });

        // Cart
        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        let selectedPaymentMethod = 'mpesa';
        let selectedOrderType = 'dine_in';
        
        updateCartCount();
        
        function increaseQuantity(id, e) {
            e.stopPropagation();
            let span = document.getElementById('qty-' + id);
            let currentQty = parseInt(span.textContent);
            if (currentQty < 10) { // Max 10 items per order
                span.textContent = currentQty + 1;
                animateButton(e.target);
            }
        }
        
        function decreaseQuantity(id, e) {
            e.stopPropagation();
            let span = document.getElementById('qty-' + id);
            let currentQty = parseInt(span.textContent);
            if (currentQty > 1) {
                span.textContent = currentQty - 1;
                animateButton(e.target);
            }
        }
        
        function animateButton(button) {
            button.style.transform = 'scale(0.9)';
            setTimeout(() => {
                button.style.transform = 'scale(1)';
            }, 100);
        }
        
        function addToCart(id, e) {
            e.stopPropagation();
            let button = e.currentTarget;
            let qty = parseInt(document.getElementById('qty-' + id).textContent);
            
            // Animate button
            button.style.transform = 'scale(0.95)';
            setTimeout(() => {
                button.style.transform = 'scale(1)';
            }, 100);
            
            fetch('../api/get_menu.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'get_item', item_id: id})
            })
            .then(r => r.json())
            .then(item => {
                let existing = cart.find(i => i.id === item.id);
                if (existing) {
                    existing.quantity += qty;
                } else {
                    cart.push({
                        id: item.id, 
                        name: item.name, 
                        price: item.price, 
                        quantity: qty,
                        image: item.image || null
                    });
                }
                localStorage.setItem('cart', JSON.stringify(cart));
                updateCartCount();
                document.getElementById('qty-' + id).textContent = '1';
                showToast(`${item.name} added to your selections`, 'success');
                
                // Animate cart icon
                let cartIcon = document.querySelector('.bi-cart');
                cartIcon.style.transform = 'scale(1.2)';
                setTimeout(() => {
                    cartIcon.style.transform = 'scale(1)';
                }, 200);
            });
        }
        
        function updateCartCount() {
            let total = cart.reduce((s, i) => s + i.quantity, 0);
            document.getElementById('cartCount').textContent = total;
        }
        
        function displayCart() {
            let html = '';
            let total = 0;
            
            cart.forEach((item, i) => {
                total += item.price * item.quantity;
                html += `
                    <div class="cart-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">${item.name}</h6>
                                <small class="text-muted">KES ${item.price} each</small>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="cart-quantity">
                                    <button onclick="updateCartQty(${i}, -1)">−</button>
                                    <span class="mx-2 fw-bold">${item.quantity}</span>
                                    <button onclick="updateCartQty(${i}, 1)">+</button>
                                </div>
                                <strong class="me-3" style="color: #2c1810;">KES ${(item.price * item.quantity).toFixed(0)}</strong>
                                <button class="btn btn-sm" onclick="removeFromCart(${i})" style="color: #dc3545;">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            if (!cart.length) {
                html = `
                    <div class="text-center py-5">
                        <i class="bi bi-basket" style="font-size: 4rem; color: #d4af37;"></i>
                        <p class="text-muted mt-3">Your cart is empty</p>
                        <button class="btn btn-primary" data-bs-dismiss="modal">Browse Menu</button>
                    </div>
                `;
            }
            document.getElementById('cartItems').innerHTML = html;
            document.getElementById('cartTotal').innerHTML = `KES ${total.toFixed(0)}`;
        }
        
        function updateCartQty(i, change) {
            cart[i].quantity += change;
            if (cart[i].quantity <= 0) {
                cart.splice(i, 1);
            }
            localStorage.setItem('cart', JSON.stringify(cart));
            displayCart();
            updateCartCount();
        }
        
        function removeFromCart(i) {
            cart.splice(i, 1);
            localStorage.setItem('cart', JSON.stringify(cart));
            displayCart();
            updateCartCount();
            showToast('Item removed', 'info');
        }
        
        function checkout() {
            if (!cart.length) {
                showToast('Your cart is empty', 'warning');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('cartModal')).hide();
            setTimeout(() => {
                new bootstrap.Modal(document.getElementById('checkoutModal')).show();
            }, 300);
        }
        
        function selectOrderType(type) {
            selectedOrderType = type;
            document.querySelectorAll('.order-type-card').forEach(c => c.classList.remove('selected'));
            document.getElementById('type-' + type).classList.add('selected');
            document.getElementById('guestSelector').style.display = type === 'dine_in' ? 'block' : 'none';
        }
        
        function selectPaymentMethod(method) {
            selectedPaymentMethod = method;
            document.querySelectorAll('.payment-option-card').forEach(c => c.classList.remove('selected'));
            document.getElementById('payment-' + method).classList.add('selected');
            document.getElementById('radio-' + method).checked = true;
        }
        
        function placeOrder() {
            let phone = document.getElementById('customerPhone').value;
            if (!phone || phone.length !== 9) {
                showToast('Please enter a valid phone number', 'warning');
                return;
            }
            
            // Show loading state
            let btn = document.getElementById('placeOrderBtn');
            btn.disabled = true;
            btn.querySelector('span:first-child').classList.add('d-none');
            btn.querySelector('#orderSpinner').classList.remove('d-none');
            
            bootstrap.Modal.getInstance(document.getElementById('checkoutModal')).hide();
            showToast('Processing your order...', 'info');
            
            fetch('../api/place_order.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    items: cart.map(i => ({id: i.id, quantity: i.quantity, price: i.price})),
                    customer_id: <?php echo $session->getUserId(); ?>,
                    customer_phone: '254' + phone,
                    payment_method: selectedPaymentMethod,
                    order_type: selectedOrderType,
                    guests: document.getElementById('guestCount')?.value || 0
                })
            })
            .then(r => r.json())
            .then(r => {
                if (r.success) {
                    cart = [];
                    localStorage.removeItem('cart');
                    updateCartCount();
                    showToast('Order placed successfully! Thank you for choosing Dining Forge.', 'success');
                    setTimeout(() => window.location.href = 'orders.php', 1500);
                } else {
                    showToast(r.error || 'Failed to place order', 'danger');
                    btn.disabled = false;
                    btn.querySelector('span:first-child').classList.remove('d-none');
                    btn.querySelector('#orderSpinner').classList.add('d-none');
                }
            });
        }
        
        function showToast(msg, type = 'success') {
            let toast = document.createElement('div');
            toast.className = `toast-notification bg-${type}`;
            toast.innerHTML = msg;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 2000);
        }
        
        function scrollToCategory(categoryId) {
            const element = document.getElementById(categoryId);
            if (element) {
                element.scrollIntoView({ behavior: 'smooth' });
            }
        }
        
        // Event listeners
        document.getElementById('cartModal').addEventListener('show.bs.modal', displayCart);
        selectOrderType('dine_in');
        
        // Highlight active category tab on scroll
        window.addEventListener('scroll', function() {
            const sections = document.querySelectorAll('.category-section');
            const tabs = document.querySelectorAll('.category-tab');
            
            sections.forEach((section, index) => {
                const rect = section.getBoundingClientRect();
                if (rect.top <= 150 && rect.bottom >= 150) {
                    tabs.forEach(tab => tab.classList.remove('active'));
                    if (tabs[index]) {
                        tabs[index].classList.add('active');
                    }
                }
            });
        });
    </script>
</body>
</html>