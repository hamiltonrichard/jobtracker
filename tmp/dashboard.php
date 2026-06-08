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
