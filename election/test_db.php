<?php
try {
    // 1. Create (or open) the database file
    // This will create a file named 'my_awesome_data.db' in the same folder
    $db = new PDO('sqlite:my_awesome_data.db');
    
    // Set error mode to see if anything goes wrong
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Create a table (Only happens if it doesn't exist)
    $db->exec("CREATE TABLE IF NOT EXISTS notes (
                id INTEGER PRIMARY KEY AUTOINCREMENT, 
                content TEXT, 
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");

    // 3. Insert some data
    $stmt = $db->prepare("INSERT INTO notes (content) VALUES (:msg)");
    $stmt->execute(['msg' => 'Hello! This is stored in a file, not a buggy service.']);

    // 4. Fetch the data back
    $query = $db->query("SELECT * FROM notes");
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);

    echo "<h2>Database Content:</h2><pre>";
    print_r($rows);
    echo "</pre>";

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
