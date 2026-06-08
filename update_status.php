<?php
/* update_status.php */
require_once 'config.php';
checkLogin();
$job_id = $_GET['id'] ?? null;
$status_name = $_GET['status'] ?? null;
$token = $_GET['token'] ?? null;

if (!$token || $token !== $_SESSION['csrf_token']) { die("Security validation failed."); }

if ($job_id && $status_name) {
    $status_stmt = $pdo->prepare("SELECT id FROM statuses WHERE status_name = ?");
    $status_stmt->execute([$status_name]);
    $status = $status_stmt->fetch();
    if ($status) {
        $update = $pdo->prepare("UPDATE jobs SET status_id = ? WHERE id = ?");
        $update->execute([$status['id'], $job_id]);
    }
}
header("Location: dashboard.php");
exit;

