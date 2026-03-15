<?php
require_once 'config.php';
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id_number = ? AND status = 'pending'");
    $stmt->execute([$_GET['id']]);
    $user = $stmt->fetch();
    echo $user ? $user['role'] : 'none';
}
