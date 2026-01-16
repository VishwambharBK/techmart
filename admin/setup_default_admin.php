<?php
require_once __DIR__ . '/../config/database.php';

// Default admin credentials as requested
$admin_username = 'admin';
$admin_password = 'admin@123';
$admin_email = 'admin@techmart.com'; // Keep email from MEMORIES for consistency

// Check if admin account exists
$check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ss", $admin_username, $admin_email);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    // Create admin account if it doesn't exist
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $admin_username, $admin_email, $hashed_password);
    
    if ($stmt->execute()) {
        echo "Default admin account created successfully!\n";
        echo "Username: admin\n";
        echo "Password: admin@123\n";
        echo "Email: admin@techmart.com\n";
    } else {
        echo "Error creating admin account: " . $conn->error . "\n";
    }
    $stmt->close();
} else {
    // Update existing admin password
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    $sql = "UPDATE users SET password = ? WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $hashed_password, $admin_username, $admin_email);
    
    if ($stmt->execute()) {
        echo "Admin password updated successfully!\n";
        echo "Username: admin\n";
        echo "Password: admin@123\n";
        echo "Email: admin@techmart.com\n";
    } else {
        echo "Error updating admin password: " . $conn->error . "\n";
    }
    $stmt->close();
}

$check_stmt->close();
$conn->close();
?>
