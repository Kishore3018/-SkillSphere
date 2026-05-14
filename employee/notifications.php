<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('employee');

$pageTitle = 'Notifications';
require __DIR__ . '/../includes/header.php';
?>
<div class="card-surface p-4">
    <h5 class="mb-3">Recent Notifications</h5>
    <ul class="list-group" id="notificationList"></ul>
</div>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const response = await fetch('../api/notifications.php');
    const data = await response.json();
    const list = document.getElementById('notificationList');

    if (!data.notifications || data.notifications.length === 0) {
        list.innerHTML = '<li class="list-group-item text-muted">No notifications yet.</li>';
        return;
    }

    list.innerHTML = data.notifications.map(item => `
        <li class="list-group-item d-flex justify-content-between">
            <span>${item.message}</span>
            <small class="text-muted">${item.created_at}</small>
        </li>
    `).join('');
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
