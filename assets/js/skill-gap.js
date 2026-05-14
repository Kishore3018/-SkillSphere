document.addEventListener('DOMContentLoaded', async () => {
    const response = await fetch('../api/skill-gap.php');
    const data = await response.json();
    const tableBody = document.querySelector('#gapTable tbody');

    if (!data.gaps || data.gaps.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="4" class="text-muted">No gaps detected.</td></tr>';
        return;
    }

    tableBody.innerHTML = data.gaps.map(gap => `
        <tr>
            <td>${gap.skill}</td>
            <td>${gap.current}</td>
            <td>${gap.required}</td>
            <td>${gap.gap}</td>
        </tr>
    `).join('');
});
