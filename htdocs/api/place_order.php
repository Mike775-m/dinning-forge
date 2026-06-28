<?php
require_once '../includes/session.php';
header('Content-Type: application/json');

if (!$session->isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$db = Database::getInstance();

try {
    // Validate input
    if (empty($data['items'])) {
        throw new Exception('Cart is empty');
    }
    
    // Get order details
    $payment_method = $data['payment_method'] ?? 'cash';
    $customer_phone = $data['customer_phone'] ?? '';
    $order_type = $data['order_type'] ?? 'dine_in';
    $guests = intval($data['guests'] ?? 0);
    
    // Validate phone number
    if (empty($customer_phone)) {
        throw new Exception('Phone number is required');
    }
    
    // Calculate totals
    $subtotal = 0;
    foreach ($data['items'] as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    $tax = $subtotal * 0.16;
    $total = $subtotal + $tax;
    
    // Generate order number
    $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    
    // Start transaction
    $db->getConnection()->begin_transaction();
    
    // Find and reserve table for dine-in orders
    $table_id = null;
    $table_number = null;
    
    if ($order_type === 'dine_in' && $guests > 0) {
        // Look for available table with capacity >= guests
        $tableStmt = $db->prepare("
            SELECT id, table_number FROM tables 
            WHERE capacity >= ? AND status = 'available' 
            ORDER BY capacity ASC LIMIT 1
        ");
        $tableStmt->bind_param("i", $guests);
        $tableStmt->execute();
        $tableResult = $tableStmt->get_result();
        
        if ($tableResult->num_rows > 0) {
            $table = $tableResult->fetch_assoc();
            $table_id = $table['id'];
            $table_number = $table['table_number'];
            
            // Reserve the table
            $updateTable = $db->prepare("UPDATE tables SET status = 'occupied' WHERE id = ?");
            $updateTable->bind_param("i", $table_id);
            $updateTable->execute();
        } else {
            throw new Exception("Sorry, no tables available for $guests guests");
        }
    }
    
    // Get user info
    $user = $session->getUser();
    
    // Create order
    $stmt = $db->prepare("
        INSERT INTO orders (
            order_number, user_id, customer_name, customer_phone,
            subtotal, tax, total, status, payment_method, payment_status,
            order_type, table_id, guests, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, 'pending', ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param(
        "sissddsssii",
        $orderNumber,
        $data['customer_id'],
        $user['full_name'],
        $customer_phone,
        $subtotal,
        $tax,
        $total,
        $payment_method,
        $order_type,
        $table_id,
        $guests
    );
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to create order: ' . $stmt->error);
    }
    
    $orderId = $db->insertId();
    
    // Add order items
    foreach ($data['items'] as $item) {
        // Verify stock
        $checkStmt = $db->prepare("SELECT stock_quantity FROM menu_items WHERE id = ?");
        $checkStmt->bind_param("i", $item['id']);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $menuItem = $result->fetch_assoc();
        
        if (!$menuItem) {
            throw new Exception("Menu item not found");
        }
        
        if ($menuItem['stock_quantity'] < $item['quantity']) {
            throw new Exception("Insufficient stock for " . htmlspecialchars($item['name']));
        }
        
        // Insert order item
        $itemStmt = $db->prepare("
            INSERT INTO order_items (order_id, menu_item_id, quantity, price, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ");
        $itemTotal = $item['price'] * $item['quantity'];
        $itemStmt->bind_param(
            "iiidd",
            $orderId,
            $item['id'],
            $item['quantity'],
            $item['price'],
            $itemTotal
        );
        
        if (!$itemStmt->execute()) {
            throw new Exception('Failed to add order item');
        }
        
        // Update stock
        $updateStock = $db->prepare("
            UPDATE menu_items 
            SET stock_quantity = stock_quantity - ? 
            WHERE id = ?
        ");
        $updateStock->bind_param("ii", $item['quantity'], $item['id']);
        $updateStock->execute();
    }
    
    // Commit transaction
    $db->getConnection()->commit();
    
    // Log activity
    $logMessage = "Order #$orderNumber created - Type: $order_type";
    if ($table_number) {
        $logMessage .= " - Table $table_number";
    }
    $session->logActivity('order_placed', $logMessage);
    
    $response = [
        'success' => true,
        'order_number' => $orderNumber,
        'order_id' => $orderId,
        'order_type' => $order_type
    ];
    
    if ($table_number) {
        $response['table_number'] = $table_number;
        $response['message'] = "Table $table_number reserved for $guests guests";
    } else {
        $response['message'] = "Takeaway order placed successfully";
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $db->getConnection()->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>