<?php
require_once '../includes/session.php';
$session->requireLogin();

// Check if we have booking or order data
if (!isset($_SESSION['booking_data']) && !isset($_SESSION['order_data'])) {
    $_SESSION['error'] = 'No payment data found';
    header('Location: menu.php');
    exit();
}

$type = $_GET['type'] ?? '';
$amount = 0;
$reference = '';
$description = '';
$booking_details = null;

// Set payment details based on type
if ($type === 'booking' && isset($_SESSION['booking_data'])) {
    $booking = $_SESSION['booking_data'];
    $amount = $booking['commitment_fee'];
    $reference = 'BOOK' . substr(time(), -8);
    $description = 'Table Booking';
    
    // Store booking details for display
    $booking_details = [
        'guests' => $booking['guests'],
        'date' => $booking['date'],
        'time' => $booking['time'],
        'table_number' => $booking['table_number'] ?? 'TBD',
        'actual_min_spend' => $booking['actual_min_spend'] ?? ($booking['guests'] * 1000),
        'commitment_fee' => $booking['commitment_fee'],
        'commitment_percentage' => 40
    ];
} elseif ($type === 'order' && isset($_SESSION['order_data'])) {
    $order = $_SESSION['order_data'];
    $amount = $order['total'];
    $reference = 'ORDER' . substr(time(), -8);
    $description = 'Food Order';
} else {
    $_SESSION['error'] = 'Invalid payment type';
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
    
    // Validate phone number
    if (empty($phone)) {
        $error = 'Please enter your M-Pesa phone number';
    } elseif (!preg_match('/^[0-9]{9}$/', $phone)) {
        $error = 'Please enter a valid 9-digit phone number';
    } else {
        // Format phone number for M-Pesa (add 254 prefix)
        $formattedPhone = '254' . $phone;
        
        try {
            // Amount must be integer for M-Pesa
            $intAmount = intval(round($amount));
            
            // Log attempt
            error_log("Attempting STK Push to $formattedPhone for KES $intAmount");
            
            $result = $mpesa->stkPush(
                $formattedPhone,
                $intAmount,
                $reference,
                $description,
                $session->getUserId()
            );
            
            if ($result && isset($result['MerchantRequestID'])) {
                $_SESSION['payment_request'] = $result['MerchantRequestID'];
                $_SESSION['payment_reference'] = $reference;
                
                // Clear booking/order data after successful request
                if ($type === 'booking') {
                    unset($_SESSION['booking_data']);
                } else {
                    unset($_SESSION['order_data']);
                }
                
                header('Location: payment_status.php?ref=' . $result['MerchantRequestID']);
                exit();
            } else {
                $error = 'Failed to initiate payment. Please try again.';
            }
        } catch (Exception $e) {
            // Get full error details
            $errorMessage = $e->getMessage();
            
            // Log full error for debugging
            error_log("=" . str_repeat("=", 50));
            error_log("PAYMENT ERROR - " . date('Y-m-d H:i:s'));
            error_log("Error Message: " . $errorMessage);
            error_log("Phone: " . $formattedPhone);
            error_log("Amount: " . $intAmount);
            error_log("Reference: " . $reference);
            error_log("=" . str_repeat("=", 50));
            
            // Store debug info for display
            $debug_info = $errorMessage;
            $error = "Payment failed: " . $errorMessage;
        }
    }
}

// Get current ngrok status for debugging (optional)
$ngrok_running = false;
$ch = curl_init('http://127.0.0.1:4040/api/tunnels');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 2);
$ngrok_response = curl_exec($ch);
if ($ngrok_response) {
    $ngrok_data = json_decode($ngrok_response, true);
    $ngrok_running = isset($ngrok_data['tunnels']) && count($ngrok_data['tunnels']) > 0;
}
curl_close($ch);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .payment-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 550px;
            width: 100%;
        }
        .mpesa-logo {
            background: #4BB543;
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
        }
        .mpesa-logo i {
            font-size: 3rem;
        }
        .amount-display {
            font-size: 2.5rem;
            font-weight: bold;
            color: #28a745;
            text-align: center;
            margin: 20px 0;
        }
        .payment-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            color: #6c757d;
            font-weight: 500;
        }
        .detail-value {
            font-weight: 600;
            color: #333;
        }
        
        /* Booking Summary Styles */
        .booking-summary {
            background: #e3f2fd;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
        }
        .summary-title {
            font-weight: bold;
            color: #0c5460;
            margin-bottom: 10px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
        }
        .summary-label {
            color: #495057;
        }
        .summary-value {
            font-weight: 600;
            color: #0c5460;
        }
        .fee-highlight {
            background: #d4edda;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .fee-note {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .btn-mpesa {
            background: #4BB543;
            color: white;
            border: none;
            padding: 15px;
            font-size: 1.2rem;
            width: 100%;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-mpesa:hover:not(:disabled) {
            background: #3a9435;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 181, 67, 0.4);
        }
        .btn-mpesa:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .phone-input-group {
            display: flex;
            align-items: center;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            overflow: hidden;
        }
        .phone-prefix {
            background: #e9ecef;
            padding: 12px 15px;
            font-weight: 600;
            color: #495057;
        }
        .phone-input {
            flex: 1;
            border: none;
            padding: 12px 15px;
            outline: none;
        }
        .phone-input:focus {
            background-color: #f8f9fa;
        }
        .alert {
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            border-left-width: 4px;
        }
        .alert-danger {
            background-color: #fff5f5;
            border-left-color: #dc3545;
            color: #721c24;
        }
        .alert-warning {
            background-color: #fff9e6;
            border-left-color: #ffc107;
            color: #856404;
        }
        .alert-success {
            background-color: #f0fff4;
            border-left-color: #28a745;
            color: #155724;
        }
        .alert-info {
            background-color: #e7f3ff;
            border-left-color: #2196f3;
            color: #0c5460;
        }
        .spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 8px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .troubleshoot-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            font-size: 0.9rem;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-online {
            background: #d4edda;
            color: #155724;
        }
        .status-offline {
            background: #f8d7da;
            color: #721c24;
        }
        @media (max-width: 768px) {
            .payment-card {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="payment-card">
        <div class="mpesa-logo">
            <i class="bi bi-phone"></i>
            <h3 class="mt-2 mb-0">Lipa Na M-Pesa</h3>
        </div>
        
        <div class="text-center mb-4">
            <h5 class="text-muted">Payment Summary</h5>
            <?php if (!$ngrok_running): ?>
            <div class="mt-2">
                <span class="status-badge status-offline">
                    <i class="bi bi-exclamation-triangle"></i> Tunnel Status: Check
                </span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Payment Details -->
        <div class="payment-details">
            <div class="detail-row">
                <span class="detail-label">Reference:</span>
                <span class="detail-value"><?php echo htmlspecialchars($reference); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Type:</span>
                <span class="detail-value"><?php echo ucfirst($type); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Description:</span>
                <span class="detail-value"><?php echo $description; ?></span>
            </div>
        </div>
        
        <!-- Booking Summary (if this is a booking payment) -->
        <?php if ($type === 'booking' && $booking_details): ?>
        <div class="booking-summary">
            <div class="summary-title">
                <i class="bi bi-calendar-check"></i> Booking Details
            </div>
            <div class="summary-row">
                <span class="summary-label">Date:</span>
                <span class="summary-value"><?php echo date('F j, Y', strtotime($booking_details['date'])); ?></span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Time:</span>
                <span class="summary-value"><?php echo date('h:i A', strtotime($booking_details['time'])); ?></span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Guests:</span>
                <span class="summary-value"><?php echo $booking_details['guests']; ?> people</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Table:</span>
                <span class="summary-value">Table <?php echo $booking_details['table_number']; ?></span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Minimum Spend:</span>
                <span class="summary-value">KES <?php echo number_format($booking_details['actual_min_spend'], 2); ?></span>
            </div>
            
            <div class="fee-highlight">
                <div class="summary-row">
                    <span class="summary-label">Commitment Fee (<?php echo $booking_details['commitment_percentage']; ?>%):</span>
                    <span class="summary-value text-success fw-bold">KES <?php echo number_format($amount, 2); ?></span>
                </div>
                <div class="fee-note">
                    <i class="bi bi-info-circle"></i> This fee will be deducted from your final bill
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Amount Display -->
        <div class="amount-display">
            KES <?php echo number_format($amount, 2); ?>
        </div>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo $error; ?>
            </div>
            
            <!-- Show debug info in development -->
            <?php if (!empty($debug_info) && defined('ENVIRONMENT') && ENVIRONMENT === 'development'): ?>
            <div class="alert alert-warning small">
                <strong>Debug Info:</strong><br>
                <code><?php echo htmlspecialchars($debug_info); ?></code>
            </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <!-- Success Message -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <!-- Payment Form -->
        <form method="POST" action="" id="paymentForm">
            <div class="mb-4">
                <label class="form-label fw-bold">M-Pesa Phone Number</label>
                <div class="phone-input-group">
                    <span class="phone-prefix">+254</span>
                    <input type="tel" 
                           name="phone" 
                           class="phone-input" 
                           placeholder="712345678" 
                           pattern="[0-9]{9}" 
                           maxlength="9"
                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '708374149'; ?>"
                           required
                           autocomplete="off">
                </div>
                <div class="form-text">
                    <i class="bi bi-info-circle"></i> 
                    Enter the 9-digit M-Pesa registered number (e.g., 708374149)
                </div>
            </div>
            
            <button type="submit" class="btn-mpesa" id="submitBtn">
                <i class="bi bi-send"></i> Send STK Push
            </button>
        </form>
        
        <div class="text-center mt-4">
            <a href="menu.php" class="text-decoration-none">
                <i class="bi bi-arrow-left"></i> Back to Menu
            </a>
        </div>

        <!-- Troubleshooting Guide -->
        <div class="troubleshoot-box">
            <h6><i class="bi bi-question-circle"></i> Need Help?</h6>
            <ul class="small mb-0 ps-3">
                <li>You'll receive an STK push on your phone</li>
                <li>Enter your M-Pesa PIN to complete payment</li>
                <li>The <?php echo $type === 'booking' ? 'commitment fee' : 'amount'; ?> will be processed immediately</li>
                <?php if ($type === 'booking'): ?>
                <li>Your table is reserved once payment is confirmed</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <script>
    document.getElementById('paymentForm')?.addEventListener('submit', function(e) {
        const phone = document.querySelector('input[name="phone"]').value;
        const submitBtn = document.getElementById('submitBtn');
        
        // Validate phone number
        if (!phone || phone.length !== 9) {
            e.preventDefault();
            alert('Please enter a valid 9-digit phone number');
            return;
        }
        
        // Disable button to prevent double submission
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner"></span> Sending STK Push...';
    });

    // Auto-format phone number input
    document.querySelector('input[name="phone"]')?.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
    </script>
</body>
</html>