#!/bin/bash

# Create uploads directory with necessary permissions
mkdir -p uploads
chmod 777 uploads

# 1. Create style.css (Unified Design System) [1-6]
cat << 'EOF' > style.css
/* --- Global Styles & Typography --- */
body, input, select, textarea, td, th, .sidebar a { font-family: Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #2d3748; }
body { margin: 0; padding: 0; display: flex; min-height: 100vh; flex-direction: row; background-color: #f7fafc; }

/* --- Sidebar Navigation --- */
.sidebar { width: 220px; background-color: #2d3748; color: white; padding: 20px; position: fixed; height: 100vh; z-index: 1000; overflow-y: auto; }
.sidebar h3 { color: #edf2f7; border-bottom: 1px solid #4a5568; padding-bottom: 10px; margin-bottom: 20px; }
.sidebar ul { list-style: none; padding: 0; }
.sidebar ul li a { color: #ffffff; text-decoration: none; display: block; padding: 10px; border-radius: 4px; }
.sidebar ul li.active a, .sidebar ul li a:hover { background-color: #4a5568; }
.help-section { margin-top: 20px; }
.logout-section { margin-top: 20px; }
.logout-section a { color: #feb2b2; text-decoration: none; }

/* --- Main Content Area --- */
.main-content { margin-left: 260px; padding: 40px; flex: 1; }

/* --- Components --- */
.calendar-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 40px; }
.calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 1px; background: #ddd; border: 1px solid #ddd; }
.calendar-header { background: #2d3748; color: white; padding: 10px; text-align: center; font-weight: bold; font-size: 0.75em; }
.calendar-day { background: white; min-height: 110px; padding: 8px; border: 1px solid #eee; position: relative; }
.cal-entry { font-size: 10px; padding: 4px; border-radius: 4px; color: white; background: #3182ce; margin-top: 4px; font-weight: bold; }

.alert { background-color: #fff5f5; border: 2px solid #feb2b2; color: #c53030; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
.status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75em; font-weight: bold; text-transform: uppercase; display: inline-block; }
.status-applied { background-color: #ebf8ff; color: #2b6cb0; border: 1px solid #bee3f8; }
.status-interviewing { background-color: #feebc8; color: #c05621; border: 1px solid #fbd38d; }
.status-rejected { background-color: #fff5f5; color: #c53030; border: 1px solid #feb2b2; }
.status-offer { background-color: #f0fff4; color: #2f855a; border: 1px solid #c6f6d5; }

/* --- Forms (Standardized 500px Width) --- */
input[type="text"], input[type="email"], input[type="url"], input[type="date"], input[type="datetime-local"], input[type="password"], select, textarea {
    width: 500px; padding: 12px; margin-bottom: 20px; border: 1px solid #cbd5e0; border-radius: 4px; box-sizing: border-box; display: block;
}
label { display: block; font-weight: bold; margin-bottom: 5px; color: #4a5568; }
.btn { background-color: #2b6cb0; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-block; }
table { width: 100%; border-collapse: collapse; background: white; }
th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
EOF

# 2. Create config.php (Enhanced Security & CSRF) [7-9]
cat << 'EOF' > config.php
<?php
session_start();
$host = 'localhost'; $db = 'job_tracker_db'; $user = 'job_tracker'; $pass = 'j0b_tr@ck3r'; $charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
try { 
    $pdo = new PDO($dsn, $user, $pass, $options); 
} catch (\PDOException $e) { 
    error_log($e->getMessage()); 
    die("A database error occurred. Please try again later."); 
}
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
function checkLogin() { if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; } }
?>
EOF

# 3. Create setup.php (Full Schema & Migrations) [10-15]
cat << 'EOF' > setup.php
<?php
require_once 'config.php';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS statuses (id INT AUTO_INCREMENT PRIMARY KEY, status_name VARCHAR(50) NOT NULL UNIQUE) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (id INT AUTO_INCREMENT PRIMARY KEY, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, street_address VARCHAR(255), city VARCHAR(100), state VARCHAR(50), zip VARCHAR(20), primary_phone VARCHAR(20), email VARCHAR(255), web_url VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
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

# 4. Create header.php [16-18]
cat << 'EOF' > header.php
<?php $current_page = basename($_SERVER['PHP_SELF']); 
$workflow = ['dashboard.php' => 'Dashboard', 'contact_manager.php' => 'Contact Manager', 'job_form.php' => 'Add New Job', 'backup.php' => 'Database Backup', 'restore.php' => 'Database Restore', 'user_management.php' => 'User Management']; ?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Job Tracker</title><link rel="stylesheet" href="style.css"></head><body>
<div class="sidebar"><h3>Job Tracker</h3><ul>
<?php foreach ($workflow as $file => $name): ?><li class="<?= ($current_page == $file) ? 'active' : '' ?>"><a href="<?= $file ?>"><?= $name ?></a></li><?php endforeach; ?>
</ul><div class="help-section"><hr style="border:0; border-top:1px solid #4a5568; margin:20px 0;"><a href="help.php?topic=<?= $current_page ?>">Help</a></div>
<div class="logout-section"><a href="logout.php">Logout</a></div></div><div class="main-content">
EOF

# 5. Create footer.php [19]
cat << 'EOF' > footer.php
</div><footer style="clear:both; display:block; margin-top:40px; padding:20px; text-align:center; font-size:0.85em; color:#888; border-top:1px solid #eee;">
&copy; <?= date('Y') ?> Job Tracker - PHP 8.4 Application</footer></body></html>
EOF

# 6. Create login.php (Centered & Stacked) [20-22]
cat << 'EOF' > login.php
<?php require 'config.php'; $error = ""; if ($_SERVER['REQUEST_METHOD'] == 'POST') { if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF failed");
$stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE username = ?"); $stmt->execute([$_POST['username']]); $user = $stmt->fetch();
if ($user && password_verify($_POST['password'], $user['password_hash'])) { $_SESSION['user_id'] = $user['id']; header("Location: dashboard.php"); exit; } else { $error = "Invalid username or password."; } } ?>
<link rel="stylesheet" href="style.css">
<div style="display:flex; justify-content:center; align-items:center; height:100vh;">
<div class="calendar-card" style="width:500px; text-align:center;"><form method="POST"><h1>Login</h1><?php if ($error) echo "<p style='color:red'>$error</p>"; ?>
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="text" name="username" placeholder="Username" required><input type="password" name="password" placeholder="Password" required><button type="submit" class="btn" style="width:100%;">Login</button></form></div></div>
EOF

# 7. Create dashboard.php (Job Title Link & Calendar) [20, 23-31]
cat << 'EOF' > dashboard.php
<?php require_once 'config.php'; checkLogin(); include 'header.php';
$view_month = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('m'); $view_year = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y'); $today = date('Y-m-d');
if ($view_month < 1) { $view_month = 12; $view_year--; } if ($view_month > 12) { $view_month = 1; $view_year++; }
$first_day = mktime(0, 0, 0, $view_month, 1, $view_year); $days_in_month = date('t', $first_day); $offset = date('w', $first_day);
$sql_cal = "SELECT DATE(interview_datetime) as d, interview_datetime, company_name FROM jobs WHERE interview_datetime IS NOT NULL AND MONTH(interview_datetime) = ? AND YEAR(interview_datetime) = ? ORDER BY interview_datetime ASC";
$stmt_cal = $pdo->prepare($sql_cal); $stmt_cal->execute([$view_month, $view_year]); $cal_data = $stmt_cal->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_ASSOC);
$pending = $pdo->query("SELECT j.* FROM jobs j JOIN statuses s ON j.status_id = s.id WHERE s.status_name = 'Applied' AND j.date_applied <= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetchAll();
$all_jobs = $pdo->query("SELECT j.*, s.status_name FROM jobs j JOIN statuses s ON j.status_id = s.id ORDER BY j.date_applied DESC LIMIT 15")->fetchAll(); ?>
<h1>Job Tracker Dashboard</h1>
<?php if ($pending): ?><div class="alert"><h3>Confirm Pending Rejections (30+ Days)</h3><?php foreach ($pending as $j): ?><p><strong><?= htmlspecialchars($j['company_name']) ?></strong> - <?= $j['date_applied'] ?> <a href="update_status.php?id=<?= $j['id'] ?>&status=Rejected&token=<?= $_SESSION['csrf_token'] ?>" style="color:#c53030; font-weight:bold;">[Confirm Rejection]</a></p><?php endforeach; ?></div><?php endif; ?>
<div class="calendar-card"><div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;"><a href="?m=<?= $view_month-1 ?>&y=<?= $view_year ?>" class="btn">&laquo; Prev</a><h2><?= date('F Y', $first_day) ?></h2><a href="?m=<?= $view_month+1 ?>&y=<?= $view_year ?>" class="btn">Next &raquo;</a></div><div class="calendar-grid"><div class="calendar-header">SUN</div><div class="calendar-header">MON</div><div class="calendar-header">TUE</div><div class="calendar-header">WED</div><div class="calendar-header">THU</div><div class="calendar-header">FRI</div><div class="calendar-header">SAT</div>
<?php for($i=0; $i<$offset; $i++) echo '<div class="calendar-day" style="background:#f9f9f9;"></div>';
for($d=1; $d<=$days_in_month; $d++): $cur = sprintf("%04d-%02d-%02d", $view_year, $view_month, $d); $is_t = ($cur == $today); $s = $is_t ? "background:#fff9c4; border:2px solid #fbc02d;" : "background:white;"; ?>
<div class="calendar-day" style="<?= $s ?>"><strong><?= $d ?></strong><?php if(isset($cal_data[$cur])) foreach($cal_data[$cur] as $int) echo "<div class='cal-entry'>".date('g:i A',strtotime($int['interview_datetime']))."<br>".htmlspecialchars(substr($int['company_name'],0,15))."</div>"; ?></div><?php endfor; ?></div></div>
<h3>Recent Activity</h3><table><thead><tr><th>Date</th><th>Job Title</th><th>Company</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($all_jobs as $r): ?><tr><td><?= $r['date_applied'] ?></td><td><strong><a href="job_details.php?id=<?= $r['id'] ?>" style="color:#2b6cb0;"><?= htmlspecialchars($r['job_title']) ?></a></strong></td><td><?= htmlspecialchars($r['company_name']) ?></td><td><span class="status-badge status-<?= strtolower(str_replace(' ','-',$r['status_name'])) ?>"><?= $r['status_name'] ?></span></td><td><a href="job_form.php?id=<?= $r['id'] ?>">Edit</a></td></tr><?php endforeach; ?></tbody></table><?php include 'footer.php'; ?>
EOF

# 8. Create job_form.php (Dual Uploads & Linked Contacts) [20, 32]
cat << 'EOF' > job_form.php
<?php require_once 'config.php'; checkLogin(); include 'header.php'; $id = $_GET['id'] ?? null; $j = ['company_name'=>'','job_title'=>'','status_id'=>'','contact_id'=>'','date_applied'=>date('Y-m-d'),'interview_datetime'=>'','job_description'=>'','resume_path'=>'','cover_letter_path'=>''];
if ($id) { $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ?"); $stmt->execute([$id]); $j = $stmt->fetch() ?: $j; }
if ($_SERVER['REQUEST_METHOD'] == 'POST') { if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF failed"); $res = $j['resume_path']; $cov = $j['cover_letter_path'];
if (!empty($_FILES['resume']['name'])) { $res = 'uploads/'.time().'_res_'.$_FILES['resume']['name']; move_uploaded_file($_FILES['resume']['tmp_name'], $res); }
if (!empty($_FILES['cover_letter']['name'])) { $cov = 'uploads/'.time().'_cov_'.$_FILES['cover_letter']['name']; move_uploaded_file($_FILES['cover_letter']['tmp_name'], $cov); }
$p = [$_POST['company_name'], $_POST['job_title'], $_POST['status_id'], !empty($_POST['contact_id'])?$_POST['contact_id']:null, $_POST['date_applied'], !empty($_POST['interview_datetime'])?$_POST['interview_datetime']:null, $_POST['job_description'], $res, $cov];
if ($id) { $sql = "UPDATE jobs SET company_name=?, job_title=?, status_id=?, contact_id=?, date_applied=?, interview_datetime=?, job_description=?, resume_path=?, cover_letter_path=? WHERE id=?"; $p[]=$id; }
else { $sql = "INSERT INTO jobs (company_name, job_title, status_id, contact_id, date_applied, interview_datetime, job_description, resume_path, cover_letter_path) VALUES (?,?,?,?,?,?,?,?,?)"; }
$pdo->prepare($sql)->execute($p); header("Location: dashboard.php"); exit; } ?>
<div style="display:flex; flex-direction:column; align-items:center;"><h1><?= $id?'Edit':'Add' ?> Application</h1><form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><label>Company</label><input type="text" name="company_name" value="<?= htmlspecialchars($j['company_name']) ?>" required>
<label>Job Title</label><input type="text" name="job_title" value="<?= htmlspecialchars($j['job_title']) ?>" required><label>Status</label><select name="status_id"><?php foreach($pdo->query("SELECT * FROM statuses") as $s): ?><option value="<?= $s['id'] ?>" <?= $j['status_id']==$s['id']?'selected':'' ?>><?= $s['status_name'] ?></option><?php endforeach; ?></select>
<label>Contact</label><select name="contact_id"><option value="">-- No Contact --</option><?php foreach($pdo->query("SELECT id, first_name, last_name FROM contacts") as $c): ?><option value="<?= $c['id'] ?>" <?= $j['contact_id']==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['last_name'].", ".$c['first_name']) ?></option><?php endforeach; ?></select>
<label>Date Applied</label><input type="date" name="date_applied" value="<?= $j['date_applied'] ?>" required><label>Interview</label><input type="datetime-local" name="interview_datetime" value="<?= $j['interview_datetime'] ? date('Y-m-d\TH:i', strtotime($j['interview_datetime'])) : '' ?>">
<label>Description</label><textarea name="job_description" rows="5"><?= htmlspecialchars($j['job_description']) ?></textarea><label>Resume</label><input type="file" name="resume"><label>Cover Letter</label><input type="file" name="cover_letter" style="margin-bottom:20px;"><button type="submit" class="btn">Save</button></form></div><?php include 'footer.php'; ?>
EOF

# 9. Create add_comm.php (Message-Based Tracking) [33, 34]
cat << 'EOF' > add_comm.php
<?php require_once 'config.php'; checkLogin(); include 'header.php'; $job_id = $_GET['job_id']; $stmt = $pdo->prepare("SELECT j.company_name, c.email FROM jobs j LEFT JOIN contacts c ON j.contact_id = c.id WHERE j.id = ?"); $stmt->execute([$job_id]); $info = $stmt->fetch();
if ($_SERVER['REQUEST_METHOD'] == 'POST') { if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF failed"); $sql = "INSERT INTO communications (job_id, comm_direction, comm_subject, comm_summary, contact_email, comm_date) VALUES (?, ?, ?, ?, ?, ?)";
$pdo->prepare($sql)->execute([$job_id, $_POST['comm_direction'], $_POST['comm_subject'], $_POST['comm_summary'], $_POST['contact_email'], $_POST['comm_date']]); header("Location: job_details.php?id=".$job_id); exit; } ?>
<div style="display:flex; flex-direction:column; align-items:center;"><h1>Log Interaction</h1><form method="POST"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
<label>Direction</label><select name="comm_direction"><option value="Outbound">Outbound (I sent)</option><option value="Inbound">Inbound (They sent)</option></select><label>Subject</label><input type="text" name="comm_subject" required><label>Summary</label><textarea name="comm_summary" rows="6" required></textarea>
<label>Email</label><input type="email" name="contact_email" value="<?= htmlspecialchars($info['email'] ?? '') ?>" required><label>Date</label><input type="date" name="comm_date" value="<?= date('Y-m-d') ?>" required><button type="submit" class="btn">Save Interaction</button></form></div><?php include 'footer.php'; ?>
EOF

# 10. Create job_details.php (Logs & Document Links) [20, 35, 36]
cat << 'EOF' > job_details.php
<?php require 'config.php'; checkLogin(); include 'header.php'; $id = $_GET['id']; $sql = "SELECT j.*, s.status_name, c.first_name, c.last_name, c.email as contact_email FROM jobs j JOIN statuses s ON j.status_id = s.id LEFT JOIN contacts c ON j.contact_id = c.id WHERE j.id = ?";
$stmt = $pdo->prepare($sql); $stmt->execute([$id]); $j = $stmt->fetch(); if (!$j) die("Job not found."); $comms = $pdo->prepare("SELECT * FROM communications WHERE job_id = ? ORDER BY comm_date DESC"); $comms->execute([$id]); ?>
<h1>Details: <?= htmlspecialchars($j['company_name']) ?></h1><div style="display:grid; grid-template-columns: 1fr 1fr; gap:30px;"><div class="calendar-card"><h3>Position Info</h3><p><strong>Title:</strong> <?= htmlspecialchars($j['job_title']) ?></p><p><strong>Status:</strong> <span class="status-badge status-<?= strtolower($j['status_name']) ?>"><?= $j['status_name'] ?></span></p>
<p><strong>Documents:</strong><br><?= $j['resume_path'] ? "<a href='{$j['resume_path']}' target='_blank'>Resume</a>" : "No Resume" ?> | <?= $j['cover_letter_path'] ? "<a href='{$j['cover_letter_path']}' target='_blank'>Cover Letter</a>" : "No Cover Letter" ?></p></div>
<div class="calendar-card"><h3>Contact</h3><?php if ($j['contact_id']): ?><p><strong>Name:</strong> <?= htmlspecialchars($j['first_name'].' '.$j['last_name']) ?></p><p><strong>Email:</strong> <?= htmlspecialchars($j['contact_email']) ?></p><?php else: ?><p>No contact linked.</p><?php endif; ?></div></div>
<div class="calendar-card"><h3>Description</h3><div style="white-space: pre-wrap;"><?= htmlspecialchars($j['job_description']) ?></div></div><h3>Interaction Logs</h3>
<?php foreach ($comms->fetchAll() as $l): ?><div class="calendar-card" style="border-left:5px solid <?= $l['comm_direction']=='Inbound'?'#38a169':'#2b6cb0' ?>;"><strong><?= strtoupper($l['comm_direction']) ?> | <?= $l['comm_date'] ?></strong>: <?= htmlspecialchars($l['comm_subject']) ?><p><?= nl2br(htmlspecialchars($l['comm_summary'])) ?></p></div><?php endforeach; ?>
<a href="add_comm.php?job_id=<?= $id ?>" class="btn">Add Log</a><?php include 'footer.php'; ?>
EOF

# 11. Create contact_manager.php (Directory & 500px Form) [37-42]
cat << 'EOF' > contact_manager.php
<?php require_once 'config.php'; checkLogin(); include 'header.php'; $edit_id = $_GET['edit_id'] ?? null; $d = ['first_name'=>'','last_name'=>'','email'=>'','primary_phone'=>'','street_address'=>'','city'=>'','state'=>'','zip'=>'','web_url'=>''];
if ($edit_id) { $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?"); $stmt->execute([$edit_id]); $d = $stmt->fetch() ?: $d; }
if ($_SERVER['REQUEST_METHOD'] == 'POST') { if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF failed"); $p = [$_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['primary_phone'], $_POST['street_address'], $_POST['city'], $_POST['state'], $_POST['zip'], $_POST['web_url']];
if ($edit_id) { $sql = "UPDATE contacts SET first_name=?, last_name=?, email=?, primary_phone=?, street_address=?, city=?, state=?, zip=?, web_url=? WHERE id=?"; $p[]=$edit_id; }
else { $sql = "INSERT INTO contacts (first_name, last_name, email, primary_phone, street_address, city, state, zip, web_url) VALUES (?,?,?,?,?,?,?,?,?)"; }
$pdo->prepare($sql)->execute($p); header("Location: contact_manager.php"); exit; } ?>
<div style="display:flex; flex-direction:column; align-items:center;"><h1>Contact Manager</h1><form method="POST"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
<label>First Name</label><input type="text" name="first_name" value="<?= htmlspecialchars($d['first_name']) ?>" required><label>Last Name</label><input type="text" name="last_name" value="<?= htmlspecialchars($d['last_name']) ?>" required>
<label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($d['email']) ?>"><label>Phone</label><input type="text" name="primary_phone" value="<?= htmlspecialchars($d['primary_phone']) ?>"><button type="submit" class="btn">Save Contact</button></form></div>
<table><thead><tr><th>Name</th><th>Email</th><th>Actions</th></tr></thead><tbody><?php foreach($pdo->query("SELECT * FROM contacts ORDER BY last_name ASC") as $c): ?><tr><td><?= htmlspecialchars($c['last_name'].", ".$c['first_name']) ?></td><td><?= htmlspecialchars($c['email']) ?></td><td><a href="?edit_id=<?= $c['id'] ?>">Edit</a></td></tr><?php endforeach; ?></tbody></table><?php include 'footer.php'; ?>
EOF

# 12. Create update_status.php (Quick Updates) [43-46]
cat << 'EOF' > update_status.php
<?php require_once 'config.php'; checkLogin(); if ($_GET['token'] !== $_SESSION['csrf_token']) die("CSRF failed");
$stmt = $pdo->prepare("SELECT id FROM statuses WHERE status_name = ?"); $stmt->execute([$_GET['status']]); $s = $stmt->fetch();
if ($s) { $pdo->prepare("UPDATE jobs SET status_id = ? WHERE id = ?")->execute([$s['id'], $_GET['id']]); }
header("Location: dashboard.php"); exit; ?>
EOF

# 13. Create backup.php & restore.php [47-49]
cat << 'EOF' > backup.php
<?php require 'config.php'; checkLogin(); header('Content-Type: application/sql'); header('Content-Disposition: attachment; filename="backup_'.date('Y-m-d').'.sql"');
foreach (['statuses', 'contacts', 'jobs', 'communications', 'users'] as $t) { $s = $pdo->query("SHOW CREATE TABLE $t")->fetch(PDO::FETCH_NUM); echo "\n\n".$s[50].";\n\n";
foreach ($pdo->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_ASSOC) as $r) { $k = array_keys($r); $v = array_map(function($val) use ($pdo) { return $pdo->quote($val); }, array_values($r));
echo "INSERT INTO $t (".implode(', ', $k).") VALUES (".implode(', ', $v).");\n"; } } ?>
EOF

cat << 'EOF' > restore.php
<?php require 'config.php'; checkLogin(); include 'header.php'; if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['backup_file'])) {
if (pathinfo($_FILES['backup_file']['name'], PATHINFO_EXTENSION) == 'sql') { $pdo->exec(file_get_contents($_FILES['backup_file']['tmp_name'])); echo "<p>Restore successful.</p>"; } } ?>
<form method="POST" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="file" name="backup_file" required><button type="submit" class="btn">Restore Database</button></form>
EOF

# 14. Create user_management.php & logout.php [51-56]
cat << 'EOF' > user_management.php
<?php require_once 'config.php'; checkLogin(); include 'header.php'; if ($_SERVER['REQUEST_METHOD'] == 'POST') { if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF failed");
if ($_POST['action'] == 'add_user') { $h = password_hash($_POST['password'], PASSWORD_DEFAULT); $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)")->execute([$_POST['username'], $h]); } } ?>
<h1>User Management</h1><div class="calendar-card" style="width:500px;"><form method="POST"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="hidden" name="action" value="add_user">
<label>New Username</label><input type="text" name="username" required><label>New Password</label><input type="password" name="password" required><button type="submit" class="btn">Create User</button></form></div><?php include 'footer.php'; ?>
EOF

cat << 'EOF' > logout.php
<?php session_start(); $_SESSION = []; session_destroy(); header("Location: login.php"); exit; ?>
EOF

# 15. Create help.php [57]
cat << 'EOF' > help.php
<?php require_once 'config.php'; include 'header.php'; $t = $_GET['topic'] ?? 'dashboard.php';
$h = ['dashboard.php'=>'Watch for 30-day alerts requiring confirmation for rejection.', 'job_form.php'=>'Ensure you choose the correct status to trigger alert logic.', 'contact_manager.php'=>'Manage interviewers and recruiters here.'];
echo "<h1>Help</h1><p>".($h[$t] ?? "No specific help for this page.").")</p>"; include 'footer.php'; ?>
EOF

echo "Generation Complete. Access 'setup.php' in your browser to initialize."

