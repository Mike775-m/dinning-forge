<?php
require_once '../includes/session.php';
$session->requireRole(['admin']);

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit();
}

$db = Database::getInstance();
$stmt = $db->prepare("SELECT id, username, email, full_name, phone, role, is_active FROM users WHERE id = ?");
$stmt->bind_param("i", $_GET['id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

header('Content-Type: application/json');
echo json_encode($user);
?>