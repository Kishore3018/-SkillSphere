document.addEventListener('DOMContentLoaded', async () => {
    const response = await fetch('../api/analytics.php?scope=admin');
    const data = await response.json();

    const skillCtx = document.getElementById('adminSkillChart');
    if (skillCtx) {
        new Chart(skillCtx, {
            type: 'bar',
            data: {
                labels: data.skillLabels,
                datasets: [{
                    label: 'Employees',
                    data: data.skillCounts,
                    backgroundColor: '#1b5bd6'
                }]
            },
            options: { responsive: true }
        });
    }

    const certCtx = document.getElementById('adminCertChart');
    if (certCtx) {
        new Chart(certCtx, {
            type: 'doughnut',
            data: {
                labels: ['Valid', 'Expiring', 'Expired'],
                datasets: [{
                    data: data.certStatus,
                    backgroundColor: ['#22c55e', '#f59e0b', '#ef4444']
                }]
            },
            options: { responsive: true }
        });
    }
});
