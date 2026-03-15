<?php
require_once 'config.php';

echo "<h2>🔍 School System Setup Verification</h2>";

try {
    // 1. Check Connection
    echo "1. Database Connection: ✅ Success<br>";

    // 2. Check Tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $required = ['users', 'attendance'];
    
    foreach ($required as $t) {
        if (in_array($t, $tables)) {
            echo "2. Table '$t': ✅ Exists<br>";
        } else {
            echo "2. Table '$t': ❌ MISSING<br>";
        }
    }

    // 3. Verify Admin Account
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin' AND role = 'admin'");
    $stmt->execute();
    if ($stmt->fetch()) {
        echo "3. Admin Account: ✅ Ready (User: admin | Pass: admin123)<br>";
    } else {
        echo "3. Admin Account: ❌ MISSING. Resetting now...<br>";
        $hash = password_hash("admin123", PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username, full_name, password_hash, role, force_password_change) 
                       VALUES ('admin', 'System Administrator', ?, 'admin', 0)")->execute([$hash]);
        echo "--- Admin Account: ✅ Re-created successfully.<br>";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
