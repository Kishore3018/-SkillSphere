# SkillSphere - Employee Skill Intelligence Platform

## Overview
SkillSphere is a full-stack PHP + MySQL platform for tracking employee skills, certifications, learning paths, and analytics.

## Tech Stack
- PHP 8+
- MySQL (XAMPP or Laragon)
- Bootstrap 5
- Chart.js
- AJAX

## Setup
1. Create the database:
   - Import database/schema.sql into phpMyAdmin or MySQL Workbench.
   - If you already imported earlier, re-import or add the new tables: login_attempts and audit_logs.
2. Update database settings in config/config.php.
3. Start Apache + MySQL.
4. Open http://localhost/skillsphere/setup.php to create the first admin.
5. Login via http://localhost/skillsphere/auth/login.php.

## Optional Dependencies
- PHPMailer (email): `composer require phpmailer/phpmailer`
- Dompdf (PDF): `composer require dompdf/dompdf`

After installing, update SMTP settings in config/config.php.

## Folder Structure
- config: configuration files
- includes: shared helpers and layout
- assets: CSS/JS/images/uploads
- admin: admin module
- employee: employee module
- api: AJAX endpoints
- database: SQL schema

## Notes
- Remove setup.php after creating the admin account.
- To enable PHPMailer or PDF exports, install the vendor libraries and update includes/mailer.php and includes/pdf.php.
