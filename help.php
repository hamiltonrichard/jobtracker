<?php require_once 'config.php'; include 'header.php'; $t = $_GET['topic'] ?? 'dashboard.php';
$h = ['dashboard.php'=>'Watch for 30-day alerts requiring confirmation for rejection.', 'job_form.php'=>'Ensure you choose the correct status to trigger alert logic.', 'contact_manager.php'=>'Manage interviewers and recruiters here.'];
echo "<h1>Help</h1><p>".($h[$t] ?? "No specific help for this page.").")</p>"; include 'footer.php'; ?>
