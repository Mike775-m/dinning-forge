<?php
require_once 'includes/session.php';

if ($session->isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Dining Forge</title>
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
            --red: #E05555;
        }

        html, body {
            height: 100%;
        }

        body {
            background: var(--ink);
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            font-weight: 300;
            line-height: 1.6;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 480px;
        }

        /* ── GRAIN ── */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.035'/%3E%3C/svg%3E");
            pointer-events: none;
            z-index: 0;
        }

        /* ── LEFT PANEL ── */
        .panel-left {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 3rem;
            background: var(--ink-mid);
            border-right: 1px solid var(--ink-border);
            z-index: 1;
        }

        /* Decorative diagonal lines */
        .panel-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                repeating-linear-gradient(
                    -45deg,
                    transparent,
                    transparent 60px,
                    rgba(201,169,110,0.025) 60px,
                    rgba(201,169,110,0.025) 61px
                );
            pointer-events: none;
        }

        /* Gold circle accent */
        .panel-left::after {
            content: '';
            position: absolute;
            bottom: -180px;
            right: -180px;
            width: 480px;
            height: 480px;
            border-radius: 50%;
            border: 1px solid rgba(201,169,110,0.08);
            pointer-events: none;
        }

        .left-brand {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .brand-mark {
            width: 40px;
            height: 40px;
            border: 1px solid rgba(201,169,110,0.4);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .brand-mark svg { width: 20px; height: 20px; color: var(--gold); }

        .brand-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.3rem;
            font-weight: 400;
            letter-spacing: 0.1em;
            color: var(--gold);
        }

        .left-body {
            position: relative;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem 0;
        }

        .left-eyebrow {
            font-size: 0.66rem;
            letter-spacing: 0.24em;
            text-transform: uppercase;
            color: var(--gold-dim);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .left-eyebrow::after {
            content: '';
            display: block;
            width: 36px;
            height: 1px;
            background: var(--gold-dim);
        }

        .left-headline {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.6rem, 4vw, 3.8rem);
            font-weight: 300;
            line-height: 1.05;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
        }

        .left-headline em {
            font-style: italic;
            color: var(--gold);
        }

        .left-desc {
            font-size: 0.88rem;
            color: var(--text-secondary);
            line-height: 1.9;
            max-width: 360px;
            margin-bottom: 3rem;
        }

        /* Feature list */
        .features {
            display: flex;
            flex-direction: column;
            gap: 16px;
            position: relative;
        }

        .feature {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }

        .feature-icon {
            width: 36px;
            height: 36px;
            border: 1px solid var(--ink-border);
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: var(--ink-soft);
        }

        .feature-icon svg { width: 16px; height: 16px; color: var(--gold); }

        .feature-text strong {
            display: block;
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 1px;
        }

        .feature-text span {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .left-footer {
            position: relative;
            font-size: 0.72rem;
            color: var(--text-muted);
            border-top: 1px solid var(--ink-border);
            padding-top: 1.5rem;
        }

        /* ── RIGHT PANEL ── */
        .panel-right {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem 3.5rem;
            border-left: 1px solid var(--ink-border);
        }

        .form-header {
            margin-bottom: 2.5rem;
        }

        .form-eyebrow {
            font-size: 0.66rem;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--gold-dim);
            margin-bottom: 0.8rem;
        }

        .form-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem;
            font-weight: 300;
            color: var(--text-primary);
            line-height: 1.1;
        }

        .form-title em {
            font-style: italic;
            color: var(--gold);
        }

        .form-subtitle {
            margin-top: 0.5rem;
            font-size: 0.82rem;
            color: var(--text-muted);
        }

        /* ── ERROR ── */
        .alert-error {
            background: rgba(224,85,85,0.07);
            border: 1px solid rgba(224,85,85,0.25);
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.82rem;
            color: #F08080;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error svg { width: 15px; height: 15px; flex-shrink: 0; }

        /* ── FORM FIELDS ── */
        .form-group {
            margin-bottom: 1.1rem;
        }

        .form-label {
            display: block;
            font-size: 0.72rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            width: 16px;
            height: 16px;
            color: var(--text-muted);
            pointer-events: none;
            transition: color 0.2s;
        }

        .input-wrap:focus-within .input-icon {
            color: var(--gold);
        }

        input[type="text"],
        input[type="password"],
        input[type="email"] {
            width: 100%;
            background: var(--ink-mid);
            border: 1px solid var(--ink-border);
            border-radius: 10px;
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            font-weight: 300;
            font-size: 0.9rem;
            padding: 13px 44px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            -webkit-appearance: none;
        }

        input::placeholder { color: var(--text-muted); }

        input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(201,169,110,0.1);
        }

        .toggle-pw {
            position: absolute;
            right: 14px;
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
            color: var(--text-muted);
            transition: color 0.2s;
            display: flex;
            align-items: center;
        }

        .toggle-pw:hover { color: var(--text-secondary); }
        .toggle-pw svg { width: 16px; height: 16px; }

        /* ── REMEMBER ROW ── */
        .remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 1.2rem 0 1.8rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-size: 0.8rem;
            color: var(--text-secondary);
            user-select: none;
        }

        .checkbox-label input { display: none; }

        .custom-check {
            width: 18px;
            height: 18px;
            border: 1px solid var(--ink-border);
            border-radius: 5px;
            background: var(--ink-mid);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .checkbox-label input:checked + .custom-check {
            background: rgba(201,169,110,0.15);
            border-color: var(--gold);
        }

        .custom-check svg {
            width: 10px;
            height: 10px;
            color: var(--gold);
            opacity: 0;
            transition: opacity 0.15s;
        }

        .checkbox-label input:checked + .custom-check svg { opacity: 1; }

        .forgot-link {
            font-size: 0.78rem;
            color: var(--gold-dim);
            text-decoration: none;
            transition: color 0.2s;
        }

        .forgot-link:hover { color: var(--gold); }

        /* ── SUBMIT ── */
        .btn-submit {
            width: 100%;
            padding: 15px 24px;
            background: var(--gold);
            border: none;
            border-radius: 11px;
            color: var(--ink);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.86rem;
            font-weight: 500;
            letter-spacing: 0.08em;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s;
            position: relative;
            overflow: hidden;
        }

        .btn-submit::after {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0);
            transition: background 0.2s;
        }

        .btn-submit:hover::after { background: rgba(255,255,255,0.07); }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(201,169,110,0.28); }
        .btn-submit:active { transform: translateY(0); box-shadow: none; }
        .btn-submit svg { width: 17px; height: 17px; }

        /* ── DIVIDER ── */
        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 1.6rem 0;
        }

        .divider-line {
            flex: 1;
            height: 1px;
            background: var(--ink-border);
        }

        .divider-text {
            font-size: 0.68rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        /* ── REGISTER LINK ── */
        .register-row {
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .register-row a {
            color: var(--gold);
            text-decoration: none;
            font-weight: 400;
            transition: color 0.2s;
        }

        .register-row a:hover { color: var(--gold-light); }

        /* ── ANIMATIONS ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .panel-right { animation: fadeUp 0.5s ease both; }

        .panel-left .left-brand  { animation: fadeUp 0.4s 0.05s ease both; }
        .panel-left .left-body   { animation: fadeUp 0.5s 0.1s ease both; }
        .panel-left .left-footer { animation: fadeUp 0.4s 0.2s ease both; }

        /* ── RESPONSIVE ── */
        @media (max-width: 860px) {
            body { grid-template-columns: 1fr; }
            .panel-left { display: none; }
            .panel-right { padding: 2.5rem 1.75rem; }
        }
    </style>
</head>
<body>

<!-- ── LEFT ── -->
<div class="panel-left">
    <a href="index.php" class="left-brand">
        <div class="brand-mark">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z" stroke-opacity="0.5"/>
                <path d="M8 12c0-2.21 1.79-4 4-4s4 1.79 4 4-1.79 4-4 4-4-1.79-4-4z"/>
            </svg>
        </div>
        <span class="brand-name">Dining Forge</span>
    </a>

    <div class="left-body">
        <div class="left-eyebrow">Fine dining experience</div>
        <h1 class="left-headline">
            Where every<br>
            meal becomes<br>
            <em>a memory</em>
        </h1>
        <p class="left-desc">
            Sign in to your account to reserve tables, track orders,
            and manage your dining experience — all in one place.
        </p>
        <div class="features">
            <div class="feature">
                <div class="feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                </div>
                <div class="feature-text">
                    <strong>Instant reservations</strong>
                    <span>Secure your table in seconds</span>
                </div>
            </div>
            <div class="feature">
                <div class="feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                        <rect x="9" y="3" width="6" height="4" rx="1"/>
                    </svg>
                </div>
                <div class="feature-text">
                    <strong>Live order tracking</strong>
                    <span>Follow your order from kitchen to table</span>
                </div>
            </div>
            <div class="feature">
                <div class="feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>
                    </svg>
                </div>
                <div class="feature-text">
                    <strong>M-Pesa payments</strong>
                    <span>Fast, secure, hassle-free checkout</span>
                </div>
            </div>
        </div>
    </div>

    <div class="left-footer">
        &copy; <?php echo date('Y'); ?> Dining Forge. All rights reserved.
    </div>
</div>

<!-- ── RIGHT ── -->
<div class="panel-right">

    <div class="form-header">
        <div class="form-eyebrow">Member access</div>
        <h2 class="form-title">Welcome <em>back</em></h2>
        <p class="form-subtitle">Sign in to continue to your account</p>
    </div>

    <?php if ($error): ?>
    <div class="alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>
        </svg>
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="api/login_web.php" id="loginForm">

        <div class="form-group">
            <label class="form-label">Username or email</label>
            <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                </svg>
                <input type="text" name="username" placeholder="you@example.com" required autofocus>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Password</label>
            <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <input type="password" name="password" id="passwordInput" placeholder="Enter your password" required>
                <button type="button" class="toggle-pw" id="togglePassword" title="Show/hide password">
                    <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="remember-row">
            <label class="checkbox-label">
                <input type="checkbox" name="remember" id="remember">
                <span class="custom-check">
                    <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="2 6 5 9 10 3"/>
                    </svg>
                </span>
                Remember me for 30 days
            </label>
            <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
        </div>

        <button type="submit" class="btn-submit">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                <polyline points="10 17 15 12 10 7"/>
                <line x1="15" y1="12" x2="3" y2="12"/>
            </svg>
            Sign in to your account
        </button>

        <div class="divider">
            <div class="divider-line"></div>
            <span class="divider-text">New to Dining Forge?</span>
            <div class="divider-line"></div>
        </div>

        <div class="register-row">
            <a href="register.php">Create a free account &rarr;</a>
        </div>

    </form>
</div>

<script>
const pwInput  = document.getElementById('passwordInput');
const toggleBtn = document.getElementById('togglePassword');
const eyeIcon  = document.getElementById('eyeIcon');

const eyeOpen = `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>`;
const eyeOff  = `<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>`;

toggleBtn.addEventListener('click', function() {
    const isHidden = pwInput.type === 'password';
    pwInput.type = isHidden ? 'text' : 'password';
    eyeIcon.innerHTML = isHidden ? eyeOff : eyeOpen;
});

// Custom checkbox sync
document.getElementById('remember').addEventListener('change', function() {
    // visual handled by CSS :checked
});
</script>
</body>
</html>