<?php
require_once "../includes/session.php";
header("Content-Type: application/json");

$session->requireRole(["waiter", "manager", "admin"]);

$data = json_decode(file_get_contents("php://input"), true);
$order_id = $data["order_id"] ?? 0;
$customer_phone = $data["phone"] ?? "";
$amount = $data["amount"] ?? 0;

if (!$order_id || !$customer_phone || !$amount) {
    echo json_encode(["success" => false, "error" => "Missing required data"]);
    exit();
}

$db = Database::getInstance();

// Get order details
$order_stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order = $order_stmt->get_result()->fetch_assoc();

if (!$order) {
    echo json_encode(["success" => false, "error" => "Order not found"]);
    exit();
}

require_once "../api/mpesa.php";
$mpesa = new MpesaAPI();

try {
    $result = $mpesa->stkPush(
        $customer_phone,
        $amount,
        "ORDER" . $order["order_number"],
        "Restaurant Bill Payment",
        $session->getUserId()
    );
    
    if ($result && isset($result["MerchantRequestID"])) {
        // Log the payment attempt
        $session->logActivity("waiter_mpesa", "Waiter initiated M-Pesa for Order #" . $order["order_number"]);
        
        echo json_encode([
            "success" => true,
            "message" => "STK Push sent to customer",
            "merchant_request_id" => $result["MerchantRequestID"]
        ]);
    } else {
        echo json_encode(["success" => false, "error" => "Failed to send STK push"]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>