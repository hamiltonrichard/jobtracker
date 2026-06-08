<?php
/* add_comm.php */
require_once 'config.php';
checkLogin();
include 'header.php';
$job_id = $_GET['job_id'] ?? null;
$stmt = $pdo->prepare("SELECT j.company_name, c.email FROM jobs j LEFT JOIN contacts c ON j.contact_id = c.id WHERE j.id = ?");
$stmt->execute([$job_id]);
$info = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF failed");
    $sql = "INSERT INTO communications (job_id, contact_email, comm_date, their_response, my_response) VALUES (?, ?, ?, ?, ?)";
    $pdo->prepare($sql)->execute([$job_id, $_POST['contact_email'], $_POST['comm_date'], $_POST['their_response'], $_POST['my_response']]);
    header("Location: job_details.php?id=" . $job_id);
    exit;
}
?>
<h1>Log Communication: <?= htmlspecialchars($info['company_name']) ?></h1>
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <label>Email:</label><input type="email" name="contact_email" value="<?= htmlspecialchars($info['email'] ?? '') ?>" required>
    <label>Date:</label><input type="date" name="comm_date" value="<?= date('Y-m-d') ?>" required>
    <label>Their Response:</label><textarea name="their_response" required></textarea>
    <label>My Response:</label><textarea name="my_response" required></textarea>
    <button type="submit" class="btn">Log Interaction</button>
</form>
<?php include 'footer.php'; ?>
