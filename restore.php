<?php
/* restore.php */	
require 'config.php';
checkLogin();
include 'header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['backup_file'])) {
    if (pathinfo($_FILES['backup_file']['name'], PATHINFO_EXTENSION) !== 'sql') {
        die("Only .sql files allowed.");
    }
    
    $sql_content = file_get_contents($_FILES['backup_file']['tmp_name']);
    // Split the file into individual statements [History]
    $statements = array_filter(array_map('trim', explode(';', $sql_content)));

    try {
        $pdo->beginTransaction();
        foreach ($statements as $query) {
            if (!empty($query)) $pdo->exec($query);
        }
        $pdo->commit();
        echo "<p style='color: green; font-weight: bold;'>Restore successful!</p>";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color: red;'>Error during restore: " . $e->getMessage() . "</p>";
    }
}
?>
<h1>Restore Database</h1>
<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="file" name="backup_file" required><br><br>
    <button type="submit" class="btn">Restore Now</button>
</form>
<?php include 'footer.php'; ?>
