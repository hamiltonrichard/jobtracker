<?php $current_page = basename($_SERVER['PHP_SELF']); 
$workflow = ['dashboard.php' => 'Dashboard', 'contact_manager.php' => 'Contacts', 'job_form.php' => 'Add Job', 'backup.php' => 'Backup']; ?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Job Tracker</title><link rel="stylesheet" href="style.css"></head><body>
<div class="sidebar"><h3>Job Tracker</h3><ul>
<?php foreach ($workflow as $f => $n): ?><li class="<?= ($current_page == $f)?'active':'' ?>"><a href="<?= $f ?>"><?= $n ?></a></li><?php endforeach; ?>
</ul><div style="margin-top:20px;"><a href="logout.php" style="color:#feb2b2; text-decoration:none;">Logout</a></div></div><div class="main-content">
