<?php
require_once '../includes/session.php';
header('Content-Type: application/json');

$session->requireRole(['waiter', 'manager', 'admin']);

$data = json_decode(file_get_contents('php://input'), true);
$order_id = $data['order_id'] ?? 0;

if (!$order_id) {
    echo json_encode(['success' => false, 'error' => 'Order ID required']);
    exit();
}

$db = Database::getInstance();

// Update order payment status
$stmt = $db->prepare("
    UPDATE orders 
    SET payment_status = 'paid', status = 'completed' 
    WHERE id = ? AND payment_method = 'cash' AND payment_status = 'pending'
");
$stmt->bind_param("i", $order_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    // Get order details for logging
    $orderStmt = $db->prepare("SELECT order_number FROM orders WHERE id = ?");
    $orderStmt->bind_param("i", $order_id);
    $orderStmt->execute();
    $order = $orderStmt->get_result()->fetch_assoc();
    
    $session->logActivity('cash_payment', "Cash payment recorded for Order #" . $order['order_number']);
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Order not found or already paid']);
}
?>