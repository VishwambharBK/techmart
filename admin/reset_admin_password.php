<?php
require_once __DIR__ . '/../config/database.php';

// Admin credentials from the database memory
$admin_username = 'admin';
$admin_email = 'admin@techmart.com';
$new_password = 'admin123';

// Hash the password
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Update admin password
$sql = "UPDATE users SET password = ? WHERE username = ? AND email = ? AND role = 'admin'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $hashed_password, $admin_username, $admin_email);

if ($stmt->execute()) {
    echo "Admin password has been reset successfully.<br>";
    echo "Username: " . htmlspecialchars($admin_username) . "<br>";
    echo "Password: " . htmlspecialchars($new_password) . "<br>";
    echo "<br>Please try logging in at <a href='login_simple.php'>login page</a>";
} else {
    echo "Error resetting password: " . $conn->error;
}
?>
