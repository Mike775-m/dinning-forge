<?php
require_once 'db_connection.php';

function generateOTP($length = 6) {
    $otp = '';
    for ($i = 0; $i < $length; $i++) {
        $otp .= random_int(0, 9);
    }
    return $otp;
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function formatMoney($amount) {
    return 'KES ' . number_format($amount, 2);
}

function getTableStatus($status) {
    $badges = [
        'available' => 'success',
        'occupied' => 'danger',
        'reserved' => 'warning',
        'maintenance' => 'secondary'
    ];
    $badge = $badges[$status] ?? 'secondary';
    return "<span class='badge bg-{$badge}'>{$status}</span>";
}

function getOrderStatus($status) {
    $badges = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'preparing' => 'primary',
        'ready' => 'info',
        'served' => 'success',
        'completed' => 'success',
        'cancelled' => 'danger'
    ];
    $badge = $badges[$status] ?? 'secondary';
    return "<span class='badge bg-{$badge}'>{$status}</span>";
}

function uploadImage($file, $targetDir, $oldFile = null) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return $oldFile;
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG and PNG are allowed.');
    }
    
    if ($file['size'] > $maxSize) {
        throw new Exception('File too large. Maximum size is 5MB.');
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $targetPath = $targetDir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Failed to upload file.');
    }
    
    // Delete old file if exists
    if ($oldFile && file_exists($targetDir . $oldFile)) {
        unlink($targetDir . $oldFile);
    }
    
    return $filename;
}

function getStockAlert($menuItemId) {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT mi.*, sa.threshold 
        FROM menu_items mi 
        LEFT JOIN stock_alerts sa ON mi.id = sa.menu_item_id 
        WHERE mi.id = ?
    ");
    $stmt->bind_param("i", $menuItemId);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    
    if ($item && $item['threshold'] && $item['stock_quantity'] <= $item['threshold']) {
        return true;
    }
    return false;
}

function getAvailableTables($date, $time, $guests) {
    $db = Database::getInstance();
    
    $stmt = $db->prepare("
        SELECT t.* FROM tables t 
        WHERE t.capacity >= ? 
        AND t.status = 'available'
        AND t.id NOT IN (
            SELECT table_id FROM reservations 
            WHERE reservation_date = ? 
            AND reservation_time = ? 
            AND status IN ('confirmed', 'pending')
        )
        ORDER BY t.capacity ASC
    ");
    
    $stmt->bind_param("iss", $guests, $date, $time);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tables = [];
    while ($row = $result->fetch_assoc()) {
        $tables[] = $row;
    }
    
    return $tables;
}

function calculateCommitmentFee($amount) {
    return $amount * (BOOKING_COMMITMENT_FEE_PERCENTAGE / 100);
}

function getSalesReport($startDate = null, $endDate = null) {
    $db = Database::getInstance();
    
    if (!$startDate) $startDate = date('Y-m-d', strtotime('-30 days'));
    if (!$endDate) $endDate = date('Y-m-d');
    
    $stmt = $db->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as total_orders,
            SUM(total) as total_sales,
            AVG(total) as average_order,
            SUM(CASE WHEN payment_method = 'mpesa' THEN total ELSE 0 END) as mpesa_sales,
            SUM(CASE WHEN payment_method = 'cash' THEN total ELSE 0 END) as cash_sales
        FROM orders 
        WHERE DATE(created_at) BETWEEN ? AND ?
        AND status != 'cancelled'
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ");
    
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $report = [];
    while ($row = $result->fetch_assoc()) {
        $report[] = $row;
    }
    
    return $report;
}
?>