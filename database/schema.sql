CREATE DATABASE IF NOT EXISTS talentmatrix;
USE talentmatrix;

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin', 'employee') NOT NULL DEFAULT 'employee',
    department_id INT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    title VARCHAR(120) NULL,
    bio TEXT NULL,
    avatar_path VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE skill_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL
);

CREATE TABLE skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) NULL,
    FOREIGN KEY (category_id) REFERENCES skill_categories(id) ON DELETE SET NULL
);

CREATE TABLE employee_skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    skill_id INT NOT NULL,
    proficiency TINYINT NOT NULL DEFAULT 1,
    target_level TINYINT NOT NULL DEFAULT 3,
    last_assessed DATE NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
);

CREATE TABLE certifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(160) NOT NULL,
    issuer VARCHAR(160) NULL,
    issue_date DATE NULL,
    expiry_date DATE NULL,
    doc_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    description TEXT NULL,
    start_date DATE NULL,
    end_date DATE NULL
);

CREATE TABLE employee_projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    project_id INT NOT NULL,
    role_title VARCHAR(120) NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE learning_paths (
    id INT AUTO_INCREMENT PRIMARY KEY,
    skill_id INT NOT NULL,
    title VARCHAR(160) NOT NULL,
    provider VARCHAR(120) NULL,
    url VARCHAR(255) NULL,
    level VARCHAR(60) NULL,
    duration_hours INT NULL,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
);

CREATE TABLE company_skill_requirements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    skill_id INT NOT NULL,
    required_level TINYINT NOT NULL DEFAULT 3,
    department_id INT NULL,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(60) NOT NULL,
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(120) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(160) NOT NULL,
    ip_address VARCHAR(60) NOT NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_email (email),
    INDEX idx_login_ip (ip_address),
    INDEX idx_login_time (created_at)
);

CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(120) NOT NULL,
    detail VARCHAR(255) NULL,
    ip_address VARCHAR(60) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_user (user_id),
    INDEX idx_audit_action (action),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO departments (name, description) VALUES
('Engineering', 'Product engineering and platform teams'),
('HR', 'People operations and hiring'),
('Finance', 'Accounting and financial planning');

INSERT INTO skill_categories (name) VALUES
('Programming'),
('Data'),
('Cloud'),
('Leadership');

INSERT INTO skills (category_id, name, description) VALUES
(1, 'PHP', 'Backend development in PHP'),
(1, 'JavaScript', 'Frontend development'),
(2, 'SQL', 'Data querying'),
(3, 'Azure Fundamentals', 'Cloud basics'),
(4, 'Team Leadership', 'Managing teams');

INSERT INTO learning_paths (skill_id, title, provider, url, level, duration_hours) VALUES
(1, 'Modern PHP for Teams', 'Coursera', 'https://example.com/php-course', 'Intermediate', 18),
(2, 'JavaScript Foundations', 'Udemy', 'https://example.com/js-course', 'Beginner', 12),
(3, 'SQL for Analytics', 'edX', 'https://example.com/sql-course', 'Intermediate', 20),
(4, 'Azure Fundamentals AZ-900', 'Microsoft Learn', 'https://example.com/az900', 'Beginner', 10),
(5, 'Leadership Essentials', 'LinkedIn Learning', 'https://example.com/leadership', 'Intermediate', 8);
