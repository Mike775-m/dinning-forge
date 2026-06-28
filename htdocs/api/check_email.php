<?php
header('Content-Type: application/json');
require_once '../includes/db_connection.php';

if (!isset($_GET['email']) || empty($_GET['email'])) {
    echo json_encode(['available' => false, 'error' => 'Email required']);
    exit();
}

$email = trim(strtolower($_GET['email']));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'available' => false,
        'error' => 'Invalid email format'
    ]);
    exit();
}

$db = Database::getInstance();
$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

$available = $stmt->num_rows === 0;

echo json_encode([
    'available' => $available,
    'email' => $email
]);
?>