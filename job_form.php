<?php
require_once 'config.php'; checkLogin(); include 'header.php';
$id = $_GET['id'] ?? null;
$job = ['company_name'=>'','job_title'=>'','status_id'=>'','contact_id'=>'','date_applied'=>date('Y-m-d'),'interview_datetime'=>'','job_description'=>'','resume_path'=>'','cover_letter_path'=>''];
if ($id) { $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ?"); $stmt->execute([$id]); $job = $stmt->fetch() ?: $job; }
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $res = $job['resume_path']; if (!empty($_FILES['resume']['name'])) { $res = 'uploads/'.time().'_res_'.$_FILES['resume']['name']; move_uploaded_file($_FILES['resume']['tmp_name'], $res); }
    $cov = $job['cover_letter_path']; if (!empty($_FILES['cover_letter']['name'])) { $cov = 'uploads/'.time().'_cov_'.$_FILES['cover_letter']['name']; move_uploaded_file($_FILES['cover_letter']['tmp_name'], $cov); }
    $p = [$_POST['company_name'], $_POST['job_title'], $_POST['status_id'], !empty($_POST['contact_id'])?$_POST['contact_id']:null, $_POST['date_applied'], !empty($_POST['interview_datetime'])?$_POST['interview_datetime']:null, $_POST['job_description'], $res, $cov];
    if ($id) { $sql = "UPDATE jobs SET company_name=?, job_title=?, status_id=?, contact_id=?, date_applied=?, interview_datetime=?, job_description=?, resume_path=?, cover_letter_path=? WHERE id=?"; $p[]=$id; }
    else { $sql = "INSERT INTO jobs (company_name, job_title, status_id, contact_id, date_applied, interview_datetime, job_description, resume_path, cover_letter_path) VALUES (?,?,?,?,?,?,?,?,?)"; }
    $pdo->prepare($sql)->execute($p); header("Location: dashboard.php"); exit;
}
?>
<div style="display:flex; flex-direction:column; align-items:center;">
    <h1><?= $id ? 'Edit' : 'Add' ?> Application</h1>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <label>Company</label><input type="text" name="company_name" value="<?= htmlspecialchars($job['company_name']) ?>" required>
        <label>Job Title</label><input type="text" name="job_title" value="<?= htmlspecialchars($job['job_title']) ?>" required>
        <label>Status</label><select name="status_id"><?php foreach($pdo->query("SELECT * FROM statuses") as $s): ?><option value="<?= $s['id'] ?>" <?= $job['status_id']==$s['id']?'selected':'' ?>><?= $s['status_name'] ?></option><?php endforeach; ?></select>
        <label>Linked Contact</label><select name="contact_id"><option value="">-- No Contact --</option><?php foreach($pdo->query("SELECT id, first_name, last_name FROM contacts") as $c): ?><option value="<?= $c['id'] ?>" <?= $job['contact_id']==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['last_name'].", ".$c['first_name']) ?></option><?php endforeach; ?></select>
        <label>Interview</label><input type="datetime-local" name="interview_datetime" value="<?= $job['interview_datetime'] ? date('Y-m-d\TH:i', strtotime($job['interview_datetime'])) : '' ?>">
        <label>Resume (PDF)</label><input type="file" name="resume">
        <label>Cover Letter (PDF)</label><input type="file" name="cover_letter" style="margin-bottom:20px;">
        <button type="submit" class="btn">Save Application</button>
    </form>
</div>
<?php include 'footer.php'; ?>
