<?php
/**
 * setup.php
 * Initializes the database schema and applies migrations for new features.
 */
require_once 'config.php'; 

try {
    // 1. Create Core Tables
    $pdo->exec("CREATE TABLE IF NOT EXISTS statuses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        status_name VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        street_address VARCHAR(255),
        city VARCHAR(100),
        state VARCHAR(50),
        zip VARCHAR(20),
        primary_phone VARCHAR(20),
        email VARCHAR(255),
        web_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_name VARCHAR(255) NOT NULL,
        job_title VARCHAR(255) NOT NULL,
        status_id INT NOT NULL,
        date_applied DATE NOT NULL,
        FOREIGN KEY (status_id) REFERENCES statuses(id)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS communications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        job_id INT NOT NULL,
        contact_email VARCHAR(255),
        comm_date DATE NOT NULL,
        FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB");

    // --- MIGRATIONS FOR THE JOBS TABLE ---
    $job_cols = $pdo->query("SHOW COLUMNS FROM jobs")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('interview_datetime', $job_cols)) {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN interview_datetime DATETIME DEFAULT NULL");
    }

    if (!in_array('contact_id', $job_cols)) {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN contact_id INT DEFAULT NULL,
                    ADD FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL");
    }

    if (!in_array('job_description', $job_cols)) {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN job_description TEXT AFTER date_applied");
    }

    if (!in_array('resume_path', $job_cols)) {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN resume_path VARCHAR(255) DEFAULT NULL,
                    ADD COLUMN cover_letter_path VARCHAR(255) DEFAULT NULL");
    }

    // Migration for the new "Notes" field (from conversation)
    if (!in_array('notes', $job_cols)) {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN notes TEXT");
    }

    // --- MIGRATIONS FOR THE COMMUNICATIONS TABLE ---
    $comm_cols = $pdo->query("SHOW COLUMNS FROM communications")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('comm_direction', $comm_cols)) {
        $pdo->exec("ALTER TABLE communications 
                    ADD COLUMN comm_direction ENUM('Inbound', 'Outbound') DEFAULT 'Outbound',
                    ADD COLUMN comm_subject VARCHAR(255),
                    ADD COLUMN comm_summary TEXT");
    }

    // --- SEED DATA ---
    // Seed default application statuses to prevent constraint violations [1, 2]
    $statusStmt = $pdo->prepare("INSERT IGNORE INTO statuses (status_name) VALUES (?)");
    foreach (['Applied', 'Interviewing', 'Rejected', 'Offer'] as $s) {
        $statusStmt->execute([$s]);
    }

    // Seed initial admin user (default password: 'password') [3]
    $hash = password_hash('password', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT IGNORE INTO users (username, password_hash) VALUES ('admin', ?)")
        ->execute([$hash]);

    echo "<div style='font-family: sans-serif; padding: 20px;'>
            <h1 style='color: green;'>Setup Successful</h1>
            <p>Database updated with the following features:</p>
            <ul>
                <li>Message-Based Logs (Inbound/Outbound)</li>
                <li>Interview Calendar Tracking</li>
                <li>Dual File Uploads (Resume & Cover Letter)</li>
                <li>Unlimited Personal Notes field</li>
            </ul>
            <a href='dashboard.php' class='btn' style='text-decoration:none;'>Go to Dashboard</a>
          </div>";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>
