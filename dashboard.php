<?php
/**
 * dashboard.php
 * Updated: Job Title is now the primary link and precedes Company Name.
 */
require_once 'config.php';
checkLogin();
include 'header.php';

// 1. CALENDAR NAVIGATION & TODAY LOGIC [1, 6]
$view_month = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('m');
$view_year  = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$today = date('Y-m-d');

if ($view_month < 1) { $view_month = 12; $view_year--; }
if ($view_month > 12) { $view_month = 1; $view_year++; }

$first_day_timestamp = mktime(0, 0, 0, $view_month, 1, $view_year);
$days_in_month = date('t', $first_day_timestamp);
$day_offset = date('w', $first_day_timestamp);

// 2. FETCH SCHEDULED INTERVIEWS [2]
$sql_cal = "SELECT DATE(interview_datetime) as int_date, interview_datetime, company_name 
            FROM jobs 
            WHERE interview_datetime IS NOT NULL 
            AND MONTH(interview_datetime) = ? AND YEAR(interview_datetime) = ? 
            ORDER BY interview_datetime ASC";
$stmt_cal = $pdo->prepare($sql_cal);
$stmt_cal->execute([$view_month, $view_year]);
$calendar_interviews = $stmt_cal->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_ASSOC);

// 3. FETCH STAGNANT ALERTS (30+ DAYS) [3, 7]
$pending_jobs = $pdo->query("
    SELECT j.* FROM jobs j 
    JOIN statuses s ON j.status_id = s.id 
    WHERE s.status_name = 'Applied' 
    AND j.date_applied <= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
")->fetchAll();

// 4. FETCH RECENT JOB APPLICATIONS [3]
$all_jobs = $pdo->query("
    SELECT j.*, s.status_name 
    FROM jobs j 
    JOIN statuses s ON j.status_id = s.id 
    ORDER BY j.date_applied DESC 
    LIMIT 15
")->fetchAll();
?>

<h1>Job Tracker Dashboard</h1>

<!-- SECTION: 30-DAY STAGNANT ALERTS [4, 8] -->
<?php if ($pending_jobs): ?>
    <div class="alert">
        <h3>Confirm Pending Rejections (30+ Days)</h3>
        <?php foreach ($pending_jobs as $job): ?>
            <p>
                <strong><?= htmlspecialchars($job['company_name']) ?></strong> - Applied: <?= $job['date_applied'] ?> 
                <a href="update_status.php?id=<?= $job['id'] ?>&status=Rejected&token=<?= $_SESSION['csrf_token'] ?>" style="color: #c53030; font-weight: bold;">[Confirm Rejection]</a>
            </p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- SECTION: PHYSICAL INTERVIEW CALENDAR [9-11] -->
<div class="calendar-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <a href="?m=<?= $view_month - 1 ?>&y=<?= $view_year ?>" class="btn" style="text-decoration: none;">&laquo; Previous</a>
        <h2 style="margin: 0; color: #2d3748;"><?= date('F Y', $first_day_timestamp) ?></h2>
        <a href="?m=<?= $view_month + 1 ?>&y=<?= $view_year ?>" class="btn" style="text-decoration: none;">Next &raquo;</a>
    </div>
    <div class="calendar-grid">
        <div class="calendar-header">SUN</div><div class="calendar-header">MON</div>
        <div class="calendar-header">TUE</div><div class="calendar-header">WED</div>
        <div class="calendar-header">THU</div><div class="calendar-header">FRI</div>
        <div class="calendar-header">SAT</div>

        <?php 
        for ($i = 0; $i < $day_offset; $i++) echo '<div class="calendar-day" style="background: #f9f9f9;"></div>';
        for ($d = 1; $d <= $days_in_month; $d++):
            $current_date = sprintf("%04d-%02d-%02d", $view_year, $view_month, $d);
            $is_today = ($current_date == $today);
            $day_style = $is_today ? "background: #fff9c4; border: 2px solid #fbc02d;" : "background: white;";
        ?>
            <div class="calendar-day" style="<?= $day_style ?> min-height: 110px; padding: 8px;">
                <span style="font-weight: bold; color: <?= $is_today ? '#d32f2f' : '#999' ?>;"><?= $d ?></span>
                <?php if ($is_today): ?>
                    <small style="display: block; font-size: 0.6em; color: #f57f17; font-weight: bold;">TODAY</small>
                <?php endif; ?>
                <?php if (isset($calendar_interviews[$current_date])): ?>
                    <?php foreach ($calendar_interviews[$current_date] as $int): ?>
                        <div class="cal-entry">
                            <?= date('g:i A', strtotime($int['interview_datetime'])) ?><br>
                            <?= htmlspecialchars(substr($int['company_name'], 0, 15)) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endfor; ?>
    </div>
</div>

<!-- SECTION: RECENT ACTIVITY TABLE [5, 12] -->
<h3>Recent Application Activity</h3>
<table>
    <thead>
        <tr style="background: #f7fafc;">
            <th>Date Applied</th>
            <th>Job Title</th> <!-- Column 1 -->
            <th>Company</th>   <!-- Column 2 -->
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($all_jobs as $row): ?>
            <tr>
                <td><?= $row['date_applied'] ?></td>
                <td>
                    <strong>
                        <!-- Link shifted to Job Title -->
                        <a href="job_details.php?id=<?= $row['id'] ?>" style="color: #2b6cb0;">
                            <?= htmlspecialchars($row['job_title']) ?>
                        </a>
                    </strong>
                </td>
                <!-- Company Name is now static text -->
                <td><?= htmlspecialchars($row['company_name']) ?></td>
                <td>
                    <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $row['status_name'])) ?>">
                        <?= $row['status_name'] ?>
                    </span>
                </td>
                <td><a href="job_form.php?id=<?= $row['id'] ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>
