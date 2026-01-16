<?php
require_once __DIR__ . '/../config/database.php';

// Default admin credentials from MEMORIES
$admin_email = 'admin@techmart.com';
$admin_password = 'admin123'; // This will be hashed
$admin_username = 'admin';

// Check if admin account exists
$check_sql = "SELECT id FROM users WHERE email = ? LIMIT 1";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $admin_email);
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
        echo "Email: admin@techmart.com\n";
        echo "Password: admin123\n";
        echo "Please change this password after first login.\n";
    } else {
        echo "Error creating admin account: " . $conn->error . "\n";
    }
    $stmt->close();
} else {
    echo "Admin account already exists.\n";
}

$check_stmt->close();
$conn->close();
?>
