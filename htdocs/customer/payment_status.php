<?php
require_once '../includes/session.php';
$session->requireLogin();

$db = Database::getInstance();
$merchantRequestID = $_GET['ref'] ?? $_SESSION['payment_request'] ?? '';

if (empty($merchantRequestID)) {
    header('Location: menu.php');
    exit();
}

// Get transaction from database
$stmt = $db->prepare("
    SELECT t.*, o.order_number, o.status as order_status, o.payment_status 
    FROM mpesa_transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    WHERE t.merchant_request_id = ?
");
$stmt->bind_param("s", $merchantRequestID);
$stmt->execute();
$transaction = $stmt->get_result()->fetch_assoc();

// If not found in mpesa_transactions, check if it's in session
if (!$transaction && isset($_SESSION['payment_request'])) {
    // Create a temporary transaction display from session
    $tempTransaction = [
        'merchant_request_id' => $_SESSION['payment_request'],
        'amount' => $_SESSION['payment_amount'] ?? 0,
        'status' => 'pending',
        'account_reference' => $_SESSION['payment_reference'] ?? '',
        'created_at' => date('Y-m-d H:i:s')
    ];
    $transaction = $tempTransaction;
    $is_temp = true;
}

// Check if this is a booking payment
$is_booking = (strpos($transaction['account_reference'] ?? '', 'BOOK') === 0);

// Get booking data if available
$booking_data = null;
if ($is_booking && isset($_SESSION['booking_data'])) {
    $booking_data = $_SESSION['booking_data'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status - Dining Forge</title>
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
        .status-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 100%;
            text-align: center;
        }
        .status-icon {
            font-size: 5rem;
            margin-bottom: 20px;
        }
        .status-pending { color: #ffc107; }
        .status-success { color: #28a745; }
        .status-failed { color: #dc3545; }
        .btn-home {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
        .btn-home:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        .booking-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
            text-align: left;
        }
        .auto-redirect {
            margin-top: 20px;
            padding: 10px;
            background: #e7f3ff;
            border-radius: 5px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="status-card">
        <?php if (!$transaction): ?>
            <!-- Transaction Not Found -->
            <div class="status-icon text-danger">❓</div>
            <h2 class="mb-3">Transaction Not Found</h2>
            <p class="text-muted mb-4">We couldn't find your payment record.</p>
            <a href="menu.php" class="btn-home">Back to Menu</a>
            
        <?php elseif ($transaction['status'] == 'pending' || isset($is_temp)): ?>
            <!-- Pending Payment -->
            <div class="status-icon status-pending">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <h2 class="mb-3">Payment Pending</h2>
            <p class="text-muted mb-4">Please check your phone and enter your M-Pesa PIN to complete the payment.</p>
            
            <?php if ($booking_data): ?>
            <div class="booking-details">
                <h6>Booking Details</h6>
                <p class="mb-1">Date: <?php echo date('F j, Y', strtotime($booking_data['date'])); ?></p>
                <p class="mb-1">Time: <?php echo date('h:i A', strtotime($booking_data['time'])); ?></p>
                <p class="mb-1">Guests: <?php echo $booking_data['guests']; ?></p>
                <p class="mb-0">Table: <?php echo $booking_data['table_number'] ?? 'TBD'; ?></p>
            </div>
            <?php endif; ?>
            
            <div class="auto-redirect">
                <i class="bi bi-arrow-repeat me-2"></i>
                This page will automatically refresh to check payment status.
            </div>
            
            <script>
                // Auto-refresh every 5 seconds to check status
                setTimeout(() => {
                    location.reload();
                }, 5000);
            </script>
            
        <?php elseif ($transaction['status'] == 'completed'): ?>
            <!-- Successful Payment -->
            <div class="status-icon status-success">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <h2 class="mb-3">Payment Successful! 🎉</h2>
            <p class="text-muted mb-2">Your payment of <strong>KES <?php echo number_format($transaction['amount'], 2); ?></strong> has been received.</p>
            
            <?php if ($is_booking): ?>
                <p class="text-success mb-3">Your table has been reserved!</p>
                <?php if ($booking_data): ?>
                <div class="booking-details">
                    <h6>Booking Confirmed</h6>
                    <p class="mb-1">Date: <?php echo date('F j, Y', strtotime($booking_data['date'])); ?></p>
                    <p class="mb-1">Time: <?php echo date('h:i A', strtotime($booking_data['time'])); ?></p>
                    <p class="mb-1">Guests: <?php echo $booking_data['guests']; ?></p>
                    <p class="mb-0">Table: <?php echo $booking_data['table_number'] ?? 'TBD'; ?></p>
                </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($transaction['mpesa_receipt']): ?>
            <p class="small text-muted">Receipt: <?php echo $transaction['mpesa_receipt']; ?></p>
            <?php endif; ?>
            
            <div class="mt-4">
                <?php if ($is_booking): ?>
                    <a href="booking.php" class="btn-home me-2">View My Bookings</a>
                <?php else: ?>
                    <a href="orders.php" class="btn-home me-2">View My Orders</a>
                <?php endif; ?>
                <a href="menu.php" class="btn btn-outline-secondary">Back to Menu</a>
            </div>
            
        <?php else: ?>
            <!-- Failed Payment -->
            <div class="status-icon status-failed">
                <i class="bi bi-x-circle-fill"></i>
            </div>
            <h2 class="mb-3">Payment Failed</h2>
            <p class="text-muted mb-4"><?php echo $transaction['result_desc'] ?? 'Transaction was not completed.'; ?></p>
            <a href="menu.php" class="btn-home">Try Again</a>
        <?php endif; ?>
        
        <div class="mt-4 small text-muted">
            Reference: <?php echo $merchantRequestID; ?>
        </div>
    </div>
</body>
</html>