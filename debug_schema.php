<?php
$p=new PDO('mysql:host=localhost;dbname=school_mgmt_system_db','root','');
$ts=['users','students','enrollments','sections','candidates','positions','votes'];
foreach($ts as $t){
    echo "\nTable: $t\n";
    try {
        $s=$p->query("DESCRIBE $t");
        while($r=$s->fetch(PDO::FETCH_ASSOC)) echo $r['Field'].' ';
    } catch(Exception $e) { echo "Error: " . $e->getMessage(); }
    echo "\n";
}
