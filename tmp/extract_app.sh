#!/bin/bash

# Create uploads directory with necessary permissions
mkdir -p uploads
chmod 777 uploads

# 1. Create style.css (Design System Standards)
cat << 'EOF' > style.css
/* --- Global Styles & Typography --- */
body, input, select, textarea, td, th, .sidebar a { font-family: Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #2d3748; }
body { margin: 0; padding: 0; display: flex; min-height: 100vh; flex-direction: row; background-color: #f7fafc; }

/* --- Sidebar Navigation --- */
.sidebar { width: 220px; background-color: #2d3748; color: white; padding: 20px; position: fixed; height: 100vh; z-index: 1000; }
.sidebar h3 { color: #edf2f7; border-bottom: 1px solid #4a5568; padding-bottom: 10px; margin-bottom: 20px; }
.sidebar ul { list-style: none; padding: 0; }
.sidebar ul li a { color: #ffffff; text-decoration: none; display: block; padding: 10px; border-radius: 4px; }
.sidebar ul li.active a, .sidebar ul li a:hover { background-color: #4a5568; }

/* --- Main Content Area --- */
.main-content { margin-left: 260px; padding: 40px; flex: 1; }

/* --- Components --- */
.calendar-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 40px; }
.calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 1px; background: #ddd; border: 1px solid #ddd; }
.calendar-header { background: #2d3748; color: white; padding: 10px; text-align: center; font-weight: bold; font-size: 0.75em; }
.calendar-day { background: white; min-height: 110px; padding: 8px; border: 1px solid #eee; }
.cal-entry { font-size: 10px; padding: 4px; border-radius: 4px; color: white; background: #3182ce; margin-top: 4px; font-weight: bold; }

.alert { background-color: #fff5f5; border: 2px solid #feb2b2; color: #c53030; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
.status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75em; font-weight: bold; text-transform: uppercase; display: inline-block; }
.status-applied { background-color: #ebf8ff; color: #2b6cb0; border: 1px solid #bee3f8; }
.status-interviewing { background-color: #feebc8; color: #c05621; border: 1px solid #fbd38d; }
.status-rejected { background-color: #fff5f5; color: #c53030; border: 1px solid #feb2b2; }

/* --- Forms (Standardized 500px Width) --- */
input[type="text"], input[type="email"], input[type="url"], input[type="date"], input[type="datetime-local"], input[type="password"], select, textarea {
    width: 500px; padding: 12px; margin-bottom: 20px; border: 1px solid #cbd5e0; border-radius: 4px; box-sizing: border-box; display: block;
}
label { display: block; font-weight: bold; margin-bottom: 5px; color: #4a5568; }
.btn { background-color: #2b6cb0; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-block; }
table { width: 100%; border-collapse: collapse; background: white; }
th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
EOF

# 2. Create config.php
cat << 'EOF' > config.php
<?php
session_start();
$host = 'localhost'; $db = 'job_tracker_db'; $user = 'job_tracker'; $pass = 'j0b_tr@ck3r'; $charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
try { $pdo = new PDO($dsn, $user, $pass, $options); } catch (\PDOException $e) { error_log($e->getMessage()); die("A database error occurred."); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
function checkLogin() { if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; } }
?>
EOF

# 3. Create header.php
cat << 'EOF' > header.php
<?php $current_page = basename($_SERVER['PHP_SELF']); 
$workflow = ['dashboard.php' => 'Dashboard', 'contact_manager.php' => 'Contacts', 'job_form.php' => 'Add Job', 'backup.php' => 'Backup']; ?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Job Tracker</title><link rel="stylesheet" href="style.css"></head><body>
<div class="sidebar"><h3>Job Tracker</h3><ul>
<?php foreach ($workflow as $f => $n): ?><li class="<?= ($current_page == $f)?'active':'' ?>"><a href="<?= $f ?>"><?= $n ?></a></li><?php endforeach; ?>
</ul><div style="margin-top:20px;"><a href="logout.php" style="color:#feb2b2; text-decoration:none;">Logout</a></div></div><div class="main-content">
EOF

# 4. Create footer.php
cat << 'EOF' > footer.php
</div><footer style="clear: both; display: block; margin-top: 40px; padding: 20px; text-align: center; font-size: 0.85em; color: #888; border-top: 1px solid #eee;">
&copy; <?= date('Y') ?> Job Tracker - PHP 8.4 Application</footer></body></html>
EOF

# 5. Create setup.php (With full migrations for file uploads and message logging)
cat << 'EOF' > setup.php
<?php
require_once 'config.php';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS statuses (id INT AUTO_INCREMENT PRIMARY KEY, status_name VARCHAR(50) NOT NULL UNIQUE) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (id INT AUTO_INCREMENT PRIMARY KEY, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, company_name VARCHAR(255), email VARCHAR(255)) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS jobs (id INT AUTO_INCREMENT PRIMARY KEY, company_name VARCHAR(255) NOT NULL, job_title VARCHAR(255) NOT NULL, status_id INT NOT NULL, date_applied DATE NOT NULL, FOREIGN KEY (status_id) REFERENCES statuses(id)) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS communications (id INT AUTO_INCREMENT PRIMARY KEY, job_id INT NOT NULL, contact_email VARCHAR(255), comm_date DATE NOT NULL, FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) UNIQUE, password_hash VARCHAR(255)) ENGINE=InnoDB");

    $job_cols = $pdo->query("SHOW COLUMNS FROM jobs")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('interview_datetime', $job_cols)) $pdo->exec("ALTER TABLE jobs ADD COLUMN interview_datetime DATETIME DEFAULT NULL");
    if (!in_array('resume_path', $job_cols)) $pdo->exec("ALTER TABLE jobs ADD COLUMN resume_path VARCHAR(255), ADD COLUMN cover_letter_path VARCHAR(255), ADD COLUMN job_description TEXT, ADD COLUMN contact_id INT, ADD FOREIGN KEY (contact_id) REFERENCES contacts(id)");

    $comm_cols = $pdo->query("SHOW COLUMNS FROM communications")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('comm_direction', $comm_cols)) $pdo->exec("ALTER TABLE communications ADD COLUMN comm_direction ENUM('Inbound', 'Outbound'), ADD COLUMN comm_subject VARCHAR(255), ADD COLUMN comm_summary TEXT");

    foreach (['Applied', 'Interviewing', 'Rejected', 'Offer'] as $s) { $pdo->prepare("INSERT IGNORE INTO statuses (status_name) VALUES (?)")->execute([$s]); }
    $pdo->prepare("INSERT IGNORE INTO users (username, password_hash) VALUES ('admin', ?)")->execute([password_hash('password', PASSWORD_DEFAULT)]);
    echo "Setup Successful. <a href='dashboard.php'>Go to Dashboard</a>";
} catch (PDOException $e) { die("Setup failed: " . $e->getMessage()); }
?>
EOF

# 6. Create dashboard.php (Job Title as primary link)
cat << 'EOF' > dashboard.php
<?php
require_once 'config.php'; checkLogin(); include 'header.php';
$view_month = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('m'); $view_year = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
if ($view_month < 1) { $view_month = 12; $view_year--; } if ($view_month > 12) { $view_month = 1; $view_year++; }
$first_day = mktime(0, 0, 0, $view_month, 1, $view_year); $days_in_month = date('t', $first_day); $offset = date('w', $first_day);

$sql_cal = "SELECT DATE(interview_datetime) as d, interview_datetime, company_name FROM jobs WHERE interview_datetime IS NOT NULL AND MONTH(interview_datetime) = ? AND YEAR(interview_datetime) = ?";
$stmt_cal = $pdo->prepare($sql_cal); $stmt_cal->execute([$view_month, $view_year]); $cal_data = $stmt_cal->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_ASSOC);

$all_jobs = $pdo->query("SELECT j.*, s.status_name FROM jobs j JOIN statuses s ON j.status_id = s.id ORDER BY j.date_applied DESC LIMIT 15")->fetchAll();
?>
<h1>Dashboard</h1>
<div class="calendar-card">
    <div style="display:flex; justify-content:space-between; margin-bottom:20px;">
        <a href="?m=<?= $view_month-1 ?>&y=<?= $view_year ?>" class="btn">&laquo; Prev</a>
        <h2><?= date('F Y', $first_day) ?></h2>
        <a href="?m=<?= $view_month+1 ?>&y=<?= $view_year ?>" class="btn">Next &raquo;</a>
    </div>
    <div class="calendar-grid">
        <div class="calendar-header">SUN</div><div class="calendar-header">MON</div><div class="calendar-header">TUE</div><div class="calendar-header">WED</div><div class="calendar-header">THU</div><div class="calendar-header">FRI</div><div class="calendar-header">SAT</div>
        <?php for($i=0; $i<$offset; $i++) echo '<div class="calendar-day" style="background:#f9f9f9;"></div>';
        for($d=1; $d<=$days_in_month; $d++): $cur = sprintf("%04d-%02d-%02d", $view_year, $view_month, $d); ?>
            <div class="calendar-day"><strong><?= $d ?></strong>
            <?php if(isset($cal_data[$cur])) foreach($cal_data[$cur] as $int) echo "<div class='cal-entry'>".date('H:i',strtotime($int['interview_datetime']))." ".htmlspecialchars(substr($int['company_name'],0,10))."</div>"; ?>
            </div>
        <?php endfor; ?>
    </div>
</div>
<h3>Recent Activity</h3>
<table>
    <thead><tr><th>Date</th><th>Job Title</th><th>Company</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach($all_jobs as $row): ?>
        <tr><td><?= $row['date_applied'] ?></td><td><strong><a href="job_details.php?id=<?= $row['id'] ?>" style="color:#2b6cb0;"><?= htmlspecialchars($row['job_title']) ?></a></strong></td><td><?= htmlspecialchars($row['company_name']) ?></td><td><span class="status-badge status-<?= strtolower($row['status_name']) ?>"><?= $row['status_name'] ?></span></td><td><a href="job_form.php?id=<?= $row['id'] ?>">Edit</a></td></tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php include 'footer.php'; ?>
EOF

# 7. Create job_form.php (Dual file uploads & 500px width)
cat << 'EOF' > job_form.php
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
EOF

# 8. Create add_comm.php (Message-based logging)
cat << 'EOF' > add_comm.php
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
EOF

# 9. Create logout.php
cat << 'EOF' > logout.php
<?php session_start(); $_SESSION = []; session_destroy(); header("Location: login.php"); exit; ?>
EOF

echo "Extraction Complete. Run 'setup.php' to initialize the database."

