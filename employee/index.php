<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('employee');

$pageTitle = 'Employee Dashboard';
$user = current_user();

$stmt = db()->prepare('SELECT COUNT(*) AS total FROM employee_skills WHERE user_id = ?');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$skillCount = (int) $stmt->get_result()->fetch_assoc()['total'];

$certStmt = db()->prepare('SELECT COUNT(*) AS total FROM certifications WHERE user_id = ?');
$certStmt->bind_param('i', $user['id']);
$certStmt->execute();
$certCount = (int) $certStmt->get_result()->fetch_assoc()['total'];

require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-surface metric-card">
            <div class="metric-title">Your Skills</div>
            <div class="metric-value"><?= $skillCount ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-surface metric-card">
            <div class="metric-title">Certifications</div>
            <div class="metric-value"><?= $certCount ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-surface metric-card">
            <div class="metric-title">Profile Completion</div>
            <div class="metric-value">78%</div>
        </div>
    </div>
</div>

<div class="card-surface p-4">
    <h5 class="mb-3">Skill Progress</h5>
    <canvas id="employeeSkillChart" height="120"></canvas>
</div>

<script src="<?= base_url('assets/js/employee-analytics.js') ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
