<?php
require_once '../includes/db_connection.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$db = Database::getInstance();

if ($data['action'] === 'get_item') {
    $stmt = $db->prepare("SELECT * FROM menu_items WHERE id = ? AND is_available = 1");
    $stmt->bind_param("i", $data['item_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    
    echo json_encode($item);
}
?>