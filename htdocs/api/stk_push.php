<?php
require_once '../includes/session.php';
require_once '../includes/functions.php'; // Add for logging
require_once 'mpesa.php';
header('Content-Type: application/json');

// Set timezone
date_default_timezone_set('Africa/Nairobi');

// Enable error logging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to client
ini_set('log_errors', 1);
ini_set('error_log', '../logs/mpesa_errors.log');

/**
 * STK Push API Endpoint
 * Handles M-Pesa STK Push requests from the frontend
 */

// Check authentication
if (!$session->isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'error' => 'Not authenticated',
        'code' => 'AUTH_001'
    ]);
    exit();
}

// Get and validate input
$input = file_get_contents('php://input');
if (!$input) {
    echo json_encode([
        'success' => false, 
        'error' => 'No input data received',
        'code' => 'INPUT_001'
    ]);
    exit();
}

$data = json_decode($input, true);
if (!$data) {
    echo json_encode([
        'success' => false, 
        'error' => 'Invalid JSON data',
        'code' => 'JSON_001'
    ]);
    exit();
}

// Validate required fields
$required_fields = ['phone', 'amount', 'reference', 'description'];
$missing = [];

foreach ($required_fields as $field) {
    if (!isset($data[$field]) || empty(trim($data[$field]))) {
        $missing[] = $field;
    }
}

if (!empty($missing)) {
    echo json_encode([
        'success' => false,
        'error' => 'Missing required fields: ' . implode(', ', $missing),
        'code' => 'VALIDATION_001'
    ]);
    exit();
}

// Validate phone number
$phone = preg_replace('/[^0-9]/', '', $data['phone']);
if (strlen($phone) == 9) {
    $phone = '254' . $phone;
} elseif (strlen($phone) == 10 && substr($phone, 0, 1) == '0') {
    $phone = '254' . substr($phone, 1);
} elseif (strlen($phone) == 12 && substr($phone, 0, 3) == '254') {
    // Valid format
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid phone number. Use format: 0712345678 or 254712345678',
        'code' => 'PHONE_001'
    ]);
    exit();
}

// Validate amount
$amount = floatval($data['amount']);
if ($amount <= 0) {
    echo json_encode([
        'success' => false,
        'error' => 'Amount must be greater than 0',
        'code' => 'AMOUNT_001'
    ]);
    exit();
}

if ($amount > 150000) {
    echo json_encode([
        'success' => false,
        'error' => 'Amount exceeds maximum limit of KES 150,000',
        'code' => 'AMOUNT_002'
    ]);
    exit();
}

// Sanitize and prepare data
$request_data = [
    'phone' => $phone,
    'amount' => round($amount, 2), // Ensure 2 decimal places
    'reference' => substr(preg_replace('/[^A-Za-z0-9]/', '', $data['reference']), 0, 12),
    'description' => substr(htmlspecialchars($data['description']), 0, 20),
    'user_id' => $session->getUserId()
];

// Log the request (for debugging)
error_log("STK Push Request: " . json_encode([
    'phone' => substr($request_data['phone'], 0, 6) . '****', // Mask phone for privacy
    'amount' => $request_data['amount'],
    'reference' => $request_data['reference'],
    'user_id' => $request_data['user_id']
]));

try {
    // Initialize M-Pesa API
    $mpesa = new MpesaAPI();
    
    // Start timing
    $start_time = microtime(true);
    
    // Execute STK Push
    $result = $mpesa->stkPush(
        $request_data['phone'],
        $request_data['amount'],
        $request_data['reference'],
        $request_data['description'],
        $request_data['user_id']
    );
    
    // Calculate response time
    $response_time = round((microtime(true) - $start_time) * 1000, 2);
    
    // Log success
    error_log("STK Push Success: MerchantRequestID: " . ($result['MerchantRequestID'] ?? 'N/A') . 
              " | Time: {$response_time}ms");
    
    // Log activity
    if (method_exists($session, 'logActivity')) {
        $session->logActivity('mpesa_stk_push', "STK Push sent to " . substr($phone, 0, 6) . "****");
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'STK Push sent successfully. Check your phone to complete payment.',
        'data' => [
            'merchant_request_id' => $result['MerchantRequestID'] ?? null,
            'checkout_request_id' => $result['CheckoutRequestID'] ?? null,
            'response_code' => $result['ResponseCode'] ?? null,
            'response_description' => $result['ResponseDescription'] ?? null,
            'customer_message' => $result['CustomerMessage'] ?? null,
            'response_time_ms' => $response_time
        ]
    ]);
    
} catch (Exception $e) {
    // Log error
    error_log("STK Push Error: " . $e->getMessage() . " | User: " . $session->getUserId());
    
    // Determine error type for user-friendly message
    $error_message = $e->getMessage();
    $error_code = 'MPESA_001';
    $user_message = 'Payment request failed. ';
    
    if (strpos($error_message, 'timed out') !== false) {
        $user_message .= 'Network timeout. Please check your internet connection.';
        $error_code = 'TIMEOUT_001';
    } elseif (strpos($error_message, 'HTTP code: 400') !== false) {
        $user_message .= 'Invalid request. Please check your details.';
        $error_code = 'BAD_REQUEST_001';
    } elseif (strpos($error_message, 'access token') !== false) {
        $user_message .= 'Authentication failed. Please try again.';
        $error_code = 'AUTH_002';
    } elseif (strpos($error_message, 'phone number') !== false) {
        $user_message .= 'Invalid phone number format.';
        $error_code = 'PHONE_002';
    } else {
        $user_message .= 'Please try again or use another payment method.';
    }
    
    // Return error response
    http_response_code(200); // Always return 200 to frontend, but indicate error in body
    echo json_encode([
        'success' => false,
        'error' => $user_message,
        'code' => $error_code,
        'debug' => (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? $error_message : null
    ]);
}
?>