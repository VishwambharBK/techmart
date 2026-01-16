<?php
require_once __DIR__ . '/../config/database.php';

// Set a known password for testing
$new_password = 'admin123';
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Update admin password
$sql = "UPDATE users SET password = ? WHERE username = 'admin' AND role = 'admin'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $hashed_password);

if ($stmt->execute()) {
    echo "Admin password has been reset to: " . $new_password;
} else {
    echo "Error resetting password: " . $conn->error;
}
?>
