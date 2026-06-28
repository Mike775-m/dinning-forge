<?php
header('Content-Type: application/json');
require_once '../includes/db_connection.php';

if (!isset($_GET['username']) || empty($_GET['username'])) {
    echo json_encode(['available' => false, 'error' => 'Username required']);
    exit();
}

$username = trim(strtolower($_GET['username']));

// Validate username format
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    echo json_encode([
        'available' => false,
        'error' => 'Username can only contain letters, numbers, and underscores'
    ]);
    exit();
}

$db = Database::getInstance();
$stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();

$available = $stmt->num_rows === 0;

echo json_encode([
    'available' => $available,
    'username' => $username
]);
?>