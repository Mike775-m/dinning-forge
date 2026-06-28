<?php
require_once 'includes/session.php';
$session->requireLogin();

// Redirect based on role
switch ($session->getUserRole()) {
    case 'admin':
        header('Location: admin/dashboard.php');
        break;
    case 'manager':
        header('Location: manager/dashboard.php');
        break;
    case 'waiter':
        header('Location: waiter/orders.php');
        break;
    default:
        header('Location: customer/menu.php');
}
exit();
?>