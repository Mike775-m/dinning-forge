<?php
require_once '../includes/session.php';
$session->requireRole(['manager', 'admin']);

$db = Database::getInstance();

$today = date('Y-m-d');
$stats = [];

$stmt = $db->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total FROM orders WHERE DATE(created_at) = ? AND status != 'cancelled'");
$stmt->bind_param("s", $today);
$stmt->execute();
$stats['today'] = $stmt->get_result()->fetch_assoc();

$stmt = $db->prepare("SELECT COUNT(*) as count FROM tables WHERE status = 'occupied'");
$stmt->execute();
$stats['occupied_tables'] = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $db->prepare("SELECT COUNT(*) as count FROM tables");
$stmt->execute();
$stats['total_tables'] = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $db->prepare("SELECT COUNT(*) as count FROM reservations WHERE reservation_date >= ? AND status = 'pending'");
$stmt->bind_param("s", $today);
$stmt->execute();
$stats['pending_reservations'] = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $db->prepare("SELECT mi.*, sa.threshold FROM menu_items mi JOIN stock_alerts sa ON mi.id = sa.menu_item_id WHERE mi.stock_quantity <= sa.threshold");
$stmt->execute();
$lowStock = $stmt->get_result();

$recentOrders = $db->query("SELECT o.*, u.full_name as customer_name FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");

$reservations = $db->prepare("SELECT r.*, t.table_number, u.full_name FROM reservations r JOIN tables t ON r.table_id = t.id JOIN users u ON r.user_id = u.id WHERE DATE(r.reservation_date) = ? ORDER BY r.reservation_time");
$reservations->bind_param("s", $today);
$reservations->execute();
$todayReservations = $reservations->get_result();

// Yesterday comparison
$yesterday = date('Y-m-d', strtotime('-1 day'));
$stmt2 = $db->prepare("SELECT COALESCE(SUM(total), 0) as total FROM orders WHERE DATE(created_at) = ? AND status != 'cancelled'");
$stmt2->bind_param("s", $yesterday);
$stmt2->execute();
$yesterdayTotal = $stmt2->get_result()->fetch_assoc()['total'];
$todayTotal = $stats['today']['total'] ?? 0;
$revChange = $yesterdayTotal > 0 ? round((($todayTotal - $yesterdayTotal) / $yesterdayTotal) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Dining Forge</title>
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
            --sidebar-w: 240px;
        }

        html { scroll-behavior: smooth; }

        body {
            background: var(--ink);
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            font-weight: 300;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.03'/%3E%3C/svg%3E");
            pointer-events: none;
            z-index: 0;
        }

        /* ── SIDEBAR ── */
        .sidebar {
            position: fixed;
            top: 0; left: 0; bottom: 0;
            width: var(--sidebar-w);
            background: var(--ink-mid);
            border-right: 1px solid var(--ink-border);
            display: flex;
            flex-direction: column;
            z-index: 50;
            padding: 0;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 1.6rem 1.4rem;
            border-bottom: 1px solid var(--ink-border);
            text-decoration: none;
        }

        .brand-icon {
            width: 34px;
            height: 34px;
            border: 1px solid rgba(201,169,110,0.35);
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .brand-icon svg { width: 16px; height: 16px; color: var(--gold); }

        .brand-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.15rem;
            font-weight: 400;
            letter-spacing: 0.08em;
            color: var(--gold);
        }

        .sidebar-nav {
            flex: 1;
            padding: 1.2rem 0.8rem;
            display: flex;
            flex-direction: column;
            gap: 2px;
            overflow-y: auto;
        }

        .nav-section {
            font-size: 0.6rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 0.8rem 0.6rem 0.4rem;
            margin-top: 0.4rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 9px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 0.82rem;
            font-weight: 400;
            transition: all 0.18s;
            position: relative;
        }

        .nav-link svg { width: 16px; height: 16px; flex-shrink: 0; }

        .nav-link:hover {
            background: var(--ink-soft);
            color: var(--text-secondary);
        }

        .nav-link.active {
            background: rgba(201,169,110,0.1);
            color: var(--gold);
            border: 1px solid rgba(201,169,110,0.15);
        }

        .nav-link .badge-count {
            margin-left: auto;
            background: rgba(224,85,85,0.15);
            color: var(--red);
            border: 1px solid rgba(224,85,85,0.2);
            font-size: 0.62rem;
            font-weight: 500;
            padding: 1px 7px;
            border-radius: 100px;
        }

        .sidebar-bottom {
            padding: 0.8rem;
            border-top: 1px solid var(--ink-border);
        }

        .sidebar-bottom .nav-link { color: var(--text-muted); }

        /* ── MAIN ── */
        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

        /* ── TOPBAR ── */
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            height: 64px;
            background: rgba(13,12,10,0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--ink-border);
            position: sticky;
            top: 0;
            z-index: 40;
        }

        .topbar-left {
            display: flex;
            flex-direction: column;
        }

        .topbar-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.3rem;
            font-weight: 400;
            color: var(--text-primary);
            line-height: 1;
        }

        .topbar-date {
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .topbar-pill {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 6px 14px;
            border-radius: 100px;
            border: 1px solid var(--ink-border);
            background: var(--ink-soft);
            font-size: 0.76rem;
            color: var(--text-secondary);
        }

        .topbar-pill svg { width: 13px; height: 13px; }

        .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--green);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(76,175,130,0.4); }
            50%       { box-shadow: 0 0 0 5px rgba(76,175,130,0); }
        }

        /* ── PAGE CONTENT ── */
        .content {
            padding: 2rem;
            flex: 1;
        }

        /* ── STAT CARDS ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 14px;
            padding: 1.4rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 12px;
            position: relative;
            overflow: hidden;
            transition: border-color 0.2s, transform 0.2s;
            animation: fadeUp 0.4s ease both;
        }

        .stat-card:hover {
            border-color: rgba(201,169,110,0.2);
            transform: translateY(-2px);
        }

        .stat-card::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 2px;
        }

        .stat-card.c-gold::after   { background: var(--gold); }
        .stat-card.c-green::after  { background: var(--green); }
        .stat-card.c-blue::after   { background: var(--blue); }
        .stat-card.c-red::after    { background: var(--red); }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid var(--ink-border);
            background: var(--ink-soft);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon svg { width: 17px; height: 17px; }
        .stat-icon.g-gold svg   { color: var(--gold); }
        .stat-icon.g-green svg  { color: var(--green); }
        .stat-icon.g-blue svg   { color: var(--blue); }
        .stat-icon.g-red svg    { color: var(--red); }

        .stat-change {
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 100px;
            font-weight: 500;
        }

        .stat-change.up   { background: rgba(76,175,130,0.1);  color: var(--green); }
        .stat-change.down { background: rgba(224,85,85,0.1);   color: var(--red); }
        .stat-change.neu  { background: rgba(160,152,128,0.1); color: var(--text-muted); }

        .stat-value {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem;
            font-weight: 300;
            color: var(--text-primary);
            line-height: 1;
        }

        .stat-label {
            font-size: 0.7rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .stat-sub {
            font-size: 0.76rem;
            color: var(--text-secondary);
        }

        /* ── PANELS ── */
        .panels-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 2rem;
        }

        .panel {
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 14px;
            overflow: hidden;
            animation: fadeUp 0.45s ease both;
        }

        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.1rem 1.4rem;
            border-bottom: 1px solid var(--ink-border);
        }

        .panel-title {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--text-primary);
        }

        .panel-title svg { width: 15px; height: 15px; color: var(--gold); }

        .panel-badge {
            font-size: 0.68rem;
            padding: 3px 10px;
            border-radius: 100px;
            border: 1px solid var(--ink-border);
            background: var(--ink-soft);
            color: var(--text-muted);
        }

        .panel-body { padding: 0; }

        /* ── ORDER ROWS ── */
        .order-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 13px 1.4rem;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            transition: background 0.15s;
        }

        .order-row:last-child { border-bottom: none; }
        .order-row:hover { background: rgba(255,255,255,0.02); }

        .order-info { flex: 1; }

        .order-num {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--text-primary);
        }

        .order-meta {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .order-meta svg { width: 11px; height: 11px; }

        .order-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
        }

        .order-amount {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1rem;
            color: var(--text-primary);
        }

        /* ── STATUS BADGES ── */
        .s-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 100px;
            font-size: 0.66rem;
            font-weight: 500;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .s-badge .dot { width: 5px; height: 5px; border-radius: 50%; }

        .sb-pending   { background: rgba(232,168,56,0.1);  color: var(--amber); border: 1px solid rgba(232,168,56,0.2); }
        .sb-preparing { background: rgba(74,144,217,0.1);  color: var(--blue);  border: 1px solid rgba(74,144,217,0.2); }
        .sb-ready     { background: rgba(76,175,130,0.1);  color: var(--green); border: 1px solid rgba(76,175,130,0.2); }
        .sb-completed { background: rgba(76,175,130,0.1);  color: var(--green); border: 1px solid rgba(76,175,130,0.2); }
        .sb-served    { background: rgba(76,175,130,0.1);  color: var(--green); border: 1px solid rgba(76,175,130,0.2); }
        .sb-cancelled { background: rgba(224,85,85,0.1);   color: var(--red);   border: 1px solid rgba(224,85,85,0.2); }
        .sb-paid      { background: rgba(76,175,130,0.1);  color: var(--green); border: 1px solid rgba(76,175,130,0.2); }
        .sb-deposit   { background: rgba(74,144,217,0.1);  color: var(--blue);  border: 1px solid rgba(74,144,217,0.2); }

        .dot-pending   { background: var(--amber); animation: blink 1.5s infinite; }
        .dot-preparing { background: var(--blue);  animation: blink 1.2s infinite; }
        .dot-ready     { background: var(--green); }
        .dot-completed { background: var(--green); }
        .dot-served    { background: var(--green); }
        .dot-cancelled { background: var(--red); }
        .dot-paid      { background: var(--green); }
        .dot-deposit   { background: var(--blue); }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.3; }
        }

        /* ── RESERVATION ROWS ── */
        .res-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            padding: 13px 1.4rem;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            transition: background 0.15s;
        }

        .res-row:last-child { border-bottom: none; }
        .res-row:hover { background: rgba(255,255,255,0.02); }

        .res-name {
            font-size: 0.84rem;
            font-weight: 500;
            color: var(--text-primary);
        }

        .res-details {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 3px;
        }

        .res-detail {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .res-detail svg { width: 11px; height: 11px; }

        /* ── STOCK ALERT PANEL ── */
        .stock-panel {
            background: var(--ink-mid);
            border: 1px solid rgba(232,168,56,0.2);
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 2rem;
            animation: fadeUp 0.5s ease both;
        }

        .stock-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.4rem;
            background: rgba(232,168,56,0.05);
            border-bottom: 1px solid rgba(232,168,56,0.15);
        }

        .stock-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--amber);
        }

        .stock-title svg { width: 15px; height: 15px; }

        .stock-table {
            width: 100%;
            border-collapse: collapse;
        }

        .stock-table th {
            padding: 10px 1.4rem;
            font-size: 0.66rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--text-muted);
            text-align: left;
            font-weight: 400;
            border-bottom: 1px solid var(--ink-border);
            background: var(--ink-soft);
        }

        .stock-table td {
            padding: 12px 1.4rem;
            font-size: 0.82rem;
            color: var(--text-secondary);
            border-bottom: 1px solid rgba(255,255,255,0.03);
            vertical-align: middle;
        }

        .stock-table tr:last-child td { border-bottom: none; }
        .stock-table tr:hover td { background: rgba(255,255,255,0.015); }

        .stock-bar-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stock-bar {
            flex: 1;
            height: 4px;
            background: var(--ink-border);
            border-radius: 2px;
            overflow: hidden;
        }

        .stock-bar-fill {
            height: 100%;
            background: var(--red);
            border-radius: 2px;
        }

        .stock-num { font-size: 0.78rem; color: var(--text-muted); min-width: 30px; }

        .btn-restock {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 7px;
            border: 1px solid var(--ink-border);
            background: var(--ink-soft);
            color: var(--text-secondary);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.74rem;
            font-weight: 400;
            cursor: pointer;
            transition: all 0.18s;
        }

        .btn-restock:hover {
            border-color: var(--gold-dim);
            color: var(--gold);
        }

        .btn-restock svg { width: 13px; height: 13px; }

        /* ── EMPTY STATE ── */
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem 2rem;
            color: var(--text-muted);
            gap: 10px;
        }

        .empty-state svg { width: 32px; height: 32px; opacity: 0.3; }
        .empty-state p { font-size: 0.82rem; }

        /* ── STAFF PANEL ── */
        .staff-panel {
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 2rem;
            animation: fadeUp 0.5s ease both;
        }

        .view-reports-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 18px;
            border-radius: 100px;
            border: 1px solid var(--ink-border);
            background: transparent;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.76rem;
            transition: all 0.18s;
        }

        .view-reports-btn:hover { border-color: var(--gold-dim); color: var(--gold); }
        .view-reports-btn svg { width: 14px; height: 14px; }

        /* ── ANIMATIONS ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .stats-grid .stat-card:nth-child(1) { animation-delay: 0.05s; }
        .stats-grid .stat-card:nth-child(2) { animation-delay: 0.10s; }
        .stats-grid .stat-card:nth-child(3) { animation-delay: 0.15s; }
        .stats-grid .stat-card:nth-child(4) { animation-delay: 0.20s; }
        .panels-grid .panel:nth-child(1) { animation-delay: 0.25s; }
        .panels-grid .panel:nth-child(2) { animation-delay: 0.30s; }

        /* ── RESPONSIVE ── */
        @media (max-width: 1100px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 800px) {
            .sidebar { display: none; }
            .main { margin-left: 0; }
            .panels-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .content { padding: 1rem; }
        }

        /* ── RESTOCK MODAL ── */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(6px);
            z-index: 200;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s;
        }

        .modal-overlay.open {
            opacity: 1;
            pointer-events: all;
        }

        .modal-box {
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 16px;
            padding: 2rem;
            width: 100%;
            max-width: 360px;
            transform: translateY(16px);
            transition: transform 0.2s;
        }

        .modal-overlay.open .modal-box { transform: translateY(0); }

        .modal-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.4rem;
            font-weight: 300;
            margin-bottom: 0.4rem;
        }

        .modal-sub { font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.5rem; }

        .modal-input {
            width: 100%;
            background: var(--ink-soft);
            border: 1px solid var(--ink-border);
            border-radius: 10px;
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            font-size: 1.1rem;
            padding: 12px 16px;
            outline: none;
            transition: border-color 0.2s;
            margin-bottom: 1.2rem;
        }

        .modal-input:focus { border-color: var(--gold); }

        .modal-actions { display: flex; gap: 10px; }

        .modal-btn {
            flex: 1;
            padding: 11px;
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.84rem;
            font-weight: 400;
            cursor: pointer;
            transition: all 0.18s;
        }

        .modal-btn.cancel {
            background: transparent;
            border: 1px solid var(--ink-border);
            color: var(--text-secondary);
        }

        .modal-btn.cancel:hover { border-color: var(--ink-border); background: var(--ink-soft); }

        .modal-btn.confirm {
            background: var(--gold);
            border: none;
            color: var(--ink);
            font-weight: 500;
        }

        .modal-btn.confirm:hover { box-shadow: 0 4px 16px rgba(201,169,110,0.25); }
    </style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<aside class="sidebar">
    <a href="../index.php" class="sidebar-brand">
        <div class="brand-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z" stroke-opacity="0.5"/>
                <path d="M8 12c0-2.21 1.79-4 4-4s4 1.79 4 4-1.79 4-4 4-4-1.79-4-4z"/>
            </svg>
        </div>
        <span class="brand-text">Dining Forge</span>
    </a>

    <nav class="sidebar-nav">
        <span class="nav-section">Overview</span>

        <a href="dashboard.php" class="nav-link active">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
            </svg>
            Dashboard
        </a>

        <span class="nav-section">Operations</span>

        <a href="menu.php" class="nav-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                <rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6m-6 4h4"/>
            </svg>
            Menu Management
        </a>

        <a href="stock.php" class="nav-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
            </svg>
            Stock Alerts
            <?php if ($lowStock->num_rows > 0): ?>
            <span class="badge-count"><?php echo $lowStock->num_rows; ?></span>
            <?php endif; ?>
        </a>

        <a href="reservations.php" class="nav-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
            </svg>
            Reservations
        </a>

        <span class="nav-section">Analytics</span>

        <a href="reports.php" class="nav-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
            </svg>
            Sales Reports
        </a>
    </nav>

    <div class="sidebar-bottom">
        <a href="../logout.php" class="nav-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            Sign out
        </a>
    </div>
</aside>

<!-- ── MAIN ── -->
<div class="main">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-title">Manager Dashboard</div>
            <div class="topbar-date"><?php echo date('l, F j, Y'); ?></div>
        </div>
        <div class="topbar-right">
            <div class="topbar-pill">
                <div class="live-dot"></div>
                Live
            </div>
            <div class="topbar-pill">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
                </svg>
                <?php echo date('g:i A'); ?>
            </div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

        <!-- STATS -->
        <div class="stats-grid">
            <!-- Today Revenue -->
            <div class="stat-card c-gold">
                <div class="stat-top">
                    <div class="stat-icon g-gold">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                        </svg>
                    </div>
                    <?php if ($revChange > 0): ?>
                    <span class="stat-change up">+<?php echo $revChange; ?>%</span>
                    <?php elseif ($revChange < 0): ?>
                    <span class="stat-change down"><?php echo $revChange; ?>%</span>
                    <?php else: ?>
                    <span class="stat-change neu">—</span>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="stat-value" style="font-size:1.7rem;">KES <?php echo number_format($stats['today']['total'] ?? 0); ?></div>
                    <div class="stat-label">Today's revenue</div>
                </div>
                <div class="stat-sub"><?php echo $stats['today']['count'] ?? 0; ?> orders placed today</div>
            </div>

            <!-- Occupied Tables -->
            <div class="stat-card c-green">
                <div class="stat-top">
                    <div class="stat-icon g-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="8" width="18" height="8" rx="2"/>
                            <path d="M7 8V6m10 2V6M7 16v2m10-2v2"/>
                        </svg>
                    </div>
                    <?php
                    $occ = $stats['occupied_tables'] ?? 0;
                    $total_t = $stats['total_tables'] ?? 1;
                    $occ_pct = round(($occ / $total_t) * 100);
                    ?>
                    <span class="stat-change <?php echo $occ_pct > 70 ? 'up' : 'neu'; ?>"><?php echo $occ_pct; ?>%</span>
                </div>
                <div>
                    <div class="stat-value"><?php echo $occ; ?><span style="font-size:1.2rem;color:var(--text-muted);">/<?php echo $total_t; ?></span></div>
                    <div class="stat-label">Occupied tables</div>
                </div>
                <div class="stat-sub"><?php echo $total_t - $occ; ?> tables available now</div>
            </div>

            <!-- Reservations -->
            <div class="stat-card c-blue">
                <div class="stat-top">
                    <div class="stat-icon g-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                    </div>
                    <span class="stat-change neu">today</span>
                </div>
                <div>
                    <div class="stat-value"><?php echo $stats['pending_reservations'] ?? 0; ?></div>
                    <div class="stat-label">Pending reservations</div>
                </div>
                <div class="stat-sub"><?php echo $todayReservations->num_rows; ?> reservations for today</div>
            </div>

            <!-- Low Stock -->
            <div class="stat-card c-red">
                <div class="stat-top">
                    <div class="stat-icon g-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </div>
                    <?php if ($lowStock->num_rows > 0): ?>
                    <span class="stat-change down">urgent</span>
                    <?php else: ?>
                    <span class="stat-change up">clear</span>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="stat-value"><?php echo $lowStock->num_rows; ?></div>
                    <div class="stat-label">Low stock items</div>
                </div>
                <div class="stat-sub">
                    <?php echo $lowStock->num_rows > 0 ? 'Items require restocking' : 'All stock levels normal'; ?>
                </div>
            </div>
        </div>

        <!-- STOCK ALERTS -->
        <?php
        // Re-run low stock query since we already iterated
        $stmt = $db->prepare("SELECT mi.*, sa.threshold FROM menu_items mi JOIN stock_alerts sa ON mi.id = sa.menu_item_id WHERE mi.stock_quantity <= sa.threshold");
        $stmt->execute();
        $lowStockItems = $stmt->get_result();

        if ($lowStockItems->num_rows > 0):
        ?>
        <div class="stock-panel">
            <div class="stock-head">
                <div class="stock-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    Stock Alerts — <?php echo $lowStockItems->num_rows; ?> item<?php echo $lowStockItems->num_rows != 1 ? 's' : ''; ?> need attention
                </div>
            </div>
            <table class="stock-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Stock level</th>
                        <th>Threshold</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($item = $lowStockItems->fetch_assoc()):
                        $pct = $item['threshold'] > 0 ? min(100, round(($item['stock_quantity'] / $item['threshold']) * 100)) : 0;
                    ?>
                    <tr>
                        <td style="color: var(--text-primary); font-weight: 400;"><?php echo htmlspecialchars($item['name']); ?></td>
                        <td>
                            <div class="stock-bar-wrap">
                                <div class="stock-bar">
                                    <div class="stock-bar-fill" style="width: <?php echo $pct; ?>%"></div>
                                </div>
                                <span class="stock-num"><?php echo $item['stock_quantity']; ?></span>
                            </div>
                        </td>
                        <td><?php echo $item['threshold']; ?></td>
                        <td><span class="s-badge sb-cancelled"><span class="dot dot-cancelled"></span>Low</span></td>
                        <td>
                            <button class="btn-restock" onclick="openRestock(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 5v14m-7-7h14"/>
                                </svg>
                                Restock
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- ORDERS + RESERVATIONS -->
        <div class="panels-grid">
            <!-- Recent Orders -->
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
                        </svg>
                        Recent Orders
                    </div>
                    <span class="panel-badge">Last 5</span>
                </div>
                <div class="panel-body">
                    <?php if ($recentOrders && $recentOrders->num_rows > 0): ?>
                        <?php while ($order = $recentOrders->fetch_assoc()):
                            $st = $order['status'];
                            $badge_class = "sb-$st";
                        ?>
                        <div class="order-row">
                            <div class="order-info">
                                <div class="order-num"><?php echo htmlspecialchars($order['order_number']); ?></div>
                                <div class="order-meta">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                                    </svg>
                                    <?php echo htmlspecialchars($order['customer_name'] ?? 'Walk-in'); ?>
                                    &nbsp;·&nbsp;
                                    <?php echo date('g:i A', strtotime($order['created_at'])); ?>
                                </div>
                            </div>
                            <div class="order-right">
                                <span class="s-badge <?php echo $badge_class; ?>">
                                    <span class="dot dot-<?php echo $st; ?>"></span>
                                    <?php echo ucfirst($st); ?>
                                </span>
                                <div class="order-amount">KES <?php echo number_format($order['total'], 2); ?></div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/>
                            </svg>
                            <p>No recent orders</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Today's Reservations -->
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        Today's Reservations
                    </div>
                    <span class="panel-badge"><?php echo $todayReservations->num_rows; ?> today</span>
                </div>
                <div class="panel-body">
                    <?php if ($todayReservations->num_rows > 0): ?>
                        <?php while ($res = $todayReservations->fetch_assoc()):
                            $ps = $res['payment_status'] ?? 'pending';
                        ?>
                        <div class="res-row">
                            <div>
                                <div class="res-name"><?php echo htmlspecialchars($res['full_name']); ?></div>
                                <div class="res-details">
                                    <span class="res-detail">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="8" width="18" height="8" rx="2"/><path d="M7 8V6m10 2V6"/>
                                        </svg>
                                        Table <?php echo $res['table_number']; ?>
                                    </span>
                                    <span class="res-detail">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
                                        </svg>
                                        <?php echo date('g:i A', strtotime($res['reservation_time'])); ?>
                                    </span>
                                    <span class="res-detail">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                                            <path d="M23 21v-2a4 4 0 0 0-3-3.87m-4-12a4 4 0 0 1 0 7.75"/>
                                        </svg>
                                        <?php echo $res['guests']; ?> guests
                                    </span>
                                </div>
                            </div>
                            <span class="s-badge sb-<?php echo $ps; ?>">
                                <span class="dot dot-<?php echo $ps; ?>"></span>
                                <?php echo ucfirst($ps); ?>
                            </span>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                            </svg>
                            <p>No reservations for today</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- STAFF PANEL -->
        <div class="staff-panel">
            <div class="panel-head">
                <div class="panel-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87m-4-12a4 4 0 0 1 0 7.75"/>
                    </svg>
                    Staff Activity
                </div>
                <a href="reports.php?tab=staff" class="view-reports-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                    View in reports
                </a>
            </div>
            <div class="empty-state" style="padding: 2.5rem;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                </svg>
                <p>No recent staff check-ins or activity logs</p>
            </div>
        </div>

    </div><!-- end .content -->
</div><!-- end .main -->

<!-- ── RESTOCK MODAL ── -->
<div class="modal-overlay" id="restockModal">
    <div class="modal-box">
        <div class="modal-title">Restock item</div>
        <div class="modal-sub" id="restockItemName">Enter new stock quantity</div>
        <input type="number" class="modal-input" id="restockQty" min="0" value="50" placeholder="Quantity">
        <div class="modal-actions">
            <button class="modal-btn cancel" onclick="closeRestock()">Cancel</button>
            <button class="modal-btn confirm" onclick="confirmRestock()">Confirm restock</button>
        </div>
    </div>
</div>

<script>
let activeItemId = null;

function openRestock(id, name) {
    activeItemId = id;
    document.getElementById('restockItemName').textContent = 'Set new stock for: ' + name;
    document.getElementById('restockQty').value = 50;
    document.getElementById('restockModal').classList.add('open');
    document.getElementById('restockQty').focus();
}

function closeRestock() {
    document.getElementById('restockModal').classList.remove('open');
    activeItemId = null;
}

function confirmRestock() {
    const qty = parseInt(document.getElementById('restockQty').value);
    if (isNaN(qty) || qty < 0) {
        document.getElementById('restockQty').style.borderColor = 'var(--red)';
        return;
    }
    fetch('update_stock.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'item_id=' + activeItemId + '&quantity=' + qty
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) { location.reload(); }
        else { alert('Error: ' + (data.message || 'Unknown error')); }
    })
    .catch(() => alert('Network error. Please try again.'));
}

document.getElementById('restockModal').addEventListener('click', function(e) {
    if (e.target === this) closeRestock();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeRestock();
    if (e.key === 'Enter' && activeItemId) confirmRestock();
});
</script>
</body>
</html>