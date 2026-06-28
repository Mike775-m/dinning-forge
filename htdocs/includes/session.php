<?php
session_start();
require_once 'db_connection.php';

class Session {
    private $db;
    private $user = null;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->checkLogin();
    }
    
    private function checkLogin() {
        if (isset($_SESSION['user_id'])) {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $this->user = $result->fetch_assoc();
            } else {
                $this->logout();
            }
        }
    }
    
    public function isLoggedIn() {
        return $this->user !== null;
    }
    
    public function getUser() {
        return $this->user;
    }
    
    public function getUserId() {
        return $this->user ? $this->user['id'] : null;
    }
    
    public function getUserRole() {
        return $this->user ? $this->user['role'] : null;
    }
    
    public function hasRole($roles) {
        if (!$this->user) return false;
        if (is_array($roles)) {
            return in_array($this->user['role'], $roles);
        }
        return $this->user['role'] === $roles;
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: ' . SITE_URL . 'login.php');
            exit();
        }
    }
    
    public function requireRole($roles) {
        $this->requireLogin();
        if (!$this->hasRole($roles)) {
            header('Location: ' . SITE_URL . 'dashboard.php');
            exit();
        }
    }
    
    public function login($userId) {
        $_SESSION['user_id'] = $userId;
        $this->updateLastLogin($userId);
        $this->logActivity('login', 'User logged in');
        $this->checkLogin();
    }
    
    public function logout() {
        if ($this->user) {
            $this->logActivity('logout', 'User logged out');
        }
        $_SESSION = array();
        session_destroy();
        $this->user = null;
    }
    
    private function updateLastLogin($userId) {
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    }
    
    public function logActivity($action, $details = null) {
        if (!$this->user) return;
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = $this->db->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $this->user['id'], $action, $details, $ip);
        $stmt->execute();
    }
}

$session = new Session();
?>