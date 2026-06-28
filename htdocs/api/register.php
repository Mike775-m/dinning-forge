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
$required_fields = ['full_name', 'email', 'phone', 'username', 'password'];
$missing_fields = [];

foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        $missing_fields[] = $field;
    }
}

if (!empty($missing_fields)) {
    echo json_encode([
        'success' => false, 
        'error' => 'Missing required fields',
        'missing_fields' => $missing_fields
    ]);
    exit();
}

// Sanitize input
$full_name = trim($input['full_name']);
$email = trim(strtolower($input['email']));
$phone = trim($input['phone']);
$username = trim(strtolower($input['username']));
$password = $input['password'];
$confirm_password = $input['confirm_password'] ?? '';

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Invalid email format']);
    exit();
}

// Validate phone number (Kenyan format)
$phone = preg_replace('/[^0-9]/', '', $phone);
if (strlen($phone) == 9) {
    $phone = '254' . $phone;
} elseif (strlen($phone) == 10 && substr($phone, 0, 1) == '0') {
    $phone = '254' . substr($phone, 1);
} elseif (strlen($phone) == 12 && substr($phone, 0, 3) == '254') {
    // Valid format
} elseif (strlen($phone) == 13 && substr($phone, 0, 4) == '2540') {
    $phone = '254' . substr($phone, 4);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid phone number. Use format: 0712345678 or 254712345678']);
    exit();
}

// Validate password
if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters']);
    exit();
}

// Check password confirmation if provided
if (!empty($confirm_password) && $password !== $confirm_password) {
    echo json_encode(['success' => false, 'error' => 'Passwords do not match']);
    exit();
}

// Validate username (alphanumeric and underscore only)
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    echo json_encode(['success' => false, 'error' => 'Username can only contain letters, numbers, and underscores']);
    exit();
}

$db = Database::getInstance();

// Check if username already exists
$check_username = $db->prepare("SELECT id FROM users WHERE username = ?");
$check_username->bind_param("s", $username);
$check_username->execute();
$check_username->store_result();

if ($check_username->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'Username already taken']);
    $check_username->close();
    exit();
}
$check_username->close();

// Check if email already exists
$check_email = $db->prepare("SELECT id FROM users WHERE email = ?");
$check_email->bind_param("s", $email);
$check_email->execute();
$check_email->store_result();

if ($check_email->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'Email already registered']);
    $check_email->close();
    exit();
}
$check_email->close();

// Check if phone already exists
$check_phone = $db->prepare("SELECT id FROM users WHERE phone = ?");
$check_phone->bind_param("s", $phone);
$check_phone->execute();
$check_phone->store_result();

if ($check_phone->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'Phone number already registered']);
    $check_phone->close();
    exit();
}
$check_phone->close();

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Set default role (always customer for public registration)
$role = 'customer';
$is_active = 1;

// Generate OTP secret for 2FA (optional)
$otp_secret = generateOTPSecret();

// Begin transaction
$db->getConnection()->begin_transaction();

try {
    // Insert new user
    $stmt = $db->prepare("
        INSERT INTO users (
            username, 
            email, 
            password, 
            full_name, 
            phone, 
            role, 
            otp_secret, 
            is_active, 
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param(
        "sssssssi",
        $username,
        $email,
        $hashed_password,
        $full_name,
        $phone,
        $role,
        $otp_secret,
        $is_active
    );
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to create user: ' . $stmt->error);
    }
    
    $user_id = $db->insertId();
    
    // Log registration activity
    $log_stmt = $db->prepare("
        INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) 
        VALUES (?, 'user_registered', ?, ?, NOW())
    ");
    
    $details = json_encode([
        'username' => $username,
        'email' => $email,
        'phone' => $phone,
        'method' => 'api'
    ]);
    
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    $log_stmt->bind_param("iss", $user_id, $details, $ip_address);
    $log_stmt->execute();
    
    // Commit transaction
    $db->getConnection()->commit();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful',
        'user' => [
            'id' => $user_id,
            'username' => $username,
            'email' => $email,
            'full_name' => $full_name,
            'phone' => $phone,
            'role' => $role
        ]
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $db->getConnection()->rollback();
    
    echo json_encode([
        'success' => false,
        'error' => 'Registration failed: ' . $e->getMessage()
    ]);
}

// Helper function to generate OTP secret
function generateOTPSecret() {
    // In production, use a proper OTP library
    // For demo, generate a random string
    return bin2hex(random_bytes(16));
}
?>