document.addEventListener('DOMContentLoaded', async () => {
    const response = await fetch('../api/employee-skills.php');
    const data = await response.json();

    const ctx = document.getElementById('employeeSkillChart');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Proficiency',
                data: data.values,
                backgroundColor: 'rgba(27,91,214,0.3)',
                borderColor: '#1b5bd6'
            }]
        },
        options: { responsive: true, scales: { r: { suggestedMin: 0, suggestedMax: 5 } } }
    });
});
