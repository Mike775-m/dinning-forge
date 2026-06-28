<?php
header('Content-Type: application/json');
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

// If no JSON data, try form data
if (!$input) {
    $input = $_POST;
}

// Validate required fields
if (!isset($input['username']) || empty(trim($input['username']))) {
    echo json_encode(['success' => false, 'error' => 'Username is required']);
    exit();
}

if (!isset($input['password']) || empty(trim($input['password']))) {
    echo json_encode(['success' => false, 'error' => 'Password is required']);
    exit();
}

$username = trim(strtolower($input['username']));
$password = $input['password'];
$remember = isset($input['remember']) ? (bool)$input['remember'] : false;

$db = Database::getInstance();

// Get user by username or email
$stmt = $db->prepare("
    SELECT id, username, email, full_name, phone, password, role, is_active, otp_secret 
    FROM users 
    WHERE (username = ? OR email = ?) 
    LIMIT 1
");
$stmt->bind_param("ss", $username, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid username or password']);
    exit();
}

$user = $result->fetch_assoc();

// Check if account is active
if (!$user['is_active']) {
    echo json_encode(['success' => false, 'error' => 'Account is deactivated. Please contact administrator.']);
    exit();
}

// Verify password
if (!password_verify($password, $user['password'])) {
    // Log failed attempt
    logFailedLogin($user['id'], $username);
    
    echo json_encode(['success' => false, 'error' => 'Invalid username or password']);
    exit();
}

// Check if password needs rehash
if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $rehashStmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $rehashStmt->bind_param("si", $newHash, $user['id']);
    $rehashStmt->execute();
}

// Update last login
$updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
$updateStmt->bind_param("i", $user['id']);
$updateStmt->execute();

// Generate session token
$session_token = bin2hex(random_bytes(32));
$expires_at = $remember ? date('Y-m-d H:i:s', strtotime('+30 days')) : date('Y-m-d H:i:s', strtotime('+1 day'));

// Store session in database
$sessionStmt = $db->prepare("
    INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at, created_at) 
    VALUES (?, ?, ?, ?, ?, NOW())
");
$ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$sessionStmt->bind_param("issss", $user['id'], $session_token, $ip_address, $user_agent, $expires_at);
$sessionStmt->execute();

// Log successful login
logSuccessfulLogin($user['id']);

// Prepare user data for response (exclude sensitive info)
$user_data = [
    'id' => $user['id'],
    'username' => $user['username'],
    'email' => $user['email'],
    'full_name' => $user['full_name'],
    'phone' => $user['phone'],
    'role' => $user['role'],
    'requires_2fa' => !empty($user['otp_secret']) // If OTP secret exists, require 2FA
];

// If 2FA is enabled, generate and send OTP
if (!empty($user['otp_secret']) && $user['role'] !== 'admin') {
    $otp = generateOTP();
    storeOTP($user['id'], $otp);
    sendOTP($user['phone'], $otp);
    
    $user_data['requires_otp'] = true;
    $response_data = [
        'success' => true,
        'message' => 'OTP sent to your phone',
        'requires_otp' => true,
        'user_id' => $user['id']
    ];
} else {
    // Set session cookie
    setcookie(
        'session_token',
        $session_token,
        [
            'expires' => strtotime($expires_at),
            'path' => '/',
            'domain' => '',
            'secure' => false, // Set to true in production with HTTPS
            'httponly' => true,
            'samesite' => 'Strict'
        ]
    );
    
    $response_data = [
        'success' => true,
        'message' => 'Login successful',
        'session_token' => $session_token,
        'user' => $user_data,
        'redirect' => getRedirectUrl($user['role'])
    ];
}

echo json_encode($response_data);

// Helper functions
function logFailedLogin($user_id, $username) {
    $db = Database::getInstance();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $db->prepare("
        INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) 
        VALUES (?, 'login_failed', ?, ?, NOW())
    ");
    $details = json_encode(['username' => $username]);
    $stmt->bind_param("iss", $user_id, $details, $ip);
    $stmt->execute();
}

function logSuccessfulLogin($user_id) {
    $db = Database::getInstance();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $db->prepare("
        INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) 
        VALUES (?, 'login_success', 'Login successful', ?, NOW())
    ");
    $stmt->bind_param("is", $user_id, $ip);
    $stmt->execute();
}

function generateOTP() {
    return sprintf("%06d", mt_rand(1, 999999));
}

function storeOTP($user_id, $otp) {
    $db = Database::getInstance();
    $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));
    
    // Delete old OTPs
    $cleanStmt = $db->prepare("DELETE FROM user_otps WHERE user_id = ? OR expires_at < NOW()");
    $cleanStmt->bind_param("i", $user_id);
    $cleanStmt->execute();
    
    // Store new OTP
    $stmt = $db->prepare("
        INSERT INTO user_otps (user_id, otp_code, expires_at, created_at) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->bind_param("iss", $user_id, $otp, $expires_at);
    $stmt->execute();
}

function sendOTP($phone, $otp) {
    // In production, integrate with SMS gateway
    // For demo, we'll log it and maybe return it
    error_log("OTP for $phone: $otp");
    
    // You can implement SMS sending here
    // Example using Africa's Talking, Twilio, etc.
}

function getRedirectUrl($role) {
    switch ($role) {
        case 'admin':
            return '/DiningForge/admin/dashboard.php';
        case 'manager':
            return '/DiningForge/manager/dashboard.php';
        case 'waiter':
            return '/DiningForge/waiter/orders.php';
        default:
            return '/DiningForge/customer/menu.php';
    }
}
?>