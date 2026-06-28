<?php
require_once 'includes/session.php';

// Redirect if already logged in
if ($session->isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) $errors[] = 'Full name is required';
    if (empty($email)) $errors[] = 'Email is required';
    if (empty($phone)) $errors[] = 'Phone number is required';
    if (empty($username)) $errors[] = 'Username is required';
    if (empty($password)) $errors[] = 'Password is required';
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Format phone number
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) == 9) {
        $phone = '254' . $phone;
    } elseif (strlen($phone) == 10 && substr($phone, 0, 1) == '0') {
        $phone = '254' . substr($phone, 1);
    } elseif (strlen($phone) == 12 && substr($phone, 0, 3) == '254') {
        // Valid format
    } else {
        $errors[] = 'Invalid phone number. Use format: 0712345678';
    }
    
    // Check if user exists
    if (empty($errors)) {
        $db = Database::getInstance();
        
        // Check username
        $check = $db->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $errors[] = 'Username already taken';
        }
        $check->close();
        
        // Check email
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $errors[] = 'Email already registered';
        }
        $check->close();
        
        // Check phone
        $check = $db->prepare("SELECT id FROM users WHERE phone = ?");
        $check->bind_param("s", $phone);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $errors[] = 'Phone number already registered';
        }
        $check->close();
    }
    
    if (empty($errors)) {
        // Create new user with role = 'customer' only
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'customer';
        
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password, full_name, phone, role, is_active, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $phone, $role);
        
        if ($stmt->execute()) {
            header('Location: login.php?registered=1');
            exit();
        } else {
            $error = "Registration failed. Please try again.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            max-width: 500px;
            width: 100%;
        }
        .brand-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .brand-logo i {
            font-size: 40px;
            color: white;
        }
        h2 {
            color: #333;
            text-align: center;
            margin-bottom: 10px;
            font-weight: 600;
        }
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .form-label {
            font-weight: 500;
            color: #555;
            margin-bottom: 5px;
        }
        .form-control {
            height: 45px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .input-group-text {
            background: transparent;
            border: 2px solid #e0e0e0;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 10px;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .password-hint {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 5px;
        }
        .alert {
            border-radius: 10px;
            padding: 12px 20px;
            margin-bottom: 20px;
        }
        .role-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 25px;
            display: inline-block;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        .role-badge i {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="brand-logo">
            <i class="bi bi-shield-fill-check"></i>
        </div>
        
        <h2>Create Customer Account</h2>
        <p class="subtitle">Join Dining Forge as a customer</p>
        
        <!-- Role Badge -->
        <div class="text-center">
            <span class="role-badge">
                <i class="bi bi-person"></i> Registering as Customer
            </span>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <!-- FIXED FORM - No sticky values + Anti-autofill -->
        <form method="POST" action="" id="registrationForm" autocomplete="off">
            <!-- Fake fields to trick Chrome -->
            <input type="text" name="fake_username" style="display:none" tabindex="-1" autocomplete="username">
            <input type="password" name="fake_password" style="display:none" tabindex="-1" autocomplete="new-password">
            
            <!-- Full Name Field -->
            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-person text-primary"></i> Full Name
                </label>
                <input type="text" name="full_name" class="form-control" 
                       placeholder="Enter your full name" value="" required>
            </div>
            
            <!-- Username Field - FIXED -->
            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-person-badge text-primary"></i> Username
                </label>
                <input type="text" name="username" class="form-control" 
                       placeholder="Choose a username" autocomplete="new-username" value="" required>
            </div>
            
            <!-- Email Field -->
            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-envelope text-primary"></i> Email Address
                </label>
                <input type="email" name="email" class="form-control" 
                       placeholder="you@example.com" autocomplete="new-email" value="" required>
            </div>
            
            <!-- Phone Field -->
            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-phone text-primary"></i> Phone Number
                </label>
                <div class="input-group">
                    <span class="input-group-text">+254</span>
                    <input type="tel" name="phone" class="form-control" 
                           placeholder="712345678" value="" required>
                </div>
                <div class="password-hint">
                    <i class="bi bi-info-circle"></i> Format: 712345678 or 0712345678
                </div>
            </div>
            
            <!-- Password Field -->
            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-lock text-primary"></i> Password
                </label>
                <input type="password" name="password" class="form-control" 
                       placeholder="Create a password" autocomplete="new-password" required>
                <div class="password-hint">
                    <i class="bi bi-info-circle"></i> Minimum 6 characters
                </div>
            </div>
            
            <!-- Confirm Password Field -->
            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-lock-fill text-primary"></i> Confirm Password
                </label>
                <input type="password" name="confirm_password" class="form-control" 
                       placeholder="Re-enter your password" autocomplete="new-password" required>
            </div>
            
            <!-- Terms and Conditions -->
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="terms" required>
                <label class="form-check-label" for="terms">
                    I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a>
                </label>
            </div>
            
            <button type="submit" class="btn-register" id="submitBtn">
                <i class="bi bi-person-plus"></i> Create Account
            </button>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </form>
    </div>

    <!-- Terms Modal (unchanged) -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Account Creation</h6>
                    <p>By creating an account, you agree to provide accurate and complete information.</p>
                    
                    <h6>2. Privacy</h6>
                    <p>Your personal information will be handled in accordance with our privacy policy.</p>
                    
                    <h6>3. Order Placement</h6>
                    <p>All orders placed through your account are your responsibility.</p>
                    
                    <h6>4. Table Bookings</h6>
                    <p>Table bookings require a 40% commitment fee which is deductible from your final bill.</p>
                    
                    <h6>5. Cancellation Policy</h6>
                    <p>Cancellations must be made at least 2 hours before the booking time.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // FIXED: Clear all fields on load + existing validation
    document.addEventListener('DOMContentLoaded', function() {
        // Clear ALL fields (beats Chrome autofill)
        const fields = ['full_name', 'username', 'email', 'phone', 'password', 'confirm_password'];
        fields.forEach(name => {
            const field = document.querySelector(`input[name="${name}"]`);
            if (field) field.value = '';
        });

        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const confirm = document.querySelector('input[name="confirm_password"]').value;
            const terms = document.getElementById('terms').checked;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('❌ Passwords do not match!');
                return;
            }
            
            if (!terms) {
                e.preventDefault();
                alert('❌ You must agree to the terms and conditions');
                return;
            }
            
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Creating Account...';
            submitBtn.disabled = true;
        });

        // Real-time password match
        document.querySelector('input[name="confirm_password"]').addEventListener('input', function() {
            const password = document.querySelector('input[name="password"]').value;
            const confirm = this.value;
            
            if (confirm.length > 0) {
                if (password === confirm) {
                    this.style.borderColor = '#28a745';
                } else {
                    this.style.borderColor = '#dc3545';
                }
            } else {
                this.style.borderColor = '#e0e0e0';
            }
        });

        // Phone formatting
        document.querySelector('input[name="phone"]').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
    </script>
</body>
</html>
