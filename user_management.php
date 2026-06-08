<?php
/* user_management.php */
require_once 'config.php';
checkLogin();
include 'header.php';
$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF failed");
    if (isset($_POST['action']) && $_POST['action'] == 'add_user') {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)")->execute([$_POST['username'], $hash]);
        $message = "User added.";
    }
}
$users = $pdo->query("SELECT id, username FROM users")->fetchAll();
?>
<h1>User Management</h1>
<p><?= $message ?></p>
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="action" value="add_user">
    <input type="text" name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit" class="btn">Create User</button>
</form>
