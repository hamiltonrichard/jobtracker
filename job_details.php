<?php
/**
 * job_details.php
 * Comprehensive view of job info, linked contacts, and communication history.
 */
require 'config.php';
checkLogin();
include 'header.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: dashboard.php");
    exit;
}

// 1. FETCH COMPREHENSIVE JOB & CONTACT DATA
// Uses aliases to distinguish between the hiring company (j) and the contact's company (c) [Conversation History]
$sql = "SELECT j.*, s.status_name, 
               c.first_name, c.last_name, c.company_name AS contact_company, 
               c.email AS contact_email, c.primary_phone 
        FROM jobs j 
        JOIN statuses s ON j.status_id = s.id 
        LEFT JOIN contacts c ON j.contact_id = c.id 
        WHERE j.id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$job = $stmt->fetch();

if (!$job) {
    die("Job record not found.");
}

// 2. FETCH COMMUNICATION LOGS
$comms_stmt = $pdo->prepare("SELECT * FROM communications WHERE job_id = ? ORDER BY comm_date DESC");
$comms_stmt->execute([$id]);
$comms = $comms_stmt->fetchAll();
?>

<!-- HEADER SECTION -->
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px;">
    <div>
        <h1 style="margin-bottom: 5px;"><?= htmlspecialchars($job['company_name']) ?></h1>
        <p style="font-size: 1.2em; color: #4a5568; margin: 0;">
            <?= htmlspecialchars($job['job_title']) ?>
        </p>
        <div style="margin-top: 15px;">
            <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $job['status_name'])) ?>">
                <?= $job['status_name'] ?>
            </span>
        </div>
    </div>
    <div style="display: flex; gap: 10px;">
        <a href="job_form.php?id=<?= $id ?>" class="btn" style="background: #718096;">Edit Job</a>
        <a href="add_comm.php?job_id=<?= $id ?>" class="btn">Log Interaction</a>
    </div>
</div>

<!-- DATA GRID: POSITION & CONTACT -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 40px;">
    
    <!-- SECTION: POSITION INFO -->
    <div class="calendar-card">
        <h3>Position Information</h3>
        <p><strong>Date Applied:</strong> <?= $job['date_applied'] ?></p>
        <p><strong>Interview:</strong> 
            <?= $job['interview_datetime'] ? date('M j, Y - g:i A', strtotime($job['interview_datetime'])) : '<span style="color:#a0aec0">Not Scheduled</span>' ?>
        </p>
        <p><strong>Documents:</strong></p>
        <ul style="padding-left: 20px; font-size: 0.9em;">
            <li>
                <strong>Resume:</strong> 
                <?= $job['resume_path'] ? "<a href='{$job['resume_path']}' target='_blank'>View File</a>" : "Not Provided" ?>
            </li>
            <li>
                <strong>Cover Letter:</strong> 
                <?= $job['cover_letter_path'] ? "<a href='{$job['cover_letter_path']}' target='_blank'>View File</a>" : "Not Provided" ?>
            </li>
        </ul>
    </div>

    <!-- SECTION: LINKED CONTACT [6] -->
    <div class="calendar-card">
        <h3>Primary Contact</h3>
        <?php if ($job['contact_id']): ?>
            <p><strong>Name:</strong> <?= htmlspecialchars($job['first_name'] . ' ' . $job['last_name']) ?></p>
            <p><strong>Org:</strong> <?= htmlspecialchars($job['contact_company'] ?: 'Direct Hire') ?></p>
            <p><strong>Email:</strong> <a href="mailto:<?= $job['contact_email'] ?>"><?= htmlspecialchars($job['contact_email']) ?></a></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($job['primary_phone'] ?: 'N/A') ?></p>
        <?php else: ?>
            <p style="color: #a0aec0; font-style: italic;">No contact linked to this job.</p>
            <a href="job_form.php?id=<?= $id ?>" style="font-size: 0.85em; color: #2b6cb0;">Link a Contact &raquo;</a>
        <?php endif; ?>
    </div>
</div>

<!-- SECTION: FULL JOB DESCRIPTION [3] -->
<div class="calendar-card">
    <h3>Job Description</h3>
    <div style="background: #f7fafc; padding: 20px; border-radius: 4px; white-space: pre-wrap; line-height: 1.6; border: 1px solid #e2e8f0;">
        <?= htmlspecialchars($job['job_description'] ?: 'No description entered for this position.') ?>
    </div>
</div>

<!-- SECTION: COMMUNICATION HISTORY [1, 7] -->
<h3 style="margin-top: 40px;">Communication History</h3>
<?php if ($comms): ?>
    <?php foreach ($comms as $c): ?>
        <div class="calendar-card" style="margin-bottom: 15px; border-left: 5px solid #2b6cb0;">
            <div style="display: flex; justify-content: space-between; font-size: 0.85em; color: #718096; margin-bottom: 10px;">
                <span><strong>Interaction Date:</strong> <?= $c['comm_date'] ?></span>
                <span><strong>Email Used:</strong> <?= htmlspecialchars($c['contact_email']) ?></span>
            </div>
            <div style="margin-bottom: 10px;">
                <strong style="color: #2d3748; font-size: 0.9em;">Their Response:</strong>
                <p style="margin: 5px 0; background: #fff; padding: 10px; border-radius: 4px; border: 1px solid #edf2f7;">
                    <?= nl2br(htmlspecialchars($c['their_response'])) ?>
                </p>
            </div>
            <div>
                <strong style="color: #2d3748; font-size: 0.9em;">My Response/Follow-up:</strong>
                <p style="margin: 5px 0; background: #fff; padding: 10px; border-radius: 4px; border: 1px solid #edf2f7;">
                    <?= nl2br(htmlspecialchars($c['my_response'])) ?>
                </p>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div style="padding: 40px; text-align: center; background: white; border: 1px dashed #cbd5e0; border-radius: 8px; color: #718096;">
        No interactions recorded. <a href="add_comm.php?job_id=<?= $id ?>" style="color: #2b6cb0;">Log your first contact</a>.
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>

