<?php
// Fix path issues by using absolute paths based on document root
$root_path = $_SERVER['DOCUMENT_ROOT'];

require_once $root_path . '/includes/config.php';
require_once $root_path . '/includes/db_connection.php';

class MpesaAPI {
    private $consumerKey;
    private $consumerSecret;
    private $shortcode;
    private $passkey;
    private $environment;
    private $db;
    
    /**
     * Constructor - loads M-Pesa credentials from database
     */
    public function __construct() {
        $this->db = Database::getInstance();
        $this->loadCredentialsFromDB();
    }
    
    /**
     * Load M-Pesa credentials from database settings
     */
    private function loadCredentialsFromDB() {
        try {
            // Fetch all M-Pesa related settings in one query
            $query = "SELECT setting_key, setting_value FROM system_settings 
                      WHERE setting_key IN ('mpesa_consumer_key', 'mpesa_consumer_secret', 
                                           'mpesa_shortcode', 'mpesa_passkey', 'mpesa_environment')";
            $result = $this->db->query($query);
            
            $settings = [];
            while ($row = $result->fetch_assoc()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            
            // Set credentials from database with fallbacks to constants if not found
            $this->consumerKey = $settings['mpesa_consumer_key'] ?? MPESA_CONSUMER_KEY;
            $this->consumerSecret = $settings['mpesa_consumer_secret'] ?? MPESA_CONSUMER_SECRET;
            $this->shortcode = $settings['mpesa_shortcode'] ?? MPESA_BUSINESS_SHORTCODE;
            $this->passkey = $settings['mpesa_passkey'] ?? MPESA_PASSKEY;
            $this->environment = $settings['mpesa_environment'] ?? MPESA_ENVIRONMENT;
            
        } catch (Exception $e) {
            // Fallback to constants if database query fails
            error_log("Failed to load M-Pesa credentials from DB: " . $e->getMessage());
            $this->consumerKey = defined('MPESA_CONSUMER_KEY') ? MPESA_CONSUMER_KEY : '';
            $this->consumerSecret = defined('MPESA_CONSUMER_SECRET') ? MPESA_CONSUMER_SECRET : '';
            $this->shortcode = defined('MPESA_BUSINESS_SHORTCODE') ? MPESA_BUSINESS_SHORTCODE : '174379';
            $this->passkey = defined('MPESA_PASSKEY') ? MPESA_PASSKEY : '';
            $this->environment = defined('MPESA_ENVIRONMENT') ? MPESA_ENVIRONMENT : 'sandbox';
        }
    }
    
    /**
     * Reload credentials from database (useful after settings update)
     */
    public function reloadCredentials() {
        $this->loadCredentialsFromDB();
    }
    
    /**
     * Get current credentials (for debugging)
     */
    public function getCredentials() {
        return [
            'consumer_key' => substr($this->consumerKey, 0, 10) . '...',
            'consumer_secret' => substr($this->consumerSecret, 0, 10) . '...',
            'shortcode' => $this->shortcode,
            'environment' => $this->environment,
            'passkey_set' => !empty($this->passkey)
        ];
    }
    
    /**
     * Update M-Pesa credentials in database
     * @param array $credentials Associative array of credentials to update
     * @return bool Success status
     */
    public function updateCredentials($credentials) {
        try {
            foreach ($credentials as $key => $value) {
                if (in_array($key, ['mpesa_consumer_key', 'mpesa_consumer_secret', 
                                     'mpesa_shortcode', 'mpesa_passkey', 'mpesa_environment'])) {
                    
                    $stmt = $this->db->prepare("UPDATE system_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
                    $stmt->bind_param("ss", $value, $key);
                    $stmt->execute();
                    
                    if ($stmt->affected_rows === 0) {
                        // Insert if not exists
                        $insertStmt = $this->db->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
                        $insertStmt->bind_param("ss", $key, $value);
                        $insertStmt->execute();
                    }
                }
            }
            
            // Reload credentials after update
            $this->reloadCredentials();
            
            // Log the update
            if (isset($_SESSION['user_id'])) {
                $this->logActivity('mpesa_credentials_updated', 'M-Pesa credentials updated via admin');
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Failed to update M-Pesa credentials: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Test M-Pesa connection with current credentials
     * @return array Connection test results
     */
    public function testConnection() {
        try {
            $token = $this->getAccessToken();
            return [
                'success' => !empty($token),
                'message' => !empty($token) ? 'Connection successful' : 'Failed to get access token',
                'token_preview' => !empty($token) ? substr($token, 0, 20) . '...' : null
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Log activity to database
     */
    private function logActivity($action, $details) {
        if (isset($_SESSION['user_id'])) {
            $stmt = $this->db->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $stmt->bind_param("isss", $_SESSION['user_id'], $action, $details, $ip);
            $stmt->execute();
        }
    }
    
    /**
     * Get access token from Safaricom API - with improved error handling
     */
    private function getAccessToken() {
        $url = $this->getBaseURL() . '/oauth/v1/generate?grant_type=client_credentials';
        
        $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception('cURL Error getting token: ' . $curlError . ' (Errno: ' . $curlErrno . ')');
        }
        
        if ($httpCode !== 200) {
            throw new Exception('Failed to get access token. HTTP Code: ' . $httpCode . ' Response: ' . $response);
        }
        
        $data = json_decode($response, true);
        
        if (!isset($data['access_token'])) {
            throw new Exception('No access token in response');
        }
        
        return $data['access_token'];
    }
    
    /**
     * Get base URL based on environment
     */
    private function getBaseURL() {
        if ($this->environment === 'sandbox') {
            return 'https://sandbox.safaricom.co.ke';
        }
        return 'https://api.safaricom.co.ke';
    }
    
    /**
     * Generate timestamp for M-Pesa API
     */
    private function generateTimestamp() {
        return date('YmdHis');
    }
    
    /**
     * Generate password for M-Pesa API
     */
    private function generatePassword($timestamp) {
        $data = $this->shortcode . $this->passkey . $timestamp;
        return base64_encode($data);
    }
    
    /**
     * Format phone number properly for M-Pesa
     */
    private function formatPhoneNumber($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Convert 0XXXXXXXX to 254XXXXXXXX
        if (substr($phone, 0, 1) == '0' && strlen($phone) == 10) {
            $phone = '254' . substr($phone, 1);
        }
        // Convert 7XXXXXXXX to 2547XXXXXXXX
        else if (substr($phone, 0, 1) == '7' && strlen($phone) == 9) {
            $phone = '254' . $phone;
        }
        // Already in 254 format - ensure it's 12 digits
        else if (substr($phone, 0, 3) == '254' && strlen($phone) == 12) {
            // Perfect format
        }
        // Try to clean up any other format
        else {
            // If it starts with 254 but wrong length, fix it
            if (substr($phone, 0, 3) == '254') {
                $phone = '254' . substr($phone, 3, 9);
            }
            // If it's 9 digits, add 254
            else if (strlen($phone) == 9) {
                $phone = '254' . $phone;
            }
        }
        
        // Ensure it's exactly 12 digits
        if (strlen($phone) !== 12) {
            throw new Exception('Invalid phone number format. Must be 12 digits (2547XXXXXXXX). Received: ' . $phone);
        }
        
        return $phone;
    }
    
    /**
     * Check if transaction_desc column exists in database
     */
    private function hasTransactionDescColumn() {
        $result = $this->db->query("SHOW COLUMNS FROM mpesa_transactions LIKE 'transaction_desc'");
        return $result && $result->num_rows > 0;
    }
    
    /**
     * Initiate STK Push - with improved error handling and timeout management
     */
    public function stkPush($phone, $amount, $accountReference, $transactionDesc, $userId = null) {
        try {
            // Format phone number properly
            $phone = $this->formatPhoneNumber($phone);
            
            // Get access token
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                throw new Exception('Failed to get access token');
            }
            
            // Generate timestamp and password
            $timestamp = $this->generateTimestamp();
            $password = $this->generatePassword($timestamp);
            
            // Prepare request body as an array
            $request_body = [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => intval($amount),
                'PartyA' => $phone,
                'PartyB' => $this->shortcode,
                'PhoneNumber' => $phone,
                'CallBackURL' => MPESA_CALLBACK_URL,
                'AccountReference' => substr($accountReference, 0, 12),
                'TransactionDesc' => substr($transactionDesc, 0, 13)
            ];
            
            // Log the request for debugging
            error_log("STK Push Request: " . json_encode($request_body));
            
            $url = $this->getBaseURL() . '/mpesa/stkpush/v1/processrequest';
            
            // Initialize cURL with increased timeouts
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $accessToken
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request_body));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 45);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            $curlErrno = curl_errno($ch);
            
            curl_close($ch);
            
            // Check for cURL errors
            if ($curlError) {
                throw new Exception('cURL Error: ' . $curlError . ' (Errno: ' . $curlErrno . ')');
            }
            
            // Log response
            error_log("STK Push Response Code: " . $httpCode);
            error_log("STK Push Response Body: " . $response);
            
            // Parse response
            $result = json_decode($response, true);
            
            // Handle non-200 responses
            if ($httpCode !== 200) {
                $errorMessage = isset($result['errorMessage']) ? $result['errorMessage'] : 
                               (isset($result['errorCode']) ? $result['errorCode'] : 
                               'HTTP Code: ' . $httpCode);
                throw new Exception('STK Push failed: ' . $errorMessage);
            }
            
            // Check for error in response body
            if (isset($result['ResponseCode']) && $result['ResponseCode'] !== '0') {
                throw new Exception('STK Push failed: ' . ($result['ResponseDescription'] ?? 'Unknown error'));
            }
            
            // Save transaction to database
            if (isset($result['MerchantRequestID'])) {
                $hasDescColumn = $this->hasTransactionDescColumn();
                
                if ($hasDescColumn) {
                    $stmt = $this->db->prepare("
                        INSERT INTO mpesa_transactions 
                        (merchant_request_id, checkout_request_id, user_id, phone, amount, account_reference, transaction_desc, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    
                    $stmt->bind_param(
                        "ssissss",
                        $result['MerchantRequestID'],
                        $result['CheckoutRequestID'],
                        $userId,
                        $phone,
                        $amount,
                        $accountReference,
                        $transactionDesc
                    );
                } else {
                    $stmt = $this->db->prepare("
                        INSERT INTO mpesa_transactions 
                        (merchant_request_id, checkout_request_id, user_id, phone, amount, account_reference, status) 
                        VALUES (?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    
                    $stmt->bind_param(
                        "ssisss",
                        $result['MerchantRequestID'],
                        $result['CheckoutRequestID'],
                        $userId,
                        $phone,
                        $amount,
                        $accountReference
                    );
                }
                
                if (!$stmt->execute()) {
                    error_log("Failed to save transaction: " . $stmt->error);
                }
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("STK Push Exception: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Handle M-Pesa callback
     */
    public function handleCallback($data) {
        if (!isset($data['Body']['stkCallback'])) {
            return false;
        }
        
        $callback = $data['Body']['stkCallback'];
        $merchantRequestID = $callback['MerchantRequestID'];
        $checkoutRequestID = $callback['CheckoutRequestID'];
        $resultCode = $callback['ResultCode'];
        $resultDesc = $callback['ResultDesc'];
        
        // Log callback for debugging
        error_log("M-Pesa Callback received: " . json_encode($callback));
        
        // Update transaction status
        if ($resultCode == 0) {
            // Successful transaction
            $metadata = $callback['CallbackMetadata']['Item'];
            $mpesaReceipt = '';
            $transactionDate = '';
            
            foreach ($metadata as $item) {
                if ($item['Name'] == 'MpesaReceiptNumber') {
                    $mpesaReceipt = $item['Value'];
                }
                if ($item['Name'] == 'TransactionDate') {
                    $transactionDate = $item['Value'];
                }
            }
            
            $stmt = $this->db->prepare("
                UPDATE mpesa_transactions 
                SET status = 'completed', mpesa_receipt = ?, transaction_date = ? 
                WHERE merchant_request_id = ?
            ");
            $stmt->bind_param("sss", $mpesaReceipt, $transactionDate, $merchantRequestID);
            $stmt->execute();
            
            // Find and update related order/reservation
            $this->updateRelatedRecord($merchantRequestID, $mpesaReceipt);
            
        } else {
            // Failed transaction
            $stmt = $this->db->prepare("
                UPDATE mpesa_transactions 
                SET status = 'failed', result_desc = ? 
                WHERE merchant_request_id = ?
            ");
            $stmt->bind_param("ss", $resultDesc, $merchantRequestID);
            $stmt->execute();
        }
        
        return true;
    }
    
    /**
     * Update related order/reservation after successful payment
     */
    private function updateRelatedRecord($merchantRequestID, $mpesaReceipt) {
        // Get the transaction
        $stmt = $this->db->prepare("SELECT * FROM mpesa_transactions WHERE merchant_request_id = ?");
        $stmt->bind_param("s", $merchantRequestID);
        $stmt->execute();
        $result = $stmt->get_result();
        $transaction = $result->fetch_assoc();
        
        if (!$transaction) return;
        
        // Check if it's a booking payment
        if (strpos($transaction['account_reference'], 'BOOKING') === 0) {
            $bookingId = str_replace('BOOKING', '', $transaction['account_reference']);
            $stmt = $this->db->prepare("
                UPDATE reservations 
                SET payment_status = 'paid', mpesa_transaction_id = ? 
                WHERE id = ?
            ");
            $stmt->bind_param("si", $mpesaReceipt, $bookingId);
            $stmt->execute();
        }
        
        // Check if it's an order payment
        if (strpos($transaction['account_reference'], 'ORDER') === 0) {
            $orderNumber = str_replace('ORDER', '', $transaction['account_reference']);
            $stmt = $this->db->prepare("
                UPDATE orders 
                SET payment_status = 'paid', mpesa_transaction_id = ? 
                WHERE order_number = ?
            ");
            $stmt->bind_param("ss", $mpesaReceipt, $orderNumber);
            $stmt->execute();
        }
    }
}
?>