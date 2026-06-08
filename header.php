<?php $current_page = basename($_SERVER['PHP_SELF']); 
$workflow = ['dashboard.php' => 'Dashboard', 'contact_manager.php' => 'Contact Manager', 'job_form.php' => 'Add New Job', 'backup.php' => 'Database Backup', 'restore.php' => 'Database Restore', 'user_management.php' => 'User Management']; ?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Job Tracker</title><link rel="stylesheet" href="style.css"></head><body>
<div class="sidebar"><h3>Job Tracker</h3><ul>
<?php foreach ($workflow as $file => $name): ?><li class="<?= ($current_page == $file) ? 'active' : '' ?>"><a href="<?= $file ?>"><?= $name ?></a></li><?php endforeach; ?>
</ul><div class="help-section"><hr style="border:0; border-top:1px solid #4a5568; margin:20px 0;"><a href="help.php?topic=<?= $current_page ?>">Help</a></div>
<div class="logout-section"><a href="logout.php">Logout</a></div></div><div class="main-content">
