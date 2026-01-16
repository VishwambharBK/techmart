<?php
require_once __DIR__ . '/config/database.php';

// New admin password
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Update admin user
$sql = "UPDATE users SET password = ? WHERE username = 'admin' AND role = 'admin'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $hashed_password);

if ($stmt->execute()) {
    echo "Admin password has been reset successfully.<br>";
    echo "Username: admin<br>";
    echo "Password: " . $password;
} else {
    echo "Error resetting password: " . $conn->error;
}
?>
