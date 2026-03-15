<?php
require_once 'config.php'; // Connects to school_system database

// Define the new admin credentials
$new_username = "school_admin";
$new_password = "AdminPassword123";
$full_name = "School Administrator";

// Create a secure hash that login.php can understand
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

try {
    $sql = "INSERT INTO users (username, full_name, password_hash, role, id_number) 
            VALUES (:un, :fn, :pw, 'admin', 'ADMIN999')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'un' => $new_username,
        'fn' => $full_name,
        'pw' => $hashed_password
    ]);

    echo "<h2>✅ Success!</h2>";
    echo "New Admin Created:<br>";
    echo "<b>Username:</b> " . $new_username . "<br>";
    echo "<b>Password:</b> " . $new_password . "<br><br>";
    echo "<a href='login.php'>Go to Login Page</a>";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
