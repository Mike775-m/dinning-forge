<?php
// config.php - COMPLETE WORKING CONFIGURATION

// Session configuration - Check if session is not yet active before setting
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS in production
}

// Database configuration
define('DB_HOST', 'sql101.infinityfree.com');
define('DB_USER', 'if0_41399529');
define('DB_PASS', 'PrJ70zyvwAv');
define('DB_NAME', 'if0_41399529_forge_db');

// Application configuration
define('SITE_NAME', 'Dining Forge');
define('SITE_URL', '');
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/assets/images/');

// M-Pesa Configuration
define('MPESA_CALLBACK_URL', 'http://cenchmk001.infinityfree.me/api/mpesa_callback.php');
define('BOOKING_COMMITMENT_FEE_PERCENTAGE', 40);

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// M-Pesa Credentials
define('MPESA_CONSUMER_KEY', '8vakGnZJCvh02tpAZglCLkreOHMyKf3otFD5IbEU0wAyarXv');
define('MPESA_CONSUMER_SECRET', 'ER17UiWqR04EtEVnNwatzGep8B8AUQhPTGXorZgF1YcRG8SQNKBXGGd4XxZNMCiV');
define('MPESA_BUSINESS_SHORTCODE', '174379');
define('MPESA_PASSKEY', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');
define('MPESA_ENVIRONMENT', 'sandbox');

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Set timezone
date_default_timezone_set('Africa/Nairobi');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========== STAFF ACTIVITY LOGGING FUNCTIONS ==========

/**
 * Log staff activity
 * @param mysqli $conn Database connection
 * @param int $staff_id Staff ID
 * @param string $action Action performed
 * @param string|null $details Additional details
 * @return bool Success status
 */
function logStaffActivity($conn, $staff_id, $action, $details = null) {
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $sql = "INSERT INTO staff_activity (staff_id, action, ip_address, user_agent, details) 
            VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("issss", $staff_id, $action, $ip_address, $user_agent, $details);
        return $stmt->execute();
    }
    return false;
}

/**
 * Get staff activity logs
 * @param mysqli $conn Database connection
 * @param int $limit Number of records to return
 * @return array Array of activity logs
 */
function getStaffActivityLogs($conn, $limit = 100) {
    $sql = "SELECT a.id, s.name as staff_name, a.action, a.ip_address, a.details, a.created_at 
            FROM staff_activity a
            LEFT JOIN staff s ON a.staff_id = s.id
            ORDER BY a.created_at DESC
            LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    return $logs;
}

/**
 * Get recent staff activity (last 24 hours)
 * @param mysqli $conn Database connection
 * @return array Array of recent activities
 */
function getRecentStaffActivity($conn) {
    $sql = "SELECT a.id, s.name as staff_name, a.action, a.details, a.created_at 
            FROM staff_activity a
            LEFT JOIN staff s ON a.staff_id = s.id
            WHERE a.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY a.created_at DESC";
    
    $result = $conn->query($sql);
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    return $logs;
}

/**
 * Get staff activity count
 * @param mysqli $conn Database connection
 * @return array Counts of different activities
 */
function getActivityCounts($conn) {
    $counts = [
        'total' => 0,
        'logins' => 0,
        'menu_actions' => 0,
        'stock_actions' => 0
    ];
    
    // Total activities
    $result = $conn->query("SELECT COUNT(*) as total FROM staff_activity");
    $counts['total'] = $result->fetch_assoc()['total'];
    
    // Login activities
    $result = $conn->query("SELECT COUNT(*) as total FROM staff_activity WHERE action LIKE '%Logged In%'");
    $counts['logins'] = $result->fetch_assoc()['total'];
    
    // Menu actions
    $result = $conn->query("SELECT COUNT(*) as total FROM staff_activity WHERE action LIKE '%Menu%'");
    $counts['menu_actions'] = $result->fetch_assoc()['total'];
    
    // Stock actions
    $result = $conn->query("SELECT COUNT(*) as total FROM staff_activity WHERE action LIKE '%Stock%'");
    $counts['stock_actions'] = $result->fetch_assoc()['total'];
    
    return $counts;
}

// ========== CREATE ACTIVITY TABLE IF NOT EXISTS ==========

$table_check = $conn->query("SHOW TABLES LIKE 'staff_activity'");
if ($table_check->num_rows == 0) {
    $create_table = "CREATE TABLE IF NOT EXISTS staff_activity (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_staff_id (staff_id),
        INDEX idx_action (action),
        INDEX idx_created_at (created_at)
    )";
    
    if ($conn->query($create_table)) {
        // Table created successfully
        error_log("Staff activity table created successfully");
    }
}

// ========== CHECK IF STAFF TABLE HAS ACTIVITY COLUMN ==========

// Add activity tracking columns to staff table if they don't exist
$result = $conn->query("SHOW COLUMNS FROM staff LIKE 'last_login'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE staff ADD COLUMN last_login TIMESTAMP NULL");
    $conn->query("ALTER TABLE staff ADD COLUMN login_count INT DEFAULT 0");
}
?>