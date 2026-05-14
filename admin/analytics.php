<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle = 'Analytics';
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-surface p-4">
            <h5 class="mb-3">Department Skill Analysis</h5>
            <canvas id="deptSkillChart" height="160"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-surface p-4">
            <h5 class="mb-3">Monthly Skill Growth</h5>
            <canvas id="monthlyGrowthChart" height="160"></canvas>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const response = await fetch('../api/analytics.php?scope=admin');
    const data = await response.json();

    const deptCtx = document.getElementById('deptSkillChart');
    if (deptCtx) {
        new Chart(deptCtx, {
            type: 'bar',
            data: {
                labels: data.skillLabels,
                datasets: [{
                    label: 'Employees',
                    data: data.skillCounts,
                    backgroundColor: '#1b5bd6'
                }]
            }
        });
    }

    const monthlyCtx = document.getElementById('monthlyGrowthChart');
    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Skills added',
                    data: [3, 6, 8, 10, 12, 15],
                    borderColor: '#0f172a'
                }]
            }
        });
    }
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
