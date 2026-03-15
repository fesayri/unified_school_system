<?php
$pdo = new PDO('mysql:host=localhost;dbname=school_mgmt_system_db', 'root', '');
$res = $pdo->query("DESCRIBE tied_resolutions")->fetchAll(PDO::FETCH_ASSOC);
print_r($res);
$res2 = $pdo->query("DESCRIBE votes")->fetchAll(PDO::FETCH_ASSOC);
print_r($res2);
