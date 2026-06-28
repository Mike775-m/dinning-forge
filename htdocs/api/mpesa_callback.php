<?php
// api/mpesa_callback.php - FIXED VERSION
require_once '../includes/db_connection.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create logs directory if it doesn't exist
$log_dir = __DIR__ . '/../logs';
if (!file_exists($log_dir)) {
    mkdir($log_dir, 0777, true);
}

// Log file path
$log_file = $log_dir . '/mpesa_callback.log';

// Get the callback data
$callbackData = file_get_contents('php://input');

// Log the raw callback (always do this first)
file_put_contents($log_file, date('Y-m-d H:i:s') . " - Raw Callback: " . $callbackData . "\n", FILE_APPEND);

// Decode the JSON
$data = json_decode($callbackData, true);

// Check if we have valid callback data
if (!isset($data['Body']['stkCallback'])) {
    file_put_contents($log_file, date('Y-m-d H:i:s') . " - ERROR: Invalid callback structure\n", FILE_APPEND);
    
    // Still return success to Safaricom
    header('Content-Type: application/json');
    echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
    exit();
}

$callback = $data['Body']['stkCallback'];
$merchantRequestID = $callback['MerchantRequestID'];
$checkoutRequestID = $callback['CheckoutRequestID'];
$resultCode = $callback['ResultCode'];
$resultDesc = $callback['ResultDesc'];

// Log the parsed callback
file_put_contents($log_file, date('Y-m-d H:i:s') . " - MerchantRequestID: $merchantRequestID, ResultCode: $resultCode, ResultDesc: $resultDesc\n", FILE_APPEND);

// Connect to database
$db = Database::getInstance();

if ($resultCode == 0) {
    // Payment successful
    $mpesaReceipt = '';
    $amount = 0;
    $phone = '';
    
    // Extract metadata
    if (isset($callback['CallbackMetadata']['Item'])) {
        foreach ($callback['CallbackMetadata']['Item'] as $item) {
            if ($item['Name'] == 'MpesaReceiptNumber') {
                $mpesaReceipt = $item['Value'];
            }
            if ($item['Name'] == 'Amount') {
                $amount = $item['Value'];
            }
            if ($item['Name'] == 'PhoneNumber') {
                $phone = $item['Value'];
            }
        }
    }
    
    file_put_contents($log_file, date('Y-m-d H:i:s') . " - Payment successful! Receipt: $mpesaReceipt, Amount: $amount\n", FILE_APPEND);
    
    // Find the transaction in mpesa_transactions table
    $transStmt = $db->prepare("SELECT * FROM mpesa_transactions WHERE merchant_request_id = ?");
    $transStmt->bind_param("s", $merchantRequestID);
    $transStmt->execute();
    $transResult = $transStmt->get_result();
    
    if ($transResult->num_rows > 0) {
        $transaction = $transResult->fetch_assoc();
        
        // Update transaction status
        $updateTrans = $db->prepare("
            UPDATE mpesa_transactions 
            SET status = 'completed', mpesa_receipt = ?, result_desc = ? 
            WHERE merchant_request_id = ?
        ");
        $updateTrans->bind_param("sss", $mpesaReceipt, $resultDesc, $merchantRequestID);
        $updateTrans->execute();
        
        // Extract order reference from account_reference
        $accountRef = $transaction['account_reference'] ?? '';
        
        if (strpos($accountRef, 'ORDER') === 0) {
            // This is an order payment
            $orderNumber = str_replace('ORDER', '', $accountRef);
            
            $orderStmt = $db->prepare("
                UPDATE orders 
                SET payment_status = 'paid', 
                    status = 'confirmed',
                    mpesa_transaction_id = ? 
                WHERE order_number LIKE ? 
            ");
            $searchTerm = '%' . $orderNumber . '%';
            $orderStmt->bind_param("ss", $mpesaReceipt, $searchTerm);
            $orderStmt->execute();
            
            file_put_contents($log_file, date('Y-m-d H:i:s') . " - Order #$orderNumber marked as paid\n", FILE_APPEND);
            
        } elseif (strpos($accountRef, 'BOOK') === 0) {
            // This is a booking payment
            $bookingStmt = $db->prepare("
                UPDATE reservations 
                SET payment_status = 'paid', mpesa_transaction_id = ? 
                WHERE id = ?
            ");
            // You'll need to store booking_id in account_reference or create a mapping table
            $bookingStmt->bind_param("si", $mpesaReceipt, 1); // Replace 1 with actual booking ID
            $bookingStmt->execute();
            
            file_put_contents($log_file, date('Y-m-d H:i:s') . " - Booking payment recorded\n", FILE_APPEND);
        }
    } else {
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Transaction not found for MerchantRequestID: $merchantRequestID\n", FILE_APPEND);
    }
    
} else {
    // Payment failed
    file_put_contents($log_file, date('Y-m-d H:i:s') . " - Payment failed: $resultDesc\n", FILE_APPEND);
    
    // Update transaction status
    $updateTrans = $db->prepare("
        UPDATE mpesa_transactions 
        SET status = 'failed', result_desc = ? 
        WHERE merchant_request_id = ?
    ");
    $updateTrans->bind_param("ss", $resultDesc, $merchantRequestID);
    $updateTrans->execute();
}

// ALWAYS return success to Safaricom
header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
?>