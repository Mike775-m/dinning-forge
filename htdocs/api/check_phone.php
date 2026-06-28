<?php
header('Content-Type: application/json');
require_once '../includes/db_connection.php';

if (!isset($_GET['phone']) || empty($_GET['phone'])) {
    echo json_encode(['available' => false, 'error' => 'Phone number required']);
    exit();
}

$phone = preg_replace('/[^0-9]/', '', $_GET['phone']);

// Normalize phone number
if (strlen($phone) == 9) {
    $phone = '254' . $phone;
} elseif (strlen($phone) == 10 && substr($phone, 0, 1) == '0') {
    $phone = '254' . substr($phone, 1);
} elseif (strlen($phone) == 12 && substr($phone, 0, 3) == '254') {
    // Valid format
} else {
    echo json_encode([
        'available' => false,
        'error' => 'Invalid phone number format'
    ]);
    exit();
}

$db = Database::getInstance();
$stmt = $db->prepare("SELECT id FROM users WHERE phone = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$stmt->store_result();

$available = $stmt->num_rows === 0;

echo json_encode([
    'available' => $available,
    'phone' => $phone
]);
?>