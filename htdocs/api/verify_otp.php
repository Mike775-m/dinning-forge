<?php
require_once '../includes/session.php';
require_once '../includes/db_connection.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if 2FA is pending
if (!isset($_SESSION['2fa_user_id']) || !isset($_SESSION['2fa_otp'])) {
    header('Location: ../login.php');
    exit();
}

// Check if OTP expired
if (time() > $_SESSION['2fa_expires']) {
    unset($_SESSION['2fa_user_id'], $_SESSION['2fa_otp'], $_SESSION['2fa_expires']);
    $_SESSION['login_error'] = 'OTP expired. Please login again.';
    header('Location: ../login.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = trim($_POST['otp'] ?? '');
    
    if ($entered_otp == $_SESSION['2fa_otp']) {
        // OTP verified - complete login
        $db = Database::getInstance();
        
        // Get session instance
        require_once '../includes/session.php';
        $session = new Session();
        
        // Login the user
        $session->login($_SESSION['2fa_user_id']);
        
        // Clear 2FA session data
        unset($_SESSION['2fa_user_id'], $_SESSION['2fa_otp'], $_SESSION['2fa_expires'], $_SESSION['2fa_demo_otp']);
        
        // Get user role for redirect
        $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['2fa_user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // Redirect based on role
        switch ($user['role']) {
            case 'admin':
                header('Location: ../admin/dashboard.php');
                break;
            case 'manager':
                header('Location: ../manager/dashboard.php');
                break;
            case 'waiter':
                header('Location: ../waiter/orders.php');
                break;
            default:
                header('Location: ../customer/menu.php');
        }
        exit();
    } else {
        $error = 'Invalid OTP code';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .otp-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 400px;
            width: 90%;
        }
        .otp-input {
            width: 60px;
            height: 60px;
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            margin: 0 5px;
        }
        .otp-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
            outline: none;
        }
        .timer {
            font-size: 1.2rem;
            font-weight: bold;
            color: #667eea;
        }
        .demo-otp {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 10px;
            text-align: center;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="otp-card">
        <div class="text-center mb-4">
            <div class="bg-primary text-white rounded-circle d-inline-flex p-3 mb-3">
                <i class="bi bi-shield-lock" style="font-size: 2rem;"></i>
            </div>
            <h3>Two-Factor Authentication</h3>
            <p class="text-muted">Enter the 6-digit code sent to your phone</p>
        </div>
        
        <?php if (isset($_SESSION['2fa_demo_otp'])): ?>
        <div class="demo-otp">
            <small class="text-muted">Demo Mode - Your OTP is:</small>
            <h2 class="text-primary"><?php echo $_SESSION['2fa_demo_otp']; ?></h2>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="otpForm">
            <div class="d-flex justify-content-center mb-4">
                <input type="text" class="otp-input" name="otp1" maxlength="1" pattern="[0-9]" inputmode="numeric" autofocus>
                <input type="text" class="otp-input" name="otp2" maxlength="1" pattern="[0-9]" inputmode="numeric">
                <input type="text" class="otp-input" name="otp3" maxlength="1" pattern="[0-9]" inputmode="numeric">
                <input type="text" class="otp-input" name="otp4" maxlength="1" pattern="[0-9]" inputmode="numeric">
                <input type="text" class="otp-input" name="otp5" maxlength="1" pattern="[0-9]" inputmode="numeric">
                <input type="text" class="otp-input" name="otp6" maxlength="1" pattern="[0-9]" inputmode="numeric">
            </div>
            
            <input type="hidden" name="otp" id="otp">
            
            <div class="text-center mb-3">
                <span class="timer" id="timer">05:00</span>
                <br>
                <small class="text-muted">Time remaining</small>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 mb-3">
                <i class="bi bi-check-circle"></i> Verify & Login
            </button>
            
            <div class="text-center">
                <a href="../login.php" class="text-decoration-none">
                    <i class="bi bi-arrow-left"></i> Back to Login
                </a>
            </div>
        </form>
    </div>

    <script>
    // OTP input handling
    const inputs = document.querySelectorAll('.otp-input');
    
    inputs.forEach((input, index) => {
        input.addEventListener('input', function() {
            if (this.value.length === 1) {
                if (index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            }
            updateOTP();
        });
        
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && this.value.length === 0) {
                if (index > 0) {
                    inputs[index - 1].focus();
                }
            }
        });
        
        input.addEventListener('paste', function(e) {
            e.preventDefault();
            const paste = (e.clipboardData || window.clipboardData).getData('text');
            const digits = paste.replace(/\D/g, '').split('');
            
            digits.forEach((digit, i) => {
                if (i < inputs.length) {
                    inputs[i].value = digit;
                }
            });
            
            if (digits.length > 0) {
                inputs[Math.min(digits.length, inputs.length - 1)].focus();
            }
            updateOTP();
        });
    });
    
    function updateOTP() {
        let otp = '';
        inputs.forEach(input => {
            otp += input.value;
        });
        document.getElementById('otp').value = otp;
    }
    
    // Timer
    let timeLeft = 300; // 5 minutes in seconds
    const timerDisplay = document.getElementById('timer');
    
    function updateTimer() {
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        timerDisplay.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            timerDisplay.textContent = 'Expired';
            timerDisplay.style.color = '#dc3545';
            document.querySelector('button[type="submit"]').disabled = true;
        }
        
        timeLeft--;
    }
    
    const timerInterval = setInterval(updateTimer, 1000);
    
    // Form validation
    document.getElementById('otpForm').addEventListener('submit', function(e) {
        const otp = document.getElementById('otp').value;
        if (otp.length !== 6) {
            e.preventDefault();
            alert('Please enter complete 6-digit OTP');
        }
    });
    </script>
</body>
</html>