<?php
require_once '../includes/session.php';
$session->requireRole(['waiter', 'manager', 'admin']);

$db = Database::getInstance();
$message = '';
$error = '';

// Get order ID from URL - ensure it's an integer
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// If no order ID, show order selection page
if ($order_id == 0) {
    // Get all unpaid orders
    $orders = $db->query("
        SELECT o.*, t.table_number, u.full_name as customer_name,
               COUNT(oi.id) as item_count,
               u.phone as customer_phone
        FROM orders o
        LEFT JOIN tables t ON o.table_id = t.id
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.payment_status != 'paid'
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    
    // Check if query succeeded
    if (!$orders) {
        $error = "Database error: " . $db->error();
    }
} else {
    // Get specific order details
    $order_stmt = $db->prepare("
        SELECT o.*, t.table_number, u.full_name, u.email, u.phone as customer_phone
        FROM orders o
        LEFT JOIN tables t ON o.table_id = t.id
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ?
    ");
    
    if (!$order_stmt) {
        header('Location: billing.php?error=db_error');
        exit();
    }
    
    $order_stmt->bind_param("i", $order_id);
    $order_stmt->execute();
    $result = $order_stmt->get_result();
    
    if ($result->num_rows === 0) {
        header('Location: billing.php?error=order_not_found');
        exit();
    }
    
    $order = $result->fetch_assoc();

    // Get order items
    $items_stmt = $db->prepare("
        SELECT oi.*, mi.name 
        FROM order_items oi 
        JOIN menu_items mi ON oi.menu_item_id = mi.id 
        WHERE oi.order_id = ?
    ");
    $items_stmt->bind_param("i", $order_id);
    $items_stmt->execute();
    $items = $items_stmt->get_result();

    // Calculate totals
    $subtotal = 0;
    $items_array = [];
    while ($item = $items->fetch_assoc()) {
        $subtotal += $item['subtotal'];
        $items_array[] = $item;
    }
    
    // Tax rate from settings (default 16%)
    $tax_rate = 16;
    $tax = $subtotal * ($tax_rate / 100);
    $total = $subtotal + $tax;

    // Process payment
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
        $payment_method = $_POST['payment_method'];
        $amount_paid = floatval($_POST['amount_paid'] ?? $total);
        $mpesa_phone = $_POST['mpesa_phone'] ?? '';

        if ($payment_method === 'mpesa') {
            // Validate phone number
            if (empty($mpesa_phone) || strlen($mpesa_phone) !== 9) {
                $error = "Please enter a valid 9-digit phone number";
            } else {
                // Process M-Pesa payment
                require_once '../api/mpesa.php';
                $mpesa = new MpesaAPI();
                
                try {
                    $result = $mpesa->stkPush(
                        '254' . $mpesa_phone,
                        $amount_paid,
                        'ORDER' . $order['order_number'],
                        'Restaurant Bill Payment',
                        $session->getUserId()
                    );
                    
                    $_SESSION['payment_pending'] = $result['MerchantRequestID'];
                    $message = "✅ STK Push sent to " . $mpesa_phone . ". Please check your phone.";
                } catch (Exception $e) {
                    $error = "M-Pesa Error: " . $e->getMessage();
                }
            }
        } elseif ($payment_method === 'cash') {
            // Process cash payment
            $update = $db->prepare("
                UPDATE orders 
                SET payment_status = 'paid', 
                    payment_method = 'cash',
                    status = 'completed' 
                WHERE id = ?
            ");
            $update->bind_param("i", $order_id);
            
            if ($update->execute()) {
                // Update table status if it's a dine-in order
                if ($order['table_id']) {
                    $table_stmt = $db->prepare("UPDATE tables SET status = 'available' WHERE id = ?");
                    $table_stmt->bind_param("i", $order['table_id']);
                    $table_stmt->execute();
                }
                
                $message = "✅ Cash payment recorded successfully. Bill closed.";
                $session->logActivity('payment_processed', "Cash payment for Order #" . $order['order_number']);
            } else {
                $error = "❌ Error processing payment";
            }
        }
    }
}

// Check for error messages in URL
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'order_not_found') {
        $error = "❌ Order not found. Please select a valid order.";
    } elseif ($_GET['error'] === 'db_error') {
        $error = "❌ Database error. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .billing-container {
            padding: 80px 20px 40px;
        }
        .bill-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .order-select-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 4px solid #667eea;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .order-select-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .order-select-card a {
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .bill-header {
            border-bottom: 2px dashed #dee2e6;
            padding-bottom: 20px;
            margin-bottom: 20px;
            text-align: center;
        }
        .restaurant-name {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
        }
        .payment-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px dashed #dee2e6;
        }
        .payment-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .payment-tab {
            flex: 1;
            padding: 12px;
            text-align: center;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        .payment-tab.active {
            border-color: #667eea;
            background: #f0f5ff;
        }
        .payment-tab.mpesa.active {
            border-color: #4BB543;
            background: #f0fff4;
        }
        .payment-tab.cash.active {
            border-color: #28a745;
            background: #f0fff4;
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
        .btn-mpesa {
            background: #4BB543;
            color: white;
            border: none;
            padding: 12px;
            font-size: 1.1rem;
            width: 100%;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-mpesa:hover {
            background: #3a9435;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 181, 67, 0.4);
        }
        .btn-cash {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px;
            font-size: 1.1rem;
            width: 100%;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-cash:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        .empty-state {
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 60px 20px;
            text-align: center;
            color: white;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        .instruction-box {
            background: #e7f3ff;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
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
        .debug-box {
            background: #1e1e1e;
            color: #00ff00;
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            margin: 20px 0;
            white-space: pre-wrap;
            word-break: break-word;
            max-height: 300px;
            overflow-y: auto;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white;
            }
            .bill-card {
                box-shadow: none;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-shield-fill-check me-2"></i>
                Dining Forge
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">
                            <i class="bi bi-list-task"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tables.php">
                            <i class="bi bi-table"></i> Tables
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="billing.php">
                            <i class="bi bi-receipt"></i> Billing
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="billing-container">
        <div class="container">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="text-white">💰 Billing</h2>
                <a href="orders.php" class="btn btn-light">
                    <i class="bi bi-arrow-left"></i> Back to Orders
                </a>
            </div>

            <!-- Error Message -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill"></i> <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($order_id == 0): ?>
                <!-- Order Selection Page -->
                <h3 class="text-white mb-3">Select Order to Bill</h3>
                
                <?php if (isset($orders) && $orders->num_rows > 0): ?>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                        <div class="order-select-card">
                            <a href="?order_id=<?php echo $order['id']; ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="mb-1">Order #<?php echo $order['order_number']; ?></h5>
                                        <p class="mb-0 text-muted">
                                            <i class="bi bi-person"></i> <?php echo $order['customer_name'] ?? 'Walk-in'; ?> |
                                            <?php if ($order['table_number']): ?>
                                                <i class="bi bi-table"></i> Table <?php echo $order['table_number']; ?> |
                                            <?php endif; ?>
                                            <i class="bi bi-clock"></i> <?php echo date('h:i A', strtotime($order['created_at'])); ?>
                                        </p>
                                        <?php if (!empty($order['customer_phone'])): ?>
                                            <small class="text-primary">
                                                <i class="bi bi-phone"></i> <?php echo $order['customer_phone']; ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <h5 class="text-primary">KES <?php echo number_format($order['total'], 2); ?></h5>
                                        <span class="badge bg-warning"><?php echo $order['item_count']; ?> items</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-receipt"></i>
                        <h4>No Orders to Bill</h4>
                        <p class="mb-3">All orders have been paid for</p>
                        <a href="orders.php" class="btn btn-light">Back to Orders</a>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <!-- Bill Display Page -->
                <div class="bill-card">
                    <!-- Bill Header -->
                    <div class="bill-header">
                        <div class="restaurant-name">Dining Forge</div>
                        <p class="text-muted">123 Restaurant Street, Nairobi</p>
                        <h4>INVOICE #<?php echo $order['order_number']; ?></h4>
                    </div>

                    <!-- Customer Info -->
                    <div class="row mb-4">
                        <div class="col-6">
                            <p class="mb-1"><strong>Customer:</strong> <?php echo $order['full_name'] ?? $order['customer_name'] ?? 'Guest'; ?></p>
                            <?php if (!empty($order['customer_phone'])): ?>
                                <p class="mb-1"><strong>Phone:</strong> <?php echo $order['customer_phone']; ?></p>
                            <?php endif; ?>
                            <?php if ($order['table_number']): ?>
                                <p class="mb-1"><strong>Table:</strong> <?php echo $order['table_number']; ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-6 text-end">
                            <p class="mb-1"><strong>Date:</strong> <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
                            <p class="mb-1"><strong>Status:</strong> 
                                <span class="badge bg-warning"><?php echo ucfirst($order['payment_status']); ?></span>
                            </p>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Price</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items_array as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                <td class="text-end">KES <?php echo number_format($item['price'], 2); ?></td>
                                <td class="text-end">KES <?php echo number_format($item['subtotal'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Subtotal:</th>
                                <th class="text-end">KES <?php echo number_format($subtotal, 2); ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Tax (16%):</th>
                                <th class="text-end">KES <?php echo number_format($tax, 2); ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Total:</th>
                                <th class="text-end text-primary">KES <?php echo number_format($total, 2); ?></th>
                            </tr>
                        </tfoot>
                    </table>

                    <?php if ($order['payment_status'] != 'paid'): ?>
                    <!-- Payment Section -->
                    <div class="payment-section no-print">
                        <h5 class="mb-3">Process Payment</h5>
                        
                        <!-- Payment Tabs -->
                        <div class="payment-tabs">
                            <div class="payment-tab mpesa active" onclick="showMpesaForm()" id="tab-mpesa">
                                <i class="bi bi-phone"></i> M-Pesa
                            </div>
                            <div class="payment-tab cash" onclick="showCashForm()" id="tab-cash">
                                <i class="bi bi-cash"></i> Cash
                            </div>
                        </div>

                        <!-- M-Pesa Form -->
                        <div id="mpesa-form">
                            <form method="POST">
                                <input type="hidden" name="process_payment" value="1">
                                <input type="hidden" name="payment_method" value="mpesa">
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Customer's M-Pesa Phone Number</label>
                                    <div class="phone-input-group">
                                        <span class="phone-prefix">+254</span>
                                        <input type="tel" 
                                               name="mpesa_phone" 
                                               class="phone-input" 
                                               placeholder="712345678" 
                                               pattern="[0-9]{9}" 
                                               maxlength="9"
                                               value="<?php echo !empty($order['customer_phone']) ? substr($order['customer_phone'], 3) : ''; ?>"
                                               required>
                                    </div>
                                    <small class="text-muted">Enter the 9-digit number (e.g., 712345678)</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Amount to Charge</label>
                                    <div class="input-group">
                                        <span class="input-group-text">KES</span>
                                        <input type="number" 
                                               name="amount_paid" 
                                               class="form-control" 
                                               value="<?php echo $total; ?>" 
                                               step="0.01" 
                                               min="0.01" 
                                               required>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn-mpesa" id="mpesaSubmitBtn">
                                    <i class="bi bi-send"></i> Send STK Push
                                </button>
                            </form>
                        </div>

                        <!-- Cash Form -->
                        <div id="cash-form" style="display: none;">
                            <form method="POST">
                                <input type="hidden" name="process_payment" value="1">
                                <input type="hidden" name="payment_method" value="cash">
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Amount Received</label>
                                    <div class="input-group">
                                        <span class="input-group-text">KES</span>
                                        <input type="number" 
                                               name="amount_paid" 
                                               class="form-control" 
                                               value="<?php echo $total; ?>" 
                                               step="0.01" 
                                               min="0.01" 
                                               required>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn-cash" id="cashSubmitBtn">
                                    <i class="bi bi-check-circle"></i> Confirm Cash Payment
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- Already Paid -->
                    <div class="alert alert-success text-center no-print">
                        <i class="bi bi-check-circle-fill"></i> This bill has been paid
                    </div>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-2 mt-4 no-print">
                        <button class="btn btn-secondary flex-fill" onclick="window.print()">
                            <i class="bi bi-printer"></i> Print Bill
                        </button>
                        <a href="billing.php" class="btn btn-outline-secondary flex-fill">
                            <i class="bi bi-arrow-left"></i> Back to Orders
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Show M-Pesa form
    function showMpesaForm() {
        document.getElementById('mpesa-form').style.display = 'block';
        document.getElementById('cash-form').style.display = 'none';
        
        // Update tab styling
        document.getElementById('tab-mpesa').classList.add('active');
        document.getElementById('tab-cash').classList.remove('active');
    }
    
    // Show Cash form
    function showCashForm() {
        document.getElementById('mpesa-form').style.display = 'none';
        document.getElementById('cash-form').style.display = 'block';
        
        // Update tab styling
        document.getElementById('tab-mpesa').classList.remove('active');
        document.getElementById('tab-cash').classList.add('active');
    }
    
    // Form validation for M-Pesa
    document.getElementById('mpesa-form')?.querySelector('form')?.addEventListener('submit', function(e) {
        const phone = document.querySelector('input[name="mpesa_phone"]').value;
        const submitBtn = document.getElementById('mpesaSubmitBtn');
        
        if (!phone || phone.length !== 9) {
            e.preventDefault();
            alert('Please enter a valid 9-digit phone number');
            return;
        }
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner"></span> Sending STK Push...';
    });
    
    // Form validation for Cash
    document.getElementById('cash-form')?.querySelector('form')?.addEventListener('submit', function(e) {
        const submitBtn = document.getElementById('cashSubmitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner"></span> Processing...';
    });
    
    // Auto-format phone input
    document.querySelector('input[name="mpesa_phone"]')?.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
    </script>
</body>
</html>