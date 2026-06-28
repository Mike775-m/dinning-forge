<?php
require_once '../includes/session.php';
$session->requireLogin();

if ($session->getUserRole() !== 'customer') {
    header('Location: ../dashboard.php');
    exit();
}

$db = Database::getInstance();
$user_id = $session->getUserId();

$orders = $db->prepare("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           SUM(oi.quantity) as total_items
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$orders->bind_param("i", $user_id);
$orders->execute();
$customer_orders = $orders->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders — Dining Forge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --gold: #C9A96E;
            --gold-light: #E8D5AA;
            --gold-dim: #8A6E45;
            --ink: #0D0C0A;
            --ink-mid: #1A1916;
            --ink-soft: #242320;
            --ink-border: #323028;
            --text-primary: #F0EBE0;
            --text-secondary: #A09880;
            --text-muted: #5C5A54;
            --green: #4CAF82;
            --amber: #E8A838;
            --blue: #4A90D9;
            --red: #E05555;
        }

        html { scroll-behavior: smooth; }

        body {
            background: var(--ink);
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            font-weight: 300;
            line-height: 1.6;
            min-height: 100vh;
        }

        /* ── SUBTLE GRAIN ── */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.035'/%3E%3C/svg%3E");
            pointer-events: none;
            z-index: 0;
        }

        /* ── NAV ── */
        .nav {
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 3rem;
            height: 64px;
            background: rgba(13, 12, 10, 0.9);
            backdrop-filter: blur(24px);
            border-bottom: 1px solid rgba(201, 169, 110, 0.1);
        }

        .nav-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.35rem;
            font-weight: 400;
            letter-spacing: 0.1em;
            color: var(--gold);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-brand svg { width: 20px; height: 20px; }

        .nav-links {
            display: flex;
            gap: 2.2rem;
            list-style: none;
        }

        .nav-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.78rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            font-weight: 400;
            transition: color 0.2s;
        }

        .nav-links a:hover, .nav-links a.active { color: var(--gold); }

        /* ── PAGE WRAPPER ── */
        .page {
            position: relative;
            z-index: 1;
            padding: 100px 0 60px;
            max-width: 960px;
            margin: 0 auto;
            padding-left: 2rem;
            padding-right: 2rem;
        }

        /* ── PAGE HEADER ── */
        .page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid var(--ink-border);
        }

        .header-left .eyebrow {
            font-size: 0.68rem;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--gold-dim);
            margin-bottom: 0.6rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-left .eyebrow::after {
            content: '';
            display: block;
            width: 32px;
            height: 1px;
            background: var(--gold-dim);
        }

        .page-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.6rem;
            font-weight: 300;
            line-height: 1.1;
            color: var(--text-primary);
        }

        .page-title em {
            font-style: italic;
            color: var(--gold);
        }

        /* ── SUMMARY STATS ── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1px;
            background: var(--ink-border);
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 2.5rem;
        }

        .stat {
            background: var(--ink-mid);
            padding: 1.4rem 1.8rem;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .stat-label {
            font-size: 0.68rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .stat-value {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.9rem;
            font-weight: 400;
            color: var(--text-primary);
            line-height: 1;
        }

        .stat-value.gold { color: var(--gold); }

        /* ── FILTER TABS ── */
        .filter-tabs {
            display: flex;
            gap: 6px;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 7px 18px;
            border-radius: 100px;
            border: 1px solid var(--ink-border);
            background: transparent;
            color: var(--text-muted);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.76rem;
            font-weight: 400;
            letter-spacing: 0.06em;
            cursor: pointer;
            transition: all 0.2s;
        }

        .tab-btn:hover { border-color: var(--gold-dim); color: var(--text-secondary); }
        .tab-btn.active { border-color: var(--gold); background: rgba(201,169,110,0.08); color: var(--gold); }

        /* ── ORDER CARD ── */
        .order-card {
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 16px;
            margin-bottom: 16px;
            overflow: hidden;
            transition: border-color 0.25s, transform 0.2s;
            animation: fadeUp 0.4s ease both;
        }

        .order-card:hover {
            border-color: rgba(201, 169, 110, 0.25);
            transform: translateY(-2px);
        }

        /* status accent line */
        .order-card::before {
            content: '';
            display: block;
            height: 2px;
            width: 100%;
        }

        .order-card.completed::before  { background: var(--green); }
        .order-card.pending::before    { background: var(--amber); }
        .order-card.confirmed::before  { background: var(--blue); }
        .order-card.preparing::before  { background: var(--blue); }
        .order-card.ready::before      { background: var(--green); }
        .order-card.served::before     { background: var(--green); }
        .order-card.cancelled::before  { background: var(--red); }

        /* ── CARD HEADER ── */
        .card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 24px 16px;
            border-bottom: 1px solid var(--ink-border);
        }

        .order-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.15rem;
            font-weight: 400;
            color: var(--text-primary);
            letter-spacing: 0.04em;
        }

        .order-meta {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 4px;
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .order-meta svg { width: 12px; height: 12px; }

        .card-head-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ── STATUS BADGE ── */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 100px;
            font-size: 0.72rem;
            font-weight: 500;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .status-badge .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }

        .badge-pending    { background: rgba(232,168,56,0.1);  color: #E8A838; border: 1px solid rgba(232,168,56,0.25); }
        .badge-confirmed  { background: rgba(74,144,217,0.1);  color: #4A90D9; border: 1px solid rgba(74,144,217,0.25); }
        .badge-preparing  { background: rgba(74,144,217,0.1);  color: #4A90D9; border: 1px solid rgba(74,144,217,0.25); }
        .badge-ready      { background: rgba(76,175,130,0.1);  color: #4CAF82; border: 1px solid rgba(76,175,130,0.25); }
        .badge-served     { background: rgba(76,175,130,0.1);  color: #4CAF82; border: 1px solid rgba(76,175,130,0.25); }
        .badge-completed  { background: rgba(76,175,130,0.1);  color: #4CAF82; border: 1px solid rgba(76,175,130,0.25); }
        .badge-cancelled  { background: rgba(224,85,85,0.1);   color: #E05555; border: 1px solid rgba(224,85,85,0.25); }

        .dot-pending   { background: #E8A838; }
        .dot-confirmed { background: #4A90D9; }
        .dot-preparing { background: #4A90D9; animation: blink 1.2s infinite; }
        .dot-ready     { background: #4CAF82; }
        .dot-served    { background: #4CAF82; }
        .dot-completed { background: #4CAF82; }
        .dot-cancelled { background: #E05555; }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.3; }
        }

        /* ── CARD BODY ── */
        .card-body {
            padding: 18px 24px;
        }

        .items-list {
            margin-bottom: 16px;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            font-size: 0.86rem;
        }

        .item-row:last-child { border-bottom: none; }

        .item-name { color: var(--text-secondary); }

        .item-qty {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            background: var(--ink-soft);
            border-radius: 6px;
            font-size: 0.72rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-right: 10px;
            flex-shrink: 0;
        }

        .item-price { color: var(--text-secondary); font-size: 0.83rem; }

        /* ── CARD FOOTER ── */
        .card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 24px 18px;
            border-top: 1px solid var(--ink-border);
        }

        .payment-pills {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pay-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 0.72rem;
            font-weight: 400;
            letter-spacing: 0.04em;
            border: 1px solid var(--ink-border);
            background: var(--ink-soft);
            color: var(--text-secondary);
        }

        .pay-pill svg { width: 12px; height: 12px; }
        .pay-pill.mpesa { border-color: rgba(76,175,130,0.3); color: #4CAF82; background: rgba(76,175,130,0.05); }
        .pay-pill.cash  { border-color: rgba(76,175,130,0.3); color: #4CAF82; background: rgba(76,175,130,0.05); }
        .pay-pill.paid  { border-color: rgba(76,175,130,0.3); color: #4CAF82; background: rgba(76,175,130,0.05); }
        .pay-pill.failed{ border-color: rgba(224,85,85,0.3);  color: #E05555; background: rgba(224,85,85,0.05); }

        .mpesa-ref {
            font-size: 0.68rem;
            color: var(--text-muted);
            font-family: 'DM Sans', monospace;
            letter-spacing: 0.06em;
        }

        .order-total {
            text-align: right;
        }

        .total-label {
            font-size: 0.68rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .total-amount {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            font-weight: 400;
            color: var(--text-primary);
            line-height: 1.1;
        }

        /* ── NOTICE BANNERS ── */
        .notice {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 24px;
            font-size: 0.8rem;
            border-top: 1px solid;
        }

        .notice svg { width: 14px; height: 14px; flex-shrink: 0; }

        .notice.warning {
            background: rgba(232,168,56,0.06);
            border-color: rgba(232,168,56,0.15);
            color: #E8A838;
        }

        .notice.success {
            background: rgba(76,175,130,0.06);
            border-color: rgba(76,175,130,0.15);
            color: #4CAF82;
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 20px;
        }

        .empty-icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 1.5rem;
            border: 1px solid var(--ink-border);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .empty-icon svg { width: 32px; height: 32px; color: var(--text-muted); }

        .empty-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
            font-weight: 300;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .empty-desc {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 2rem;
        }

        .btn-menu {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 28px;
            border-radius: 100px;
            background: var(--gold);
            color: var(--ink);
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 500;
            letter-spacing: 0.06em;
            transition: all 0.2s;
        }

        .btn-menu:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(201,169,110,0.3); }
        .btn-menu svg { width: 16px; height: 16px; }

        /* ── ANIMATIONS ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .order-card:nth-child(1) { animation-delay: 0.05s; }
        .order-card:nth-child(2) { animation-delay: 0.10s; }
        .order-card:nth-child(3) { animation-delay: 0.15s; }
        .order-card:nth-child(4) { animation-delay: 0.20s; }
        .order-card:nth-child(5) { animation-delay: 0.25s; }

        /* ── RESPONSIVE ── */
        @media (max-width: 640px) {
            .nav { padding: 0 1.25rem; }
            .nav-links { display: none; }
            .stats-row { grid-template-columns: 1fr; gap: 1px; }
            .card-foot { flex-direction: column; gap: 12px; align-items: flex-start; }
            .page { padding-left: 1rem; padding-right: 1rem; }
        }
    </style>
</head>
<body>

<!-- ── NAV ── -->
<nav class="nav">
    <a class="nav-brand" href="../index.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z" stroke-opacity="0.4"/>
            <path d="M8 12c0-2.21 1.79-4 4-4s4 1.79 4 4-1.79 4-4 4-4-1.79-4-4z"/>
        </svg>
        Dining Forge
    </a>
    <ul class="nav-links">
        <li><a href="menu.php">Menu</a></li>
        <li><a href="booking.php">Reserve</a></li>
        <li><a href="orders.php" class="active">Orders</a></li>
        <li><a href="../logout.php">Sign out</a></li>
    </ul>
</nav>

<!-- ── MAIN ── -->
<div class="page">

    <?php
    // Pre-compute stats
    $all_orders = [];
    $total_spend = 0;
    $order_count = 0;
    $temp_orders = $customer_orders;

    // We need to rewind — re-run query for stats
    $stat_q = $db->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total),0) as spend FROM orders WHERE user_id = ?");
    $stat_q->bind_param("i", $user_id);
    $stat_q->execute();
    $stats = $stat_q->get_result()->fetch_assoc();
    $order_count = $stats['cnt'];
    $total_spend = $stats['spend'];

    $active_q = $db->prepare("SELECT COUNT(*) as cnt FROM orders WHERE user_id = ? AND status NOT IN ('completed','cancelled')");
    $active_q->bind_param("i", $user_id);
    $active_q->execute();
    $active_count = $active_q->get_result()->fetch_assoc()['cnt'];
    ?>

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div class="header-left">
            <div class="eyebrow">Order history</div>
            <h1 class="page-title">My <em>Orders</em></h1>
        </div>
    </div>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat">
            <span class="stat-label">Total orders</span>
            <span class="stat-value"><?php echo $order_count; ?></span>
        </div>
        <div class="stat">
            <span class="stat-label">Active now</span>
            <span class="stat-value gold"><?php echo $active_count; ?></span>
        </div>
        <div class="stat">
            <span class="stat-label">Total spent</span>
            <span class="stat-value" style="font-size:1.5rem;">KES <?php echo number_format($total_spend); ?></span>
        </div>
    </div>

    <!-- FILTER TABS -->
    <div class="filter-tabs">
        <button class="tab-btn active" onclick="filterOrders('all', this)">All</button>
        <button class="tab-btn" onclick="filterOrders('pending', this)">Pending</button>
        <button class="tab-btn" onclick="filterOrders('preparing', this)">Preparing</button>
        <button class="tab-btn" onclick="filterOrders('ready', this)">Ready</button>
        <button class="tab-btn" onclick="filterOrders('completed', this)">Completed</button>
        <button class="tab-btn" onclick="filterOrders('cancelled', this)">Cancelled</button>
    </div>

    <!-- ORDERS LIST -->
    <?php if ($customer_orders->num_rows > 0): ?>
    <div id="ordersContainer">
        <?php while ($order = $customer_orders->fetch_assoc()):
            $items_stmt = $db->prepare("
                SELECT oi.*, mi.name 
                FROM order_items oi
                JOIN menu_items mi ON oi.menu_item_id = mi.id
                WHERE oi.order_id = ?
            ");
            $items_stmt->bind_param("i", $order['id']);
            $items_stmt->execute();
            $items = $items_stmt->get_result();

            $payment_method = $order['payment_method'] ?? 'pending';
            $payment_status = $order['payment_status'] ?? 'pending';
            $status = $order['status'];
        ?>
        <div class="order-card <?php echo $status; ?>" data-status="<?php echo $status; ?>">

            <!-- HEAD -->
            <div class="card-head">
                <div>
                    <div class="order-num"><?php echo htmlspecialchars($order['order_number']); ?></div>
                    <div class="order-meta">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
                        </svg>
                        <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?>
                    </div>
                </div>
                <div class="card-head-right">
                    <span class="status-badge badge-<?php echo $status; ?>">
                        <span class="dot dot-<?php echo $status; ?>"></span>
                        <?php echo ucfirst($status); ?>
                    </span>
                </div>
            </div>

            <!-- BODY -->
            <div class="card-body">
                <div class="items-list">
                    <?php while ($item = $items->fetch_assoc()): ?>
                    <div class="item-row">
                        <div style="display:flex;align-items:center;">
                            <span class="item-qty"><?php echo $item['quantity']; ?></span>
                            <span class="item-name"><?php echo htmlspecialchars($item['name']); ?></span>
                        </div>
                        <span class="item-price">KES <?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- NOTICES -->
            <?php if ($status == 'pending' && !$order['otp_verified']): ?>
            <div class="notice warning">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                OTP verification required — check your phone for the code
            </div>
            <?php endif; ?>

            <?php if ($status == 'ready'): ?>
            <div class="notice success">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                Your order is ready for collection
            </div>
            <?php endif; ?>

            <!-- FOOT -->
            <div class="card-foot">
                <div class="payment-pills">
                    <?php if ($payment_method == 'mpesa'): ?>
                    <span class="pay-pill mpesa">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>
                        </svg>
                        M-Pesa
                    </span>
                    <?php elseif ($payment_method == 'cash'): ?>
                    <span class="pay-pill cash">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-4 0v2"/>
                        </svg>
                        Cash
                    </span>
                    <?php else: ?>
                    <span class="pay-pill">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
                        </svg>
                        Pending
                    </span>
                    <?php endif; ?>

                    <span class="pay-pill <?php echo $payment_status; ?>">
                        <?php if ($payment_status == 'paid'): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
                        </svg>
                        <?php endif; ?>
                        <?php echo ucfirst($payment_status); ?>
                    </span>

                    <?php if (!empty($order['mpesa_transaction_id'])): ?>
                    <span class="mpesa-ref">Ref: <?php echo htmlspecialchars($order['mpesa_transaction_id']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="order-total">
                    <div class="total-label">Total</div>
                    <div class="total-amount">KES <?php echo number_format($order['total'], 2); ?></div>
                </div>
            </div>

        </div>
        <?php endwhile; ?>
    </div>

    <?php else: ?>
    <!-- EMPTY STATE -->
    <div class="empty-state">
        <div class="empty-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/>
                <path d="M16 10a4 4 0 0 1-8 0"/>
            </svg>
        </div>
        <h2 class="empty-title">No orders yet</h2>
        <p class="empty-desc">Your order history will appear here once you place an order.</p>
        <a href="menu.php" class="btn-menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                <rect x="9" y="3" width="6" height="4" rx="1"/>
            </svg>
            Browse the menu
        </a>
    </div>
    <?php endif; ?>

</div>

<script>
function filterOrders(status, btn) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    document.querySelectorAll('.order-card').forEach(card => {
        if (status === 'all' || card.dataset.status === status) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}
</script>
</body>
</html>