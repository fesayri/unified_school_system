<?php
$p = new PDO('mysql:host=localhost;dbname=school_mgmt_system_db', 'root', '');
$res = $p->query("SHOW CREATE TABLE votes")->fetch(PDO::FETCH_ASSOC);
echo $res['Create Table'];
