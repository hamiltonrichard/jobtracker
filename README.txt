PHP Job Application Tracker (v1.0)
Overview
The PHP Job Application Tracker is a comprehensive tool designed to organize your job search. It allows you to track applied positions, manage recruiter contacts, log back-and-forth communications, and visualize interviews through a physical calendar hub.
System Requirements

    PHP: 8.4.x (Development Server).
    Database: MariaDB or MySQL.
    Server: Linux/Apache (recommended).
    Security: Requires sessions and PDO support.

Core Features

    30-Day Stagnant Alerts: Automatically identifies jobs in "Applied" status for 30+ days and prompts for rejection confirmation.
    Physical Interview Calendar: A visual monthly grid highlighting scheduled interview times and company names.
    Contact Manager: A full directory to store recruiter names, LinkedIn URLs, and company research notes.
    Communication Logs: Tracks specific interactions, including "Their Response" and "My Response" for every job.
    Secure Authentication: Uses modern password hashing (password_hash) and CSRF protection across all forms.
    Data Maintenance: Integrated tools for full SQL database backup and multi-statement restoration.

Installation Instructions

    Database Setup: Create a database named job_tracker_db in MariaDB.
    Configuration: Update config.php with your local database credentials (host, user, password).
    Directory Permissions: Manually create an uploads/ folder in the project root and ensure it has write permissions for resume and cover letter storage.
    Initialization: Run setup.php in your browser. This will create all necessary tables (statuses, contacts, jobs, communications, users) and seed the initial admin account.
    First Login: Use the default credentials created during setup (Username: admin, Password: password). Change this immediately in the User Management section.

File Structure (18 Key Items)

    Core Logic: config.php, header.php, footer.php, style.css.
    Dashboards: dashboard.php, job_details.php.
    Forms: job_form.php, contact_manager.php, add_comm.php.
    Security: login.php, logout.php, user_management.php, update_status.php.
    Maintenance: setup.php, backup.php, restore.php.
    Assets: help.php, uploads/ directory.

Design System
The application utilizes a standardized design for consistency:

    Fixed Sidebar: 220px navigation menu anchored to the left.
    Form Standards: All input fields are standardized to 500px in length.
    Color-Coding: Status badges are color-coded (Blue for Applied, Orange for Interviewing, Red for Rejected, and Green for Offer).


--------------------------------------------------------------------------------
Developed for PHP 8.4 Environment
