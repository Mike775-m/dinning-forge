<?php
require_once '../includes/session.php';
$session->requireLogin();

if (!isset($_SESSION['booking_data']) && !isset($_SESSION['order_data'])) {
    header('Location: menu.php');
    exit();
}

$type = $_GET['type'] ?? '';
$amount = 0;
$reference = '';
$description = '';

if ($type === 'booking' && isset($_SESSION['booking_data'])) {
    $booking = $_SESSION['booking_data'];
    $amount = $booking['commitment_fee'];
    $reference = 'BOOK' . substr(time(), -8);
    $description = 'Table Booking';
} elseif ($type === 'order' && isset($_SESSION['order_data'])) {
    $order = $_SESSION['order_data'];
    $amount = $order['total'];
    $reference = 'ORDER' . substr(time(), -8);
    $description = 'Food Order';
} else {
    header('Location: menu.php');
    exit();
}

require_once '../api/mpesa.php';
$mpesa = new MpesaAPI();
$error = '';
$success = '';
$debug_info = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'] ?? '';
    
    if (empty($phone)) {
        $error = 'Please enter your M-Pesa phone number';
    } elseif (!preg_match('/^[0-9]{9}$/', $phone)) {
        $error = 'Please enter a valid 9-digit phone number';
    } else {
        $formattedPhone = '254' . $phone;
        $intAmount = intval(round($amount));
        
        try {
            // Show what we're sending
            $debug_info = "Sending to: $formattedPhone, Amount: $intAmount, Ref: $reference";
            
            $result = $mpesa->stkPush(
                $formattedPhone,
                $intAmount,
                $reference,
                $description,
                $session->getUserId()
            );
            
            if ($result && isset($result['MerchantRequestID'])) {
                $_SESSION['payment_request'] = $result['MerchantRequestID'];
                header('Location: payment_status.php?ref=' . $result['MerchantRequestID']);
                exit();
            } else {
                $error = 'Failed to initiate payment. Response: ' . print_r($result, true);
            }
        } catch (Exception $e) {
            // Capture FULL error details
            $error = "ERROR: " . $e->getMessage();
            $debug_info .= "<br>Exception type: " . get_class($e);
            $debug_info .= "<br>Error code: " . $e->getCode();
            $debug_info .= "<br>File: " . $e->getFile() . ":" . $e->getLine();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Debug</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f0f2f5; }
        .debug-box { background: #1e1e1e; color: #00ff00; padding: 15px; border-radius: 5px; font-family: monospace; margin: 20px 0; }
        .error-box { background: #ffebee; color: #c62828; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #c62828; }
        .form-box { background: white; padding: 20px; border-radius: 5px; max-width: 500px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="form-box">
        <h2>🔍 Payment Debug Mode</h2>
        
        <?php if ($error): ?>
            <div class="error-box">
                <strong>❌ ERROR:</strong><br>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($debug_info): ?>
            <div class="debug-box">
                <strong>📋 DEBUG INFO:</strong><br>
                <?php echo $debug_info; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <p><strong>Amount:</strong> KES <?php echo number_format($amount, 2); ?></p>
            <p><strong>Reference:</strong> <?php echo $reference; ?></p>
            
            <label>Phone Number (9 digits):</label>
            <input type="text" name="phone" value="708374149" maxlength="9" pattern="[0-9]{9}" required>
            <small>+254 will be added automatically</small>
            
            <button type="submit">Send STK Push</button>
        </form>
    </div>
</body>
</html>