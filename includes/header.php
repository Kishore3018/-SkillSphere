<?php
declare(strict_types=1);

$user = current_user();
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPath = $_SERVER['SCRIPT_NAME'] ?? '';

function nav_active(string $path, string $currentPath): string
{
    return str_contains($currentPath, $path) ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="app-body">
<div class="app-shell">
    <?php if ($user): ?>
        <aside class="app-sidebar">
            <div class="brand">
                <span class="logo">SS</span>
                <span><?= APP_NAME ?></span>
            </div>
            <div class="user-block">
                <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                <div class="user-role text-uppercase small text-muted"><?= htmlspecialchars($user['role']) ?></div>
            </div>
            <nav class="nav flex-column">
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="nav-link<?= nav_active('/admin/index.php', $currentPath) ?>" href="<?= base_url('admin/index.php') ?>"><i class="fa-solid fa-chart-line"></i>Dashboard</a>
                    <a class="nav-link<?= nav_active('/admin/employees.php', $currentPath) ?>" href="<?= base_url('admin/employees.php') ?>"><i class="fa-solid fa-users"></i>Employees</a>
                    <a class="nav-link<?= nav_active('/admin/departments.php', $currentPath) ?>" href="<?= base_url('admin/departments.php') ?>"><i class="fa-solid fa-building"></i>Departments</a>
                    <a class="nav-link<?= nav_active('/admin/skills.php', $currentPath) ?>" href="<?= base_url('admin/skills.php') ?>"><i class="fa-solid fa-layer-group"></i>Skills</a>
                    <a class="nav-link<?= nav_active('/admin/assign-skills.php', $currentPath) ?>" href="<?= base_url('admin/assign-skills.php') ?>"><i class="fa-solid fa-user-check"></i>Assign Skills</a>
                    <a class="nav-link<?= nav_active('/admin/certifications.php', $currentPath) ?>" href="<?= base_url('admin/certifications.php') ?>"><i class="fa-solid fa-certificate"></i>Certifications</a>
                    <a class="nav-link<?= nav_active('/admin/analytics.php', $currentPath) ?>" href="<?= base_url('admin/analytics.php') ?>"><i class="fa-solid fa-chart-pie"></i>Analytics</a>
                    <a class="nav-link<?= nav_active('/admin/reports.php', $currentPath) ?>" href="<?= base_url('admin/reports.php') ?>"><i class="fa-solid fa-file-lines"></i>Reports</a>
                <?php else: ?>
                    <a class="nav-link<?= nav_active('/employee/index.php', $currentPath) ?>" href="<?= base_url('employee/index.php') ?>"><i class="fa-solid fa-gauge"></i>Dashboard</a>
                    <a class="nav-link<?= nav_active('/employee/profile.php', $currentPath) ?>" href="<?= base_url('employee/profile.php') ?>"><i class="fa-solid fa-id-badge"></i>Profile</a>
                    <a class="nav-link<?= nav_active('/employee/skills.php', $currentPath) ?>" href="<?= base_url('employee/skills.php') ?>"><i class="fa-solid fa-bolt"></i>Skills</a>
                    <a class="nav-link<?= nav_active('/employee/certifications.php', $currentPath) ?>" href="<?= base_url('employee/certifications.php') ?>"><i class="fa-solid fa-award"></i>Certifications</a>
                    <a class="nav-link<?= nav_active('/employee/learning.php', $currentPath) ?>" href="<?= base_url('employee/learning.php') ?>"><i class="fa-solid fa-graduation-cap"></i>Learning</a>
                    <a class="nav-link<?= nav_active('/employee/skill-gap.php', $currentPath) ?>" href="<?= base_url('employee/skill-gap.php') ?>"><i class="fa-solid fa-chart-bar"></i>Skill Gap</a>
                    <a class="nav-link<?= nav_active('/employee/notifications.php', $currentPath) ?>" href="<?= base_url('employee/notifications.php') ?>"><i class="fa-solid fa-bell"></i>Notifications</a>
                <?php endif; ?>
            </nav>
            <div class="mt-auto">
                <a class="nav-link text-danger" href="<?= base_url('auth/logout.php') ?>">Logout</a>
            </div>
        </aside>
    <?php endif; ?>
    <main class="app-main">
        <?php if ($user): ?>
            <header class="app-topbar">
                <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
                <div class="topbar-actions">
                    <button class="btn btn-sm btn-outline-secondary" id="themeToggle"><i class="fa-solid fa-circle-half-stroke"></i> Theme</button>
                </div>
            </header>
        <?php endif; ?>
        <div class="app-content container-fluid">
