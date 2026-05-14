<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle = 'Reports';

if (isset($_GET['download']) && $_GET['download'] === 'skillgap') {
    $sql = 'SELECT users.name AS employee, skills.name AS skill, company_skill_requirements.required_level, COALESCE(employee_skills.proficiency, 0) AS current_level
            FROM users
            JOIN company_skill_requirements ON company_skill_requirements.department_id = users.department_id
            JOIN skills ON skills.id = company_skill_requirements.skill_id
            LEFT JOIN employee_skills ON employee_skills.user_id = users.id AND employee_skills.skill_id = skills.id
            WHERE users.role = "employee"
            ORDER BY users.name, skills.name';
    $rows = db()->query($sql)->fetch_all(MYSQLI_ASSOC);

    $html = '<h1>Skill Gap Report</h1><table border="1" cellpadding="6" cellspacing="0">';
    $html .= '<thead><tr><th>Employee</th><th>Skill</th><th>Required</th><th>Current</th><th>Gap</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $gap = (int) $row['required_level'] - (int) $row['current_level'];
        if ($gap <= 0) {
            continue;
        }
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($row['employee']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['skill']) . '</td>';
        $html .= '<td>' . (int) $row['required_level'] . '</td>';
        $html .= '<td>' . (int) $row['current_level'] . '</td>';
        $html .= '<td>' . $gap . '</td>';
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
    render_pdf($html, 'skill-gap-report.pdf');
}

require __DIR__ . '/../includes/header.php';
?>
<div class="card-surface p-4">
    <h5 class="mb-3">Reports</h5>
    <p class="text-muted">Generate downloadable reports for leadership.</p>
    <a class="btn btn-outline-primary" href="<?= base_url('admin/reports.php?download=skillgap') ?>">Export Skill Gap Report</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
