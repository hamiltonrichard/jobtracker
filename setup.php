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
