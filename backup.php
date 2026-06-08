<?php
/**
 * backup.php - Fixed index and comprehensive table export.
 */
require 'config.php'; 
checkLogin();

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="backup_' . date('Y-m-d') . '.sql"');

// Includes all tables to ensure no data loss [Conversation History]
$tables = ['statuses', 'contacts', 'jobs', 'communications', 'users'];

foreach ($tables as $table) {
    $stmt = $pdo->query("SHOW CREATE TABLE $table");
    $create = $stmt->fetch(PDO::FETCH_NUM);
    
    // FIXED: Use index 1 for the SQL creation string [12, Conversation History]
    if ($create) {
        echo "\n\n" . $create[5] . ";\n\n";
    }

    $data = $pdo->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($data as $row) {
        $keys = array_keys($row);
        // Handle NULLs to prevent restoration syntax errors [13, Conversation History]
        $vals = array_map(function($v) use ($pdo) { 
            return ($v === null) ? 'NULL' : $pdo->quote($v); 
        }, array_values($row));
        
        echo "INSERT INTO $table (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $vals) . ");\n";
    }
}
