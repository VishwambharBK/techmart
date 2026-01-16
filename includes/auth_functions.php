<?php
require_once __DIR__ . '/../config/database.php';

function authenticate_admin($username, $password) {
    global $conn;
    
    $username = trim($username);
    
    $sql = "SELECT * FROM users WHERE username = ? AND role = 'admin' LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            return [
                'success' => true, 
                'message' => 'Login successful',
                'role' => $user['role']
            ];
        }
    }
    
    return ['success' => false, 'message' => 'Invalid admin credentials'];
}

function check_admin_session() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header('Location: login.php');
        exit;
    }
}

function is_logged_in() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user_id']);
}

?>
