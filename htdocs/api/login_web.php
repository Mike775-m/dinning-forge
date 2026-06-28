<?php
require_once '../includes/session.php';
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

// Redirect if already logged in
if ($session->isLoggedIn()) {
    header('Location: ../dashboard.php');
    exit();
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $response['message'] = 'Please fill in all fields';
    } else {
        $db = Database::getInstance();
        
        // Get user
        $stmt = $db->prepare("
            SELECT id, username, email, full_name, phone, password, role, is_active, otp_secret 
            FROM users 
            WHERE (username = ? OR email = ?) AND is_active = 1 
            LIMIT 1
        ");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                // Check if 2FA is required
                if (!empty($user['otp_secret']) && $user['role'] !== 'admin') {
                    // Generate and send OTP
                    $otp = sprintf("%06d", mt_rand(1, 999999));
                    
                    // Store OTP in session for verification
                    $_SESSION['2fa_user_id'] = $user['id'];
                    $_SESSION['2fa_otp'] = $otp;
                    $_SESSION['2fa_expires'] = time() + 300; // 5 minutes
                    
                    // In production, send via SMS
                    // For demo, we'll show it
                    $_SESSION['2fa_demo_otp'] = $otp;
                    
                    header('Location: verify-otp.php');
                    exit();
                } else {
                    // Regular login
                    $session->login($user['id']);
                    
                    // Set remember me cookie if requested
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                        
                        $tokenStmt = $db->prepare("
                            INSERT INTO user_tokens (user_id, token, expires_at) 
                            VALUES (?, ?, ?)
                        ");
                        $tokenStmt->bind_param("iss", $user['id'], $token, $expires);
                        $tokenStmt->execute();
                        
                        setcookie('remember_token', $token, strtotime('+30 days'), '/', '', false, true);
                    }
                    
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
                }
            } else {
                $response['message'] = 'Invalid password';
                
                // Log failed attempt
                $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                $logStmt = $db->prepare("
                    INSERT INTO activity_logs (user_id, action, details, ip_address) 
                    VALUES (?, 'login_failed', 'Invalid password', ?)
                ");
                $logStmt->bind_param("is", $user['id'], $ip);
                $logStmt->execute();
            }
        } else {
            $response['message'] = 'User not found or inactive';
        }
    }
    
    // If we get here, login failed
    $_SESSION['login_error'] = $response['message'];
    header('Location: ../login.php');
    exit();
}
?>