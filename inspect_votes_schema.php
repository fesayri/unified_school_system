<?php
$pdo = new PDO('mysql:host=localhost;dbname=school_mgmt_system_db', 'root', '');
$res = $pdo->query("DESCRIBE votes")->fetchAll(PDO::FETCH_ASSOC);
print_r($res);
