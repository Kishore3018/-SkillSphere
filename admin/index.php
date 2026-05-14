<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle = 'Admin Dashboard';

$stats = [
    'employees' => db()->query('SELECT COUNT(*) AS c FROM users WHERE role = "employee"')->fetch_assoc()['c'] ?? 0,
    'skills' => db()->query('SELECT COUNT(*) AS c FROM skills')->fetch_assoc()['c'] ?? 0,
    'certs' => db()->query('SELECT COUNT(*) AS c FROM certifications')->fetch_assoc()['c'] ?? 0,
    'departments' => db()->query('SELECT COUNT(*) AS c FROM departments')->fetch_assoc()['c'] ?? 0,
];

require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card-surface metric-card">
            <div class="metric-title">Employees</div>
            <div class="metric-value"><?= (int) $stats['employees'] ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-surface metric-card">
            <div class="metric-title">Skills</div>
            <div class="metric-value"><?= (int) $stats['skills'] ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-surface metric-card">
            <div class="metric-title">Certifications</div>
            <div class="metric-value"><?= (int) $stats['certs'] ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-surface metric-card">
            <div class="metric-title">Departments</div>
            <div class="metric-value"><?= (int) $stats['departments'] ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-surface p-4">
            <h5 class="mb-3">Organization Skill Distribution</h5>
            <canvas id="adminSkillChart" height="120"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-surface p-4">
            <h5 class="mb-3">Certification Status</h5>
            <canvas id="adminCertChart" height="220"></canvas>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/admin-analytics.js') ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
