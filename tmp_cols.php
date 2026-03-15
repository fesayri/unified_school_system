<?php
require_once 'c:/xampp/htdocs/unified_school_system/config.php';
foreach(['grades','class_subjects','subjects'] as $t){
  $stmt = $pdo->query("DESC $t");
  echo "--- $t ---\n";
  foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) echo $r['Field']."\n";
}
