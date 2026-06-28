<?php
function generateOTP() {
    return sprintf("%06d", mt_rand(1, 999999));
}

function sendOTP($phone, $otp) {
    // In production, integrate with SMS gateway
    // For demo, we'll just log it
    error_log("OTP for $phone: $otp");
    return true;
}

function verifyOTP($inputOTP, $sessionOTP) {
    return $inputOTP === $sessionOTP;
}

function checkPermission($requiredRole) {
    global $session;
    
    if (!$session->isLoggedIn()) {
        return false;
    }
    
    $userRole = $session->getUserRole();
    
    $permissions = [
        'admin' => ['admin', 'manager', 'waiter', 'customer'],
        'manager' => ['manager', 'waiter'],
        'waiter' => ['waiter'],
        'customer' => ['customer']
    ];
    
    return in_array($userRole, $permissions[$requiredRole] ?? []);
}
?>