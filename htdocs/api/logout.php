<?php
require_once '../includes/session.php';

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Clear session token from database if using API
if (isset($_COOKIE['session_token'])) {
    $db = Database::getInstance();
    $token = $_COOKIE['session_token'];
    $stmt = $db->prepare("DELETE FROM user_sessions WHERE session_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    
    setcookie('session_token', '', time() - 3600, '/', '', false, true);
}

// Destroy session
$session->logout();

// Return JSON response for API requests
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
    exit();
}

// Redirect for web requests
header('Location: ../index.php');
exit();
?>