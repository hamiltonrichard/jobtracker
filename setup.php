<?php
/**
 * setup.php
 * Updated to include the interview_datetime column for the dashboard calendar.
 */
require_once 'config.php';

try {
    // 1. Create Statuses Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS statuses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        status_name VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE=InnoDB");

    // 2. Create Contacts Table (ensure company_name is included)
    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        company_name VARCHAR(255),
        street_address VARCHAR(255),
        city VARCHAR(100),
        state VARCHAR(50),
        zip VARCHAR(20),
        primary_phone VARCHAR(20),
        secondary_phone VARCHAR(20),
        email VARCHAR(255),
        web_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // 3. UPDATED: Create Jobs Table with interview_datetime
    $pdo->exec("CREATE TABLE IF NOT EXISTS jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_name VARCHAR(255) NOT NULL,
        job_title VARCHAR(255) NOT NULL,
        status_id INT NOT NULL,
        date_applied DATE NOT NULL,
        interview_datetime DATETIME DEFAULT NULL, 
        job_description TEXT,
        resume_path VARCHAR(255),
        contact_id INT DEFAULT NULL,
        FOREIGN KEY (status_id) REFERENCES statuses(id),
        FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    // 4. Create Communications & Users Tables... (as before)

    // --- MIGRATIONS FOR EXISTING TABLES ---
    $columns = $pdo->query("SHOW COLUMNS FROM jobs")->fetchAll(PDO::FETCH_COLUMN);

    // Migration: Add interview_datetime if missing from an existing table [Fixes your error]
    if (!in_array('interview_datetime', $columns)) {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN interview_datetime DATETIME DEFAULT NULL AFTER date_applied");
    }

    // Seed default data... (Statuses and Admin User)
    
    echo "Setup and Synchronization Successful. <a href='dashboard.php'>Go to Dashboard</a>";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
