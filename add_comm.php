<?php
require_once 'config.php'; checkLogin(); include 'header.php';
$job_id = $_GET['job_id']; $stmt = $pdo->prepare("SELECT j.company_name, c.email FROM jobs j LEFT JOIN contacts c ON j.contact_id = c.id WHERE j.id = ?"); $stmt->execute([$job_id]); $info = $stmt->fetch();
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sql = "INSERT INTO communications (job_id, comm_direction, comm_subject, comm_summary, contact_email, comm_date) VALUES (?, ?, ?, ?, ?, ?)";
    $pdo->prepare($sql)->execute([$job_id, $_POST['comm_direction'], $_POST['comm_subject'], $_POST['comm_summary'], $_POST['contact_email'], $_POST['comm_date']]);
    header("Location: job_details.php?id=".$job_id); exit;
}
?>
<div style="display:flex; flex-direction:column; align-items:center;">
    <h1>Log Interaction</h1>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <label>Direction</label><select name="comm_direction"><option value="Outbound">Outbound</option><option value="Inbound">Inbound</option></select>
        <label>Subject</label><input type="text" name="comm_subject" required>
        <label>Summary</label><textarea name="comm_summary" rows="5" required></textarea>
        <label>Email</label><input type="email" name="contact_email" value="<?= htmlspecialchars($info['email'] ?? '') ?>" required>
        <label>Date</label><input type="date" name="comm_date" value="<?= date('Y-m-d') ?>" required>
        <button type="submit" class="btn">Save Log</button>
    </form>
</div>
<?php include 'footer.php'; ?>
