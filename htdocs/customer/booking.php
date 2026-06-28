<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
$session->requireLogin();

$db = Database::getInstance();
$message = '';
$error = '';

$min_spend_per_person = 1000;
$commitment_fee_percentage = 40;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'];
    $time = $_POST['time'];
    $guests = $_POST['guests'];
    $special_requests = $_POST['special_requests'] ?? '';
    $occasion = $_POST['occasion'] ?? '';

    $actual_min_spend = $min_spend_per_person * $guests;
    $commitment_fee = $actual_min_spend * ($commitment_fee_percentage / 100);

    $availableTables = getAvailableTables($date, $time, $guests);

    if (empty($availableTables)) {
        $error = 'No tables available for the selected date and time. Please try another slot.';
    } else {
        $_SESSION['booking_data'] = [
            'date' => $date,
            'time' => $time,
            'guests' => $guests,
            'special_requests' => $special_requests,
            'occasion' => $occasion,
            'actual_min_spend' => $actual_min_spend,
            'commitment_fee' => $commitment_fee,
            'commitment_fee_percentage' => $commitment_fee_percentage,
            'table_id' => $availableTables[0]['id'],
            'table_number' => $availableTables[0]['table_number']
        ];
        header('Location: payment.php?type=booking');
        exit();
    }
}

$times = [];
for ($i = 11; $i <= 22; $i++) {
    $times[] = sprintf("%02d:00", $i);
    $times[] = sprintf("%02d:30", $i);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve a Table — Dining Forge</title>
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
            --ink-soft: #2C2B28;
            --ink-border: #3A3935;
            --text-primary: #F0EBE0;
            --text-secondary: #A09880;
            --text-muted: #5C5A54;
            --success: #4CAF82;
            --error: #E05555;
            --step-active: var(--gold);
            --step-done: var(--success);
            --step-idle: var(--ink-border);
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

        /* ── NOISE OVERLAY ── */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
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
            padding: 0 2.5rem;
            height: 64px;
            background: rgba(13, 12, 10, 0.85);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(201, 169, 110, 0.12);
        }

        .nav-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.4rem;
            font-weight: 400;
            letter-spacing: 0.08em;
            color: var(--gold);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-brand svg { width: 22px; height: 22px; }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
        }

        .nav-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 400;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            transition: color 0.2s;
        }

        .nav-links a:hover, .nav-links a.active { color: var(--gold); }

        /* ── PAGE LAYOUT ── */
        .page {
            position: relative;
            z-index: 1;
            padding-top: 64px;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 420px;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* ── LEFT PANEL ── */
        .panel-left {
            padding: 4rem 3rem 3rem 2rem;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }

        .eyebrow {
            font-size: 0.72rem;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--gold-dim);
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .eyebrow::after {
            content: '';
            display: block;
            width: 40px;
            height: 1px;
            background: var(--gold-dim);
        }

        .page-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.8rem, 5vw, 4.2rem);
            font-weight: 300;
            line-height: 1.1;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
        }

        .page-title em {
            font-style: italic;
            color: var(--gold);
        }

        .page-desc {
            font-size: 0.9rem;
            color: var(--text-secondary);
            max-width: 380px;
            line-height: 1.8;
            margin-bottom: 3rem;
        }

        /* ── STEP INDICATOR ── */
        .steps {
            display: flex;
            flex-direction: column;
            gap: 0;
            margin-bottom: 3rem;
        }

        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            position: relative;
        }

        .step-item:not(:last-child)::after {
            content: '';
            position: absolute;
            left: 15px;
            top: 36px;
            bottom: -8px;
            width: 1px;
            background: var(--ink-border);
            transition: background 0.4s;
        }

        .step-item.done:not(:last-child)::after { background: var(--success); }
        .step-item.active:not(:last-child)::after { background: var(--gold-dim); }

        .step-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid var(--ink-border);
            background: var(--ink-mid);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            font-weight: 500;
            color: var(--text-muted);
            flex-shrink: 0;
            transition: all 0.3s;
            margin-bottom: 24px;
        }

        .step-item.active .step-circle {
            border-color: var(--gold);
            background: rgba(201, 169, 110, 0.1);
            color: var(--gold);
            box-shadow: 0 0 0 4px rgba(201, 169, 110, 0.08);
        }

        .step-item.done .step-circle {
            border-color: var(--success);
            background: rgba(76, 175, 130, 0.1);
            color: var(--success);
        }

        .step-label {
            padding-top: 6px;
            padding-bottom: 20px;
        }

        .step-label strong {
            display: block;
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 2px;
        }

        .step-item:not(.active):not(.done) .step-label strong { color: var(--text-muted); }

        .step-label span {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        /* ── TABLE MAP ── */
        .table-map-section {
            margin-top: auto;
        }

        .section-label {
            font-size: 0.7rem;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }

        .table-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(56px, 1fr));
            gap: 8px;
        }

        .table-cell {
            aspect-ratio: 1;
            border-radius: 8px;
            border: 1px solid var(--ink-border);
            background: var(--ink-mid);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            cursor: default;
            transition: transform 0.2s;
        }

        .table-cell:hover { transform: scale(1.05); }

        .table-cell.available { border-color: rgba(76, 175, 130, 0.4); }
        .table-cell.occupied { border-color: rgba(224, 85, 85, 0.4); }
        .table-cell.reserved { border-color: rgba(201, 169, 110, 0.4); }

        .table-cell svg { width: 18px; height: 18px; }
        .table-cell .t-num { font-size: 0.62rem; font-weight: 500; color: var(--text-secondary); }
        .table-cell .t-cap { font-size: 0.55rem; color: var(--text-muted); }

        .table-legend {
            display: flex;
            gap: 1.2rem;
            margin-top: 12px;
        }

        .legend-dot {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.72rem;
            color: var(--text-muted);
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        /* ── RIGHT PANEL ── */
        .panel-right {
            border-left: 1px solid var(--ink-border);
            padding: 4rem 2.5rem 3rem;
            display: flex;
            flex-direction: column;
        }

        /* ── ERROR ALERT ── */
        .alert-error {
            background: rgba(224, 85, 85, 0.08);
            border: 1px solid rgba(224, 85, 85, 0.3);
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 0.84rem;
            color: #F08080;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        /* ── FORM ── */
        .form-section {
            margin-bottom: 2rem;
        }

        .form-section-title {
            font-size: 0.68rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: var(--gold-dim);
            margin-bottom: 1.2rem;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--ink-border);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group.full { grid-column: 1 / -1; }

        label {
            display: block;
            font-size: 0.74rem;
            font-weight: 400;
            letter-spacing: 0.06em;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: var(--text-muted);
            pointer-events: none;
        }

        input[type="date"],
        select,
        textarea {
            width: 100%;
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 10px;
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            font-weight: 300;
            font-size: 0.88rem;
            padding: 12px 14px 12px 40px;
            transition: border-color 0.2s, box-shadow 0.2s;
            appearance: none;
            -webkit-appearance: none;
            outline: none;
        }

        textarea {
            padding: 12px 14px;
            resize: none;
            min-height: 80px;
            line-height: 1.6;
        }

        input[type="date"]:focus,
        select:focus,
        textarea:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(201, 169, 110, 0.1);
        }

        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(0.5) sepia(1) saturate(0.5) hue-rotate(10deg);
            cursor: pointer;
        }

        /* Custom select arrow */
        .select-wrap { position: relative; }
        .select-wrap::after {
            content: '';
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 5px solid var(--text-muted);
            pointer-events: none;
        }

        /* ── OCCASION PILLS ── */
        .occasion-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 16px;
        }

        .pill {
            padding: 6px 14px;
            border-radius: 100px;
            border: 1px solid var(--ink-border);
            background: transparent;
            color: var(--text-secondary);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.78rem;
            font-weight: 300;
            cursor: pointer;
            transition: all 0.2s;
        }

        .pill:hover { border-color: var(--gold-dim); color: var(--text-primary); }
        .pill.selected { border-color: var(--gold); background: rgba(201, 169, 110, 0.1); color: var(--gold); }

        /* ── FEE SUMMARY ── */
        .fee-card {
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 14px;
            padding: 20px;
            margin-top: 8px;
            overflow: hidden;
            position: relative;
        }

        .fee-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
            opacity: 0;
            transition: opacity 0.4s;
        }

        .fee-card.active::before { opacity: 1; }

        .fee-empty {
            text-align: center;
            padding: 20px 0;
            color: var(--text-muted);
            font-size: 0.82rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }

        .fee-empty svg { width: 36px; height: 36px; opacity: 0.3; }

        .fee-rows { display: none; }
        .fee-card.active .fee-empty { display: none; }
        .fee-card.active .fee-rows { display: block; }

        .fee-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            font-size: 0.82rem;
            color: var(--text-secondary);
            border-bottom: 1px solid rgba(255,255,255,0.04);
        }

        .fee-row:last-of-type { border-bottom: none; }

        .fee-row strong { color: var(--text-primary); font-weight: 500; }

        .fee-total {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid var(--ink-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .fee-total-label {
            font-size: 0.8rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }

        .fee-total-amount {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 400;
            color: var(--gold);
            letter-spacing: 0.02em;
        }

        .fee-note {
            margin-top: 12px;
            font-size: 0.74rem;
            color: var(--text-muted);
            display: flex;
            align-items: flex-start;
            gap: 8px;
            line-height: 1.5;
        }

        .fee-note svg { width: 14px; height: 14px; flex-shrink: 0; margin-top: 2px; }

        /* ── SUBMIT BUTTON ── */
        .btn-submit {
            width: 100%;
            margin-top: 1.5rem;
            padding: 16px 24px;
            background: var(--gold);
            border: none;
            border-radius: 12px;
            color: var(--ink);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 500;
            letter-spacing: 0.06em;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s;
            position: relative;
            overflow: hidden;
        }

        .btn-submit::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0);
            transition: background 0.2s;
        }

        .btn-submit:hover::before { background: rgba(255,255,255,0.08); }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(201, 169, 110, 0.3); }
        .btn-submit:active { transform: translateY(0); box-shadow: none; }

        .btn-submit svg { width: 18px; height: 18px; }

        .btn-terms {
            margin-top: 12px;
            font-size: 0.72rem;
            color: var(--text-muted);
            text-align: center;
            line-height: 1.5;
        }

        .btn-terms a { color: var(--gold-dim); text-decoration: none; }
        .btn-terms a:hover { color: var(--gold); }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .page { grid-template-columns: 1fr; }
            .panel-left { display: none; }
            .panel-right {
                border-left: none;
                padding: 2rem 1.5rem;
            }
            .nav { padding: 0 1.5rem; }
            .nav-links { display: none; }
        }

        /* ── ANIMATIONS ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .panel-left > * { animation: fadeUp 0.5s ease both; }
        .panel-left > *:nth-child(1) { animation-delay: 0.05s; }
        .panel-left > *:nth-child(2) { animation-delay: 0.10s; }
        .panel-left > *:nth-child(3) { animation-delay: 0.15s; }
        .panel-left > *:nth-child(4) { animation-delay: 0.20s; }
        .panel-left > *:nth-child(5) { animation-delay: 0.25s; }

        .panel-right { animation: fadeUp 0.55s 0.1s ease both; }

        /* ── GUEST SELECTOR ── */
        .guest-selector {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
        }

        .guest-btn {
            aspect-ratio: 1;
            border-radius: 10px;
            border: 1px solid var(--ink-border);
            background: var(--ink-mid);
            color: var(--text-secondary);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.84rem;
            font-weight: 400;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
        }

        .guest-btn span { font-size: 0.6rem; color: var(--text-muted); }

        .guest-btn:hover { border-color: var(--gold-dim); color: var(--text-primary); }
        .guest-btn.selected {
            border-color: var(--gold);
            background: rgba(201, 169, 110, 0.1);
            color: var(--gold);
        }

        .guest-btn.selected span { color: var(--gold-dim); }

        /* Hidden real select */
        #guests { display: none; }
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
        <li><a href="booking.php" class="active">Reserve</a></li>
        <li><a href="orders.php">Orders</a></li>
        <li><a href="../logout.php">Sign out</a></li>
    </ul>
</nav>

<!-- ── PAGE ── -->
<div class="page">

    <!-- LEFT -->
    <div class="panel-left">
        <div class="eyebrow">Table reservation</div>

        <h1 class="page-title">
            Reserve your<br>
            <em>perfect evening</em>
        </h1>

        <p class="page-desc">
            Every great evening begins with a table. Secure yours with a
            40% commitment fee — fully deducted from your final bill.
        </p>

        <!-- Steps -->
        <div class="steps">
            <div class="step-item active" id="step-1">
                <div class="step-circle">1</div>
                <div class="step-label">
                    <strong>Date &amp; Time</strong>
                    <span>Choose your preferred slot</span>
                </div>
            </div>
            <div class="step-item" id="step-2">
                <div class="step-circle">2</div>
                <div class="step-label">
                    <strong>Party Size</strong>
                    <span>How many guests?</span>
                </div>
            </div>
            <div class="step-item" id="step-3">
                <div class="step-circle">3</div>
                <div class="step-label">
                    <strong>Preferences</strong>
                    <span>Special requests &amp; occasion</span>
                </div>
            </div>
            <div class="step-item" id="step-4">
                <div class="step-circle">4</div>
                <div class="step-label">
                    <strong>Confirm &amp; Pay</strong>
                    <span>Secure commitment fee</span>
                </div>
            </div>
        </div>

        <!-- Table map -->
        <?php
        $allTables = $db->query("SELECT * FROM tables ORDER BY table_number");
        if ($allTables && $allTables->num_rows > 0):
        ?>
        <div class="table-map-section">
            <div class="section-label">Restaurant floor plan</div>
            <div class="table-grid">
                <?php while ($table = $allTables->fetch_assoc()):
                    $st = $table['status']; ?>
                <div class="table-cell <?php echo $st; ?>" title="Table <?php echo $table['table_number']; ?> · <?php echo $table['capacity']; ?> seats · <?php echo ucfirst($st); ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="<?php echo $st=='available'?'#4CAF82':($st=='occupied'?'#E05555':'#C9A96E'); ?>" stroke-width="1.5">
                        <rect x="3" y="8" width="18" height="8" rx="2"/>
                        <path d="M7 8V6m10 2V6M7 16v2m10-2v2"/>
                    </svg>
                    <div class="t-num"><?php echo $table['table_number']; ?></div>
                    <div class="t-cap"><?php echo $table['capacity']; ?>p</div>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="table-legend">
                <div class="legend-dot"><div class="dot" style="background:#4CAF82"></div>Available</div>
                <div class="legend-dot"><div class="dot" style="background:#E05555"></div>Occupied</div>
                <div class="legend-dot"><div class="dot" style="background:#C9A96E"></div>Reserved</div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- RIGHT -->
    <div class="panel-right">

        <?php if ($error): ?>
        <div class="alert-error">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>
            </svg>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="" id="bookingForm">
            <!-- Hidden guest input -->
            <select name="guests" id="guests" required>
                <option value="">Select</option>
                <?php for ($i = 1; $i <= 10; $i++): ?>
                <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                <?php endfor; ?>
            </select>

            <!-- DATE & TIME -->
            <div class="form-section">
                <div class="form-section-title">When are you coming?</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Date</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                            </svg>
                            <input type="date" name="date"
                                min="<?php echo date('Y-m-d'); ?>"
                                value="<?php echo date('Y-m-d'); ?>"
                                required
                                onchange="updateStep(1)">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <div class="input-wrap select-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
                            </svg>
                            <select name="time" required onchange="updateStep(1)">
                                <option value="">Select time</option>
                                <?php foreach ($times as $t): ?>
                                <option value="<?php echo $t; ?>"><?php echo $t; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- GUESTS -->
            <div class="form-section">
                <div class="form-section-title">How many guests?</div>
                <div class="guest-selector" id="guestSelector">
                    <?php for ($i = 1; $i <= 10; $i++): ?>
                    <button type="button" class="guest-btn" data-guests="<?php echo $i; ?>" onclick="selectGuests(<?php echo $i; ?>)">
                        <?php echo $i; ?>
                        <span><?php echo $i == 1 ? 'guest' : 'guests'; ?></span>
                    </button>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- OCCASION -->
            <div class="form-section">
                <div class="form-section-title">Any special occasion?</div>
                <div class="occasion-pills">
                    <?php
                    $occasions = ['Birthday', 'Anniversary', 'Business dinner', 'Date night', 'Family gathering', 'Other'];
                    foreach ($occasions as $occ): ?>
                    <button type="button" class="pill" onclick="selectOccasion(this, '<?php echo $occ; ?>')"><?php echo $occ; ?></button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="occasion" id="occasionInput" value="">

                <div class="form-group">
                    <label>Special requests</label>
                    <div class="input-wrap">
                        <textarea name="special_requests" placeholder="Dietary requirements, allergies, high chair, seating preference…" onchange="updateStep(3)"></textarea>
                    </div>
                </div>
            </div>

            <!-- FEE SUMMARY -->
            <div class="form-section">
                <div class="form-section-title">Commitment fee</div>
                <div class="fee-card" id="feeCard">
                    <div class="fee-empty">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M12 2v20M2 12h20"/><circle cx="12" cy="12" r="9"/>
                        </svg>
                        Select your guest count to see the fee
                    </div>
                    <div class="fee-rows">
                        <div class="fee-row">
                            <span>Minimum spend per guest</span>
                            <strong>KES <?php echo number_format($min_spend_per_person); ?></strong>
                        </div>
                        <div class="fee-row">
                            <span>Number of guests</span>
                            <strong id="feeGuests">—</strong>
                        </div>
                        <div class="fee-row">
                            <span>Total minimum spend</span>
                            <strong id="feeMinSpend">—</strong>
                        </div>
                        <div class="fee-row">
                            <span>Commitment fee (<?php echo $commitment_fee_percentage; ?>%)</span>
                            <strong id="feeCommitment" style="color: var(--gold)">—</strong>
                        </div>
                        <div class="fee-total">
                            <span class="fee-total-label">Pay now</span>
                            <span class="fee-total-amount" id="feeTotalAmount">KES 0</span>
                        </div>
                        <div class="fee-note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/>
                            </svg>
                            This fee is fully deducted from your final bill on the night.
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M5 12h14m-6-6 6 6-6 6"/>
                </svg>
                Check availability &amp; proceed
            </button>
            <p class="btn-terms">
                By proceeding, you agree to our <a href="#">reservation policy</a> and <a href="#">cancellation terms</a>.
            </p>
        </form>
    </div>
</div>

<script>
const MIN_SPEND = <?php echo $min_spend_per_person; ?>;
const FEE_PCT   = <?php echo $commitment_fee_percentage / 100; ?>;

function fmt(n) {
    return 'KES ' + Math.round(n).toLocaleString();
}

function selectGuests(n) {
    // Update hidden select
    document.getElementById('guests').value = n;
    // Update pill styling
    document.querySelectorAll('.guest-btn').forEach(b => {
        b.classList.toggle('selected', parseInt(b.dataset.guests) === n);
    });
    updateFee(n);
    updateStep(2);
}

function selectOccasion(el, val) {
    document.querySelectorAll('.pill').forEach(p => p.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('occasionInput').value = val;
    updateStep(3);
}

function updateFee(guests) {
    const card = document.getElementById('feeCard');
    if (!guests || guests < 1) {
        card.classList.remove('active');
        return;
    }
    card.classList.add('active');
    const total = guests * MIN_SPEND;
    const fee   = total * FEE_PCT;
    document.getElementById('feeGuests').textContent     = guests + (guests == 1 ? ' guest' : ' guests');
    document.getElementById('feeMinSpend').textContent   = fmt(total);
    document.getElementById('feeCommitment').textContent = fmt(fee);
    document.getElementById('feeTotalAmount').textContent = fmt(fee);
}

function updateStep(step) {
    // Mark steps done/active based on progression
    const date = document.querySelector('input[name="date"]').value;
    const time = document.querySelector('select[name="time"]').value;
    const gsts = document.getElementById('guests').value;

    const s1done = date && time;
    const s2done = gsts && parseInt(gsts) > 0;

    setStep(1, s1done ? 'done' : 'active');
    setStep(2, s2done ? 'done' : (s1done ? 'active' : ''));
    setStep(3, s1done && s2done ? 'active' : '');
    setStep(4, '');

    if (s2done) {
        setStep(4, s1done ? 'active' : '');
    }
}

function setStep(n, state) {
    const el = document.getElementById('step-' + n);
    if (!el) return;
    el.classList.remove('active', 'done');
    if (state) el.classList.add(state);
    const circle = el.querySelector('.step-circle');
    if (state === 'done') {
        circle.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 13l4 4L19 7"/></svg>`;
    } else {
        circle.innerHTML = n;
    }
}
</script>
</body>
</html>