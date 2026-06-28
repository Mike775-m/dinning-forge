<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/session.php';
$session->requireRole(['waiter', 'manager', 'admin']);

$db = Database::getInstance();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'confirm_order':
                $order_id = $_POST['order_id'];
                $checkStmt = $db->prepare("SELECT status FROM orders WHERE id = ?");
                $checkStmt->bind_param("i", $order_id);
                $checkStmt->execute();
                $result = $checkStmt->get_result();
                if ($result->num_rows === 0) { $error = "Order #$order_id not found"; break; }
                $order = $result->fetch_assoc();
                if ($order['status'] === 'confirmed') { $error = "Order #$order_id is already confirmed"; break; }
                if ($order['status'] !== 'pending') { $error = "Order #$order_id cannot be confirmed (status: {$order['status']})"; break; }
                $stmt = $db->prepare("UPDATE orders SET status = 'confirmed' WHERE id = ? AND status = 'pending'");
                $stmt->bind_param("i", $order_id);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $message = "Order #$order_id confirmed successfully";
                    $session->logActivity('order_confirmed', "Order ID: $order_id confirmed by waiter");
                } else { $error = "Failed to confirm order."; }
                break;

            case 'start_preparing':
                $order_id = $_POST['order_id'];
                $checkStmt = $db->prepare("SELECT status FROM orders WHERE id = ?");
                $checkStmt->bind_param("i", $order_id);
                $checkStmt->execute();
                $result = $checkStmt->get_result();
                if ($result->num_rows === 0) { $error = "Order #$order_id not found"; break; }
                $order = $result->fetch_assoc();
                if ($order['status'] !== 'confirmed') { $error = "Order #$order_id cannot be prepared (status: {$order['status']})"; break; }
                $stmt = $db->prepare("UPDATE orders SET status = 'preparing' WHERE id = ? AND status = 'confirmed'");
                $stmt->bind_param("i", $order_id);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $message = "Order #$order_id is now being prepared";
                    $session->logActivity('order_preparing', "Order ID: $order_id started preparing");
                } else { $error = "Failed to update order status"; }
                break;

            case 'mark_ready':
                $order_id = $_POST['order_id'];
                $checkStmt = $db->prepare("SELECT status FROM orders WHERE id = ?");
                $checkStmt->bind_param("i", $order_id);
                $checkStmt->execute();
                $result = $checkStmt->get_result();
                if ($result->num_rows === 0) { $error = "Order #$order_id not found"; break; }
                $order = $result->fetch_assoc();
                if ($order['status'] !== 'preparing') { $error = "Order #$order_id cannot be marked ready (status: {$order['status']})"; break; }
                $stmt = $db->prepare("UPDATE orders SET status = 'ready' WHERE id = ? AND status = 'preparing'");
                $stmt->bind_param("i", $order_id);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $message = "Order #$order_id is ready for serving";
                    $session->logActivity('order_ready', "Order ID: $order_id marked ready");
                } else { $error = "Failed to mark order as ready"; }
                break;

            case 'mark_served':
                $order_id = $_POST['order_id'];
                $checkStmt = $db->prepare("SELECT status FROM orders WHERE id = ?");
                $checkStmt->bind_param("i", $order_id);
                $checkStmt->execute();
                $result = $checkStmt->get_result();
                if ($result->num_rows === 0) { $error = "Order #$order_id not found"; break; }
                $order = $result->fetch_assoc();
                if ($order['status'] !== 'ready') { $error = "Order #$order_id cannot be marked served (status: {$order['status']})"; break; }
                $stmt = $db->prepare("UPDATE orders SET status = 'served' WHERE id = ? AND status = 'ready'");
                $stmt->bind_param("i", $order_id);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $message = "Order #$order_id marked as served";
                    $session->logActivity('order_served', "Order ID: $order_id served");
                } else { $error = "Failed to mark order as served"; }
                break;

            case 'cancel_order':
                $order_id = $_POST['order_id'];
                $reason = $_POST['reason'] ?? 'Cancelled by waiter';
                $checkStmt = $db->prepare("SELECT status FROM orders WHERE id = ?");
                $checkStmt->bind_param("i", $order_id);
                $checkStmt->execute();
                $result = $checkStmt->get_result();
                if ($result->num_rows === 0) { $error = "Order #$order_id not found"; break; }
                $order = $result->fetch_assoc();
                if (!in_array($order['status'], ['pending', 'confirmed'])) { $error = "Order #$order_id cannot be cancelled (status: {$order['status']})"; break; }
                $stmt = $db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND status IN ('pending', 'confirmed')");
                $stmt->bind_param("i", $order_id);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $message = "Order #$order_id cancelled";
                    $session->logActivity('order_cancelled', "Order ID: $order_id cancelled. Reason: $reason");
                    $tableCheck = $db->prepare("SELECT table_id FROM orders WHERE id = ? AND table_id IS NOT NULL");
                    $tableCheck->bind_param("i", $order_id);
                    $tableCheck->execute();
                    $tableResult = $tableCheck->get_result();
                    if ($tableResult->num_rows > 0) {
                        $tableData = $tableResult->fetch_assoc();
                        $freeTable = $db->prepare("UPDATE tables SET status = 'available' WHERE id = ?");
                        $freeTable->bind_param("i", $tableData['table_id']);
                        $freeTable->execute();
                    }
                } else { $error = "Failed to cancel order"; }
                break;
        }
    }
}

$pending_orders   = $db->query("SELECT o.*, t.table_number, u.full_name as customer_name FROM orders o LEFT JOIN tables t ON o.table_id = t.id LEFT JOIN users u ON o.user_id = u.id WHERE o.status = 'pending'   ORDER BY o.created_at ASC");
$confirmed_orders = $db->query("SELECT o.*, t.table_number, u.full_name as customer_name FROM orders o LEFT JOIN tables t ON o.table_id = t.id LEFT JOIN users u ON o.user_id = u.id WHERE o.status = 'confirmed' ORDER BY o.created_at ASC");
$preparing_orders = $db->query("SELECT o.*, t.table_number, u.full_name as customer_name FROM orders o LEFT JOIN tables t ON o.table_id = t.id LEFT JOIN users u ON o.user_id = u.id WHERE o.status = 'preparing' ORDER BY o.created_at ASC");
$ready_orders     = $db->query("SELECT o.*, t.table_number, u.full_name as customer_name FROM orders o LEFT JOIN tables t ON o.table_id = t.id LEFT JOIN users u ON o.user_id = u.id WHERE o.status = 'ready'     ORDER BY o.created_at ASC");
$served_orders    = $db->query("SELECT o.*, t.table_number, u.full_name as customer_name FROM orders o LEFT JOIN tables t ON o.table_id = t.id LEFT JOIN users u ON o.user_id = u.id WHERE o.status = 'served'    ORDER BY o.created_at DESC LIMIT 20");

// Helper: payment badge info
function paymentInfo($method) {
    if ($method === 'mpesa') return ['M-Pesa', 'bi-phone', 'pmt-mpesa'];
    if ($method === 'cash')  return ['Cash',   'bi-cash',  'pmt-cash'];
    return ['Pending', 'bi-hourglass', 'pmt-pending'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management — Dining Forge</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Source+Sans+3:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --ink:        #1a1a18;
            --ink-mid:    #3d3d38;
            --ink-light:  #6b6b63;
            --rule:       #d4cfc7;
            --rule-light: #ece8e1;
            --cream:      #f7f4ef;
            --paper:      #fdfcf9;
            --gold:       #b08b3a;
            --gold-dim:   rgba(176,139,58,0.15);
            --green:      #1e5c34;
            --green-dim:  rgba(30,92,52,0.12);
            --red:        #8b2020;
            --red-dim:    rgba(139,32,32,0.10);
            --blue:       #1a3a5c;
            --blue-dim:   rgba(26,58,92,0.10);
            --amber:      #8b5c10;
            --amber-dim:  rgba(139,92,16,0.12);
            --topbar-h:   58px;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--cream);
            font-family: 'Source Sans 3', sans-serif;
            color: var(--ink);
            min-height: 100vh;
        }

        /* ── Topbar ──────────────────────────────────────── */
        .topbar {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: var(--topbar-h);
            background: var(--ink);
            border-bottom: 3px solid var(--gold);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            z-index: 200;
        }

        .topbar-brand {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
        }

        .topbar-brand .crest {
            width: 34px; height: 34px;
            border: 1.5px solid var(--gold);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: var(--gold);
            font-size: 15px;
        }

        .topbar-brand span {
            font-family: 'Playfair Display', serif;
            font-size: 1.05rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .topbar-nav {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .topbar-nav a {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            border-radius: 2px;
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 400;
            letter-spacing: 0.01em;
            transition: color 0.2s, background 0.2s;
        }

        .topbar-nav a:hover { color: #fff; background: rgba(255,255,255,0.08); }
        .topbar-nav a.active { color: var(--gold); }

        .topbar-nav a i { font-size: 13px; }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 18px;
            color: rgba(255,255,255,0.5);
            font-size: 0.78rem;
        }

        #currentTime { color: rgba(255,255,255,0.8); font-variant-numeric: tabular-nums; }

        /* ── Page shell ──────────────────────────────────── */
        .page {
            margin-top: var(--topbar-h);
            padding: 32px 32px 56px;
            max-width: 1300px;
            margin-left: auto;
            margin-right: auto;
        }

        /* ── Alerts ──────────────────────────────────────── */
        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 13px 18px;
            border-left: 3px solid;
            margin-bottom: 20px;
            font-size: 0.88rem;
        }

        .alert-success { background: var(--green-dim); border-color: var(--green); color: var(--green); }
        .alert-danger  { background: var(--red-dim);   border-color: var(--red);   color: var(--red); }

        .alert-close {
            margin-left: auto;
            background: none;
            border: none;
            cursor: pointer;
            color: inherit;
            opacity: 0.6;
            font-size: 16px;
            padding: 0;
        }

        /* ── Section heading ─────────────────────────────── */
        .section-head {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 32px 0 16px;
        }

        .section-head h3 {
            font-family: 'Playfair Display', serif;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--ink);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            white-space: nowrap;
        }

        .section-rule { flex: 1; border: none; border-top: 1px solid var(--rule); }

        .count-pill {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            padding: 2px 9px;
            background: var(--ink);
            color: #fff;
            border-radius: 20px;
        }

        .count-pill.zero { background: var(--rule); color: var(--ink-light); }

        /* ── Orders grid ─────────────────────────────────── */
        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 18px;
        }

        /* ── Order card ──────────────────────────────────── */
        .order-card {
            background: var(--paper);
            border: 1px solid var(--rule);
            border-top: 3px solid var(--rule);
            display: flex;
            flex-direction: column;
        }

        .order-card.pending   { border-top-color: var(--amber); }
        .order-card.confirmed { border-top-color: var(--blue); }
        .order-card.preparing { border-top-color: var(--gold); }
        .order-card.ready     { border-top-color: var(--green); }
        .order-card.served    { border-top-color: var(--rule); opacity: 0.75; }

        .card-head {
            padding: 14px 18px 12px;
            border-bottom: 1px solid var(--rule-light);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        .card-head-left {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .order-num {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 600;
            color: var(--ink);
        }

        .tag {
            font-size: 0.62rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 2px;
        }

        .tag-dine   { background: var(--blue-dim);  color: var(--blue); }
        .tag-take   { background: var(--green-dim); color: var(--green); }
        .tag-items  { background: var(--cream); color: var(--ink-light); border: 1px solid var(--rule); }

        .order-time {
            font-size: 0.75rem;
            color: var(--ink-light);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* ── Card body ───────────────────────────────────── */
        .card-body {
            padding: 14px 18px;
            flex: 1;
        }

        .customer-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }

        .customer-name {
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--ink);
        }

        .customer-meta {
            font-size: 0.78rem;
            color: var(--ink-light);
            margin-top: 2px;
        }

        .pmt-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.06em;
            padding: 3px 8px;
            border-radius: 2px;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .pmt-mpesa   { background: rgba(75,181,67,0.12); color: #1a6617; border: 1px solid rgba(75,181,67,0.3); }
        .pmt-cash    { background: var(--green-dim); color: var(--green); border: 1px solid rgba(30,92,52,0.25); }
        .pmt-pending { background: var(--amber-dim); color: var(--amber); border: 1px solid rgba(139,92,16,0.25); }

        .info-strip {
            font-size: 0.78rem;
            padding: 6px 10px;
            margin-bottom: 8px;
            border-left: 2px solid;
            background: var(--cream);
            color: var(--ink-mid);
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .info-strip.table-strip   { border-color: var(--blue); }
        .info-strip.phone-strip   { border-color: var(--gold); font-family: monospace; font-size: 0.82rem; }
        .info-strip.receipt-strip { border-color: #4bb543; }

        .pay-tag {
            font-size: 0.62rem;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 1px 6px;
            border-radius: 2px;
        }

        .pay-paid    { background: var(--green-dim); color: var(--green); }
        .pay-pending { background: var(--amber-dim); color: var(--amber); }
        .pay-failed  { background: var(--red-dim);   color: var(--red); }

        /* ── Items list ──────────────────────────────────── */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            margin-bottom: 10px;
        }

        .items-table thead th {
            font-size: 0.6rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--ink-light);
            font-weight: 500;
            border-bottom: 1px solid var(--rule);
            padding: 4px 6px;
            text-align: left;
        }

        .items-table thead th:last-child { text-align: right; }

        .items-table tbody td {
            padding: 7px 6px;
            border-bottom: 1px solid var(--rule-light);
            color: var(--ink-mid);
            vertical-align: middle;
        }

        .items-table tbody tr:last-child td { border-bottom: none; }

        .qty-pill {
            display: inline-block;
            background: var(--ink);
            color: #fff;
            font-size: 0.65rem;
            font-weight: 600;
            padding: 1px 7px;
            border-radius: 20px;
        }

        .subtotal-col { text-align: right; font-weight: 500; color: var(--green); }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0 0;
            border-top: 1px solid var(--rule);
            font-size: 0.9rem;
        }

        .total-label { color: var(--ink-light); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.1em; }
        .total-value { font-family: 'Playfair Display', serif; font-size: 1.1rem; font-weight: 700; color: var(--ink); }

        /* ── Card footer / actions ───────────────────────── */
        .card-foot {
            padding: 12px 18px;
            border-top: 1px solid var(--rule-light);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .btn-row {
            display: flex;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            font-family: 'Source Sans 3', sans-serif;
            font-size: 0.8rem;
            font-weight: 500;
            letter-spacing: 0.04em;
            border: 1px solid transparent;
            border-radius: 2px;
            cursor: pointer;
            transition: background 0.15s, color 0.15s, opacity 0.15s;
            text-decoration: none;
            flex: 1;
        }

        .btn:disabled { opacity: 0.5; cursor: not-allowed; }

        .btn-primary  { background: var(--ink); color: #fff; border-color: var(--ink); }
        .btn-primary:hover { background: var(--ink-mid); }

        .btn-success  { background: var(--green); color: #fff; border-color: var(--green); }
        .btn-success:hover { opacity: 0.88; }

        .btn-danger   { background: var(--red); color: #fff; border-color: var(--red); }
        .btn-danger:hover { opacity: 0.88; }

        .btn-info     { background: var(--blue); color: #fff; border-color: var(--blue); }
        .btn-info:hover { opacity: 0.88; }

        .btn-gold     { background: var(--gold); color: #fff; border-color: var(--gold); }
        .btn-gold:hover { opacity: 0.88; }

        .btn-outline  { background: transparent; color: var(--ink-mid); border-color: var(--rule); }
        .btn-outline:hover { background: var(--cream); }

        /* ── Empty state ─────────────────────────────────── */
        .empty-card {
            background: var(--paper);
            border: 1px dashed var(--rule);
            padding: 30px;
            text-align: center;
            color: var(--ink-light);
            font-size: 0.85rem;
            font-style: italic;
        }

        .empty-card i { font-size: 1.6rem; display: block; margin-bottom: 8px; opacity: 0.4; }

        /* ── Recently served mini-cards ──────────────────── */
        .served-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
        }

        .served-mini {
            background: var(--paper);
            border: 1px solid var(--rule-light);
            padding: 10px 14px;
            font-size: 0.78rem;
            color: var(--ink-light);
        }

        .served-mini strong { color: var(--ink-mid); }

        /* ── Floating refresh ────────────────────────────── */
        .fab {
            position: fixed;
            bottom: 24px;
            right: 24px;
            width: 46px; height: 46px;
            background: var(--ink);
            border: 2px solid var(--gold);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: var(--gold);
            font-size: 18px;
            cursor: pointer;
            transition: transform 0.35s;
            z-index: 300;
            box-shadow: 0 4px 14px rgba(0,0,0,0.25);
        }
        .fab:hover { transform: rotate(180deg); }

        /* ── Modal ───────────────────────────────────────── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(26,26,24,0.55);
            z-index: 400;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.open { display: flex; }

        .modal-box {
            background: var(--paper);
            border: 1px solid var(--rule);
            border-top: 3px solid var(--gold);
            width: 100%;
            max-width: 420px;
            padding: 28px;
        }

        .modal-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 0.7rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--ink-light);
            margin-bottom: 6px;
        }

        .form-select {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid var(--rule);
            background: var(--cream);
            font-family: 'Source Sans 3', sans-serif;
            font-size: 0.85rem;
            color: var(--ink);
            border-radius: 2px;
            margin-bottom: 20px;
            appearance: none;
        }

        .form-select:focus { outline: none; border-color: var(--gold); }

        .modal-actions { display: flex; gap: 10px; }

        /* ── Spinner ─────────────────────────────────────── */
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner {
            display: inline-block;
            width: 12px; height: 12px;
            border: 2px solid rgba(255,255,255,0.4);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @media (max-width: 700px) {
            .page { padding: 20px 16px 60px; }
            .topbar { padding: 0 16px; }
            .topbar-nav { display: none; }
            .orders-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- ══════════════════════ TOPBAR ════════════════════════ -->
<header class="topbar">
    <a class="topbar-brand" href="../index.php">
        <div class="crest"><i class="bi bi-shield-fill-check"></i></div>
        <span>Dining Forge</span>
    </a>

    <nav class="topbar-nav">
        <a href="orders.php" class="active"><i class="bi bi-list-task"></i> Orders</a>
        <a href="tables.php"><i class="bi bi-grid"></i> Tables</a>
        <a href="billing.php"><i class="bi bi-receipt"></i> Billing</a>
        <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
    </nav>

    <div class="topbar-right">
        <i class="bi bi-clock" style="font-size:13px;"></i>
        <span id="currentTime">--:--:--</span>
    </div>
</header>

<!-- ══════════════════════ PAGE ══════════════════════════ -->
<main class="page">

    <?php if ($message): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle"></i>
        <?php echo htmlspecialchars($message); ?>
        <button class="alert-close" onclick="this.parentElement.remove()"><i class="bi bi-x"></i></button>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i>
        <?php echo htmlspecialchars($error); ?>
        <button class="alert-close" onclick="this.parentElement.remove()"><i class="bi bi-x"></i></button>
    </div>
    <?php endif; ?>

    <?php
    // ── Macro: render a set of order cards ──────────────────────────────────
    // We'll use a helper function so each section is DRY
    function renderOrders($orders, $db, $section) {
        if ($orders->num_rows === 0) {
            echo '<div class="empty-card"><i class="bi bi-inbox"></i>No orders in this stage.</div>';
            return;
        }

        echo '<div class="orders-grid">';

        while ($order = $orders->fetch_assoc()) {
            $pm = $order['payment_method'] ?? 'pending';
            $ps = $order['payment_status'] ?? 'pending';
            $ot = $order['order_type']     ?? 'dine_in';
            $guests = $order['guests']    ?? 0;

            [$pLabel, $pIcon, $pClass] = paymentInfo($pm);

            // Items
            $stmt = $db->prepare("SELECT oi.*, mi.name FROM order_items oi JOIN menu_items mi ON oi.menu_item_id = mi.id WHERE oi.order_id = ? ORDER BY oi.id ASC");
            $stmt->bind_param("i", $order['id']);
            $stmt->execute();
            $items_res = $stmt->get_result();
            $items_arr = [];
            $total_qty = 0;
            while ($it = $items_res->fetch_assoc()) {
                $items_arr[] = $it;
                $total_qty += $it['quantity'];
            }

            $statusClass = $section;
            ?>
            <div class="order-card <?php echo $statusClass; ?>">

                <!-- Head -->
                <div class="card-head">
                    <div class="card-head-left">
                        <span class="order-num">#<?php echo htmlspecialchars($order['order_number']); ?></span>
                        <?php if ($ot === 'takeaway'): ?>
                            <span class="tag tag-take"><i class="bi bi-bag" style="font-size:10px;"></i> Takeaway</span>
                        <?php else: ?>
                            <span class="tag tag-dine"><i class="bi bi-grid" style="font-size:10px;"></i> Dine In</span>
                        <?php endif; ?>
                        <span class="tag tag-items"><?php echo $total_qty; ?> items</span>
                    </div>
                    <div class="order-time">
                        <i class="bi bi-clock" style="font-size:11px;"></i>
                        <?php echo date('h:i A', strtotime($order['created_at'])); ?>
                    </div>
                </div>

                <!-- Body -->
                <div class="card-body">
                    <!-- Customer row -->
                    <div class="customer-row">
                        <div>
                            <div class="customer-name"><?php echo htmlspecialchars($order['customer_name'] ?? 'Walk-in Customer'); ?></div>
                        </div>
                        <span class="pmt-badge <?php echo $pClass; ?>">
                            <i class="bi <?php echo $pIcon; ?>"></i><?php echo $pLabel; ?>
                        </span>
                    </div>

                    <!-- Table -->
                    <?php if ($ot === 'dine_in' && !empty($order['table_number'])): ?>
                    <div class="info-strip table-strip">
                        <i class="bi bi-grid"></i>
                        <strong>Table <?php echo htmlspecialchars($order['table_number']); ?></strong>
                        <?php if ($guests): ?>&nbsp;&mdash;&nbsp;<?php echo $guests; ?> guests<?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Phone -->
                    <?php if (!empty($order['customer_phone'])): ?>
                    <div class="info-strip phone-strip">
                        <i class="bi bi-phone"></i>
                        <?php echo htmlspecialchars($order['customer_phone']); ?>
                    </div>
                    <?php endif; ?>

                    <!-- M-Pesa receipt -->
                    <?php if (!empty($order['mpesa_transaction_id'])): ?>
                    <div class="info-strip receipt-strip">
                        <i class="bi bi-receipt" style="color:#4bb543;"></i>
                        Receipt: <?php echo htmlspecialchars($order['mpesa_transaction_id']); ?>
                    </div>
                    <?php endif; ?>

                    <!-- Items — show only in pending/confirmed where waiters need the detail -->
                    <?php if (in_array($section, ['pending', 'confirmed'])): ?>
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th style="text-align:center;">Qty</th>
                                <th style="text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items_arr as $it): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($it['name']); ?></td>
                                <td style="text-align:center;"><span class="qty-pill">×<?php echo $it['quantity']; ?></span></td>
                                <td class="subtotal-col">KES <?php echo number_format($it['price'] * $it['quantity'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                    <!-- Total -->
                    <div class="total-row">
                        <span class="total-label">Total</span>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span class="total-value">KES <?php echo number_format($order['total'], 2); ?></span>
                            <span class="pay-tag pay-<?php echo $ps; ?>"><?php echo ucfirst($ps); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Footer / actions -->
                <div class="card-foot">

                    <?php if ($pm === 'mpesa' && $ps === 'pending' && !empty($order['customer_phone'])): ?>
                    <button class="btn btn-gold" onclick="initiateMpesa(<?php echo $order['id']; ?>, '<?php echo htmlspecialchars($order['customer_phone']); ?>', <?php echo $order['total']; ?>, this)">
                        <i class="bi bi-phone"></i> Send STK Push
                    </button>
                    <?php endif; ?>

                    <?php if ($pm === 'cash' && $ps === 'pending'): ?>
                    <button class="btn btn-success" onclick="processCash(<?php echo $order['id']; ?>, this)">
                        <i class="bi bi-cash"></i> Mark Paid (Cash)
                    </button>
                    <?php endif; ?>

                    <div class="btn-row">
                        <?php if ($section === 'pending'): ?>
                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="action" value="confirm_order">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Confirm this order?')">
                                    <i class="bi bi-check-circle"></i> Confirm
                                </button>
                            </form>
                            <button class="btn btn-danger" onclick="openCancel(<?php echo $order['id']; ?>)">
                                <i class="bi bi-x-circle"></i> Cancel
                            </button>

                        <?php elseif ($section === 'confirmed'): ?>
                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="action" value="start_preparing">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-gear"></i> Start Preparing
                                </button>
                            </form>
                            <button class="btn btn-danger" style="flex:0 0 auto;padding:8px 12px;" onclick="openCancel(<?php echo $order['id']; ?>)">
                                <i class="bi bi-x-circle"></i>
                            </button>

                        <?php elseif ($section === 'preparing'): ?>
                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="action" value="mark_ready">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-all"></i> Mark Ready
                                </button>
                            </form>

                        <?php elseif ($section === 'ready'): ?>
                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="action" value="mark_served">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="btn btn-info">
                                    <i class="bi bi-emoji-smile"></i> Mark Served
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
            <?php
        } // end while

        echo '</div>'; // orders-grid
    }
    ?>

    <!-- ── Pending ──────────────────────────────────────── -->
    <div class="section-head">
        <h3><i class="bi bi-hourglass-split" style="margin-right:6px;font-size:14px;"></i>Pending</h3>
        <hr class="section-rule">
        <span class="count-pill <?php echo $pending_orders->num_rows === 0 ? 'zero' : ''; ?>">
            <?php echo $pending_orders->num_rows; ?>
        </span>
    </div>
    <?php renderOrders($pending_orders, $db, 'pending'); ?>

    <!-- ── Confirmed ─────────────────────────────────────── -->
    <div class="section-head">
        <h3><i class="bi bi-check-circle" style="margin-right:6px;font-size:14px;"></i>Confirmed</h3>
        <hr class="section-rule">
        <span class="count-pill <?php echo $confirmed_orders->num_rows === 0 ? 'zero' : ''; ?>">
            <?php echo $confirmed_orders->num_rows; ?>
        </span>
    </div>
    <?php renderOrders($confirmed_orders, $db, 'confirmed'); ?>

    <!-- ── Preparing ─────────────────────────────────────── -->
    <div class="section-head">
        <h3><i class="bi bi-gear" style="margin-right:6px;font-size:14px;"></i>Preparing</h3>
        <hr class="section-rule">
        <span class="count-pill <?php echo $preparing_orders->num_rows === 0 ? 'zero' : ''; ?>">
            <?php echo $preparing_orders->num_rows; ?>
        </span>
    </div>
    <?php renderOrders($preparing_orders, $db, 'preparing'); ?>

    <!-- ── Ready ──────────────────────────────────────────── -->
    <div class="section-head">
        <h3><i class="bi bi-check-all" style="margin-right:6px;font-size:14px;"></i>Ready to Serve</h3>
        <hr class="section-rule">
        <span class="count-pill <?php echo $ready_orders->num_rows === 0 ? 'zero' : ''; ?>">
            <?php echo $ready_orders->num_rows; ?>
        </span>
    </div>
    <?php renderOrders($ready_orders, $db, 'ready'); ?>

    <!-- ── Recently Served ────────────────────────────────── -->
    <div class="section-head">
        <h3><i class="bi bi-clock-history" style="margin-right:6px;font-size:14px;"></i>Recently Served</h3>
        <hr class="section-rule">
    </div>

    <?php if ($served_orders->num_rows > 0): ?>
    <div class="served-grid">
        <?php while ($o = $served_orders->fetch_assoc()): ?>
        <div class="served-mini">
            <strong>#<?php echo htmlspecialchars($o['order_number']); ?></strong>
            &nbsp;&mdash;&nbsp;<?php echo date('h:i A', strtotime($o['updated_at'] ?? $o['created_at'])); ?>
            <?php if (!empty($o['mpesa_transaction_id'])): ?>
            <br><span style="color:#4bb543;font-size:0.72rem;"><?php echo htmlspecialchars($o['mpesa_transaction_id']); ?></span>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
        <div class="empty-card"><i class="bi bi-clock-history"></i>No orders served yet today.</div>
    <?php endif; ?>

</main>

<!-- ══════════════════════ CANCEL MODAL ══════════════════ -->
<div class="modal-overlay" id="cancelModal">
    <div class="modal-box">
        <div class="modal-title">Cancel Order</div>
        <form method="POST">
            <input type="hidden" name="action" value="cancel_order">
            <input type="hidden" name="order_id" id="cancelOrderId">

            <label class="form-label" for="cancelReason">Reason for cancellation</label>
            <select name="reason" id="cancelReason" class="form-select" required>
                <option value="Customer request">Customer request</option>
                <option value="Out of stock">Out of stock</option>
                <option value="Duplicate order">Duplicate order</option>
                <option value="Payment issue">Payment issue</option>
                <option value="Other">Other</option>
            </select>

            <div class="modal-actions">
                <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
                <button type="button" class="btn btn-outline" onclick="closeCancel()">Dismiss</button>
            </div>
        </form>
    </div>
</div>

<!-- FAB refresh -->
<div class="fab" onclick="location.reload()" title="Refresh">
    <i class="bi bi-arrow-repeat"></i>
</div>

<script>
    // Clock
    (function tick() {
        document.getElementById('currentTime').textContent = new Date().toLocaleTimeString('en-GB');
        setTimeout(tick, 1000);
    })();

    // Cancel modal
    function openCancel(id) {
        document.getElementById('cancelOrderId').value = id;
        document.getElementById('cancelModal').classList.add('open');
    }
    function closeCancel() {
        document.getElementById('cancelModal').classList.remove('open');
    }
    document.getElementById('cancelModal').addEventListener('click', function(e) {
        if (e.target === this) closeCancel();
    });

    // Auto-refresh every 30s
    setTimeout(() => location.reload(), 30000);

    // New order polling
    let lastCount = <?php echo $pending_orders->num_rows; ?>;
    setInterval(() => {
        fetch('check_new_orders.php')
            .then(r => r.json())
            .then(data => {
                if (data.new_orders > lastCount) {
                    new Audio('../assets/sounds/notification.mp3').play().catch(() => {});
                    if (Notification.permission === 'granted') {
                        new Notification('New Order', { body: 'A new order is waiting.' });
                    }
                }
                lastCount = data.new_orders;
            });
    }, 10000);

    if (Notification.permission === 'default') Notification.requestPermission();

    // Cash payment
    function processCash(orderId, btn) {
        if (!confirm('Confirm cash payment for this order?')) return;
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Processing…';
        fetch('process_cash_payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: orderId })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) { location.reload(); }
            else { alert('Error: ' + (res.error || 'Unknown error')); btn.disabled = false; btn.innerHTML = orig; }
        })
        .catch(() => { alert('Network error. Please try again.'); btn.disabled = false; btn.innerHTML = orig; });
    }

    // M-Pesa STK
    function initiateMpesa(orderId, phone, amount, btn) {
        if (!confirm('Send STK push to ' + phone + ' for KES ' + amount + '?')) return;
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Sending…';
        fetch('process_waiter_mpesa.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: orderId, phone: phone, amount: amount })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) { alert('STK Push sent. Ask the customer to check their phone and enter PIN.'); location.reload(); }
            else { alert('Error: ' + res.error); btn.disabled = false; btn.innerHTML = orig; }
        })
        .catch(() => { alert('Network error.'); btn.disabled = false; btn.innerHTML = orig; });
    }
</script>
</body>
</html>