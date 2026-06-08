<?php
/**
 * job_form.php
 * Centered form with dual file uploads and contact linking.
 */
require_once 'config.php';
checkLogin();
include 'header.php';

$id = $_GET['id'] ?? null;
$job_data = [
    'company_name' => '', 'job_title' => '', 'status_id' => '', 
    'contact_id' => '', 'date_applied' => date('Y-m-d'), 
    'interview_datetime' => '', 'job_description' => '', 
    'resume_path' => '', 'cover_letter_path' => ''
];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ?");
    $stmt->execute([$id]);
    $job_data = $stmt->fetch() ?: $job_data;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF failed");

    // Handle Resume Upload [2, 3]
    $res_path = $job_data['resume_path'];
    if (!empty($_FILES['resume']['name'])) {
        $res_path = 'uploads/' . time() . '_res_' . $_FILES['resume']['name'];
        move_uploaded_file($_FILES['resume']['tmp_name'], $res_path);
    }

    // Handle Cover Letter Upload [2, 3]
    $cov_path = $job_data['cover_letter_path'];
    if (!empty($_FILES['cover_letter']['name'])) {
        $cov_path = 'uploads/' . time() . '_cov_' . $_FILES['cover_letter']['name'];
        move_uploaded_file($_FILES['cover_letter']['tmp_name'], $cov_path);
    }

    $params = [
        $_POST['company_name'], $_POST['job_title'], $_POST['status_id'], 
        !empty($_POST['contact_id']) ? $_POST['contact_id'] : null, 
        $_POST['date_applied'], 
        !empty($_POST['interview_datetime']) ? $_POST['interview_datetime'] : null,
        $_POST['job_description'], $res_path, $cov_path
    ];

    if ($id) {
        $sql = "UPDATE jobs SET company_name=?, job_title=?, status_id=?, contact_id=?, 
                date_applied=?, interview_datetime=?, job_description=?, resume_path=?, cover_letter_path=? WHERE id=?";
        $params[] = $id;
    } else {
        $sql = "INSERT INTO jobs (company_name, job_title, status_id, contact_id, 
                date_applied, interview_datetime, job_description, resume_path, cover_letter_path) 
                VALUES (?,?,?,?,?,?,?,?,?)";
    }
    $pdo->prepare($sql)->execute($params);
    header("Location: dashboard.php");
    exit;
}

$statuses = $pdo->query("SELECT * FROM statuses")->fetchAll();
$contacts = $pdo->query("SELECT id, first_name, last_name FROM contacts ORDER BY last_name ASC")->fetchAll();
?>

<div style="display: flex; flex-direction: column; align-items: center; text-align: left;">
    <h1><?= $id ? 'Edit' : 'Add' ?> Job Application</h1>

    <form method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; width: 500px;">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <label>Company Name</label>
        <input type="text" name="company_name" value="<?= htmlspecialchars($job_data['company_name']) ?>" required>

        <label>Job Title</label>
        <input type="text" name="job_title" value="<?= htmlspecialchars($job_data['job_title']) ?>" required>

        <label>Status</label>
        <select name="status_id">
            <?php foreach($statuses as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $job_data['status_id'] == $s['id'] ? 'selected' : '' ?>><?= $s['status_name'] ?></option>
            <?php endforeach; ?>
        </select>

        <label>Linked Contact</label>
        <select name="contact_id">
            <option value="">-- No Contact Linked --</option>
            <?php foreach($contacts as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $job_data['contact_id'] == $c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['last_name'] . ", " . $c['first_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Date Applied</label>
        <input type="date" name="date_applied" value="<?= htmlspecialchars($job_data['date_applied']) ?>" required>

        <label>Interview (Optional)</label>
        <input type="datetime-local" name="interview_datetime" value="<?= $job_data['interview_datetime'] ? date('Y-m-d\TH:i', strtotime($job_data['interview_datetime'])) : '' ?>">

        <label>Description</label>
        <textarea name="job_description" rows="4"><?= htmlspecialchars($job_data['job_description']) ?></textarea>

        <label>Resume (PDF)</label>
        <input type="file" name="resume">

        <label>Cover Letter (PDF)</label>
        <input type="file" name="cover_letter" style="margin-bottom: 25px;">

        <button type="submit" class="btn">Save Application</button>
    </form>
</div>
<?php include 'footer.php'; ?>
