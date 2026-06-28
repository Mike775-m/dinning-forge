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
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate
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
    
    // Validate phone
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) == 9) {
        $phone = '254' . $phone;
    } elseif (strlen($phone) == 10 && substr($phone, 0, 1) == '0') {
        $phone = '254' . substr($phone, 1);
    } elseif (strlen($phone) == 12 && substr($phone, 0, 3) == '254') {
        // Valid
    } else {
        $errors[] = 'Invalid phone number. Use format: 0712345678';
    }
    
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
        // Create user
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'customer';
        
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password, full_name, phone, role, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $phone, $role);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Registration successful! You can now login.';
        } else {
            $response['message'] = 'Registration failed. Please try again.';
        }
    } else {
        $response['message'] = implode('<br>', $errors);
    }
}

// Return JSON for AJAX requests
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// For regular form submissions, redirect back with message
if ($response['success']) {
    $_SESSION['register_success'] = $response['message'];
    header('Location: ../login.php');
} else {
    $_SESSION['register_error'] = $response['message'];
    header('Location: ../register.php');
}
exit();
?>