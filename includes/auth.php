<?php
require_once __DIR__ . '/../config/database.php';
require_once 'functions.php';

function register_user($conn, $username, $email, $password) {
    $username = trim($username);
    $email = trim($email);
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Check if username or email already exists
    $check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
    $check_stmt = $conn->prepare($check_sql);
    
    if (!$check_stmt) {
        return ['success' => false, 'message' => 'Database error: ' . $conn->error];
    }

    $check_stmt->bind_param("ss", $username, $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        $check_stmt->close();
        return ['success' => false, 'message' => 'Username or email already exists'];
    }
    $check_stmt->close();

    // Insert new user
    $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return ['success' => false, 'message' => 'Database error: ' . $conn->error];
    }

    $stmt->bind_param("sss", $username, $email, $hashed_password);

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'message' => 'Registration successful'];
    } else {
        $stmt->close();
        return ['success' => false, 'message' => 'Registration failed: ' . $conn->error];
    }
}

function login_user($conn, $username, $password) {
    $username = trim($username);

    $sql = "SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return ['success' => false, 'message' => 'Database error: ' . $conn->error];
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if ($user['status'] === 'inactive') {
            return ['success' => false, 'message' => 'This account has been deactivated'];
        }

        if ($user['status'] === 'inactive') {
            $stmt->close();
            return ['success' => false, 'message' => 'This account has been deactivated'];
        }

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            $stmt->close();
            return [
                'success' => true, 
                'message' => 'Login successful',
                'role' => $user['role']
            ];
        }
    }

    $stmt->close();
    return ['success' => false, 'message' => 'Invalid username or password'];
}

function logout_user() {
    session_unset();
    session_destroy();
    return ['success' => true, 'message' => 'Logout successful'];
}
?>
