<?php
/* help.php */
require_once 'config.php';
include 'header.php';
$topic = $_GET['topic'] ?? 'dashboard.php';
$help = [
    'dashboard.php' => 'Overview of applications and stagnant alerts.',
    'job_form.php' => 'Log new applications or edit existing ones.',
    'backup.php' => 'Download a full SQL database backup.',
    'restore.php' => 'Restore data from a saved SQL file.'
];
?>
<h1>Help: <?= htmlspecialchars($topic) ?></h1>
<div class="calendar-card"><?= $help[$topic] ?? "No specific help available." ?></div>
<?php include 'footer.php'; ?>
