<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Initial Setup';
$errors = [];
$success = null;

$stmt = db()->prepare('SELECT COUNT(*) AS count FROM users WHERE role = "admin"');
$stmt->execute();
$hasAdmin = (int) $stmt->get_result()->fetch_assoc()['count'] > 0;

if (is_post() && !$hasAdmin) {
    if (!verify_csrf_token($_POST['csrf'] ?? '')) {
        $errors[] = 'Invalid session token.';
    }

    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $errors[] = 'All fields are required.';
    }

    if ($password !== '') {
        $errors = array_merge($errors, password_errors($password));
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = db()->prepare('INSERT INTO users (role, name, email, password_hash, is_active) VALUES ("admin", ?, ?, ?, 1)');
        $insert->bind_param('sss', $name, $email, $hash);
        $insert->execute();
        log_audit((int) $insert->insert_id, 'setup_admin', 'Initial admin created');
        $success = 'Admin account created. You can now log in.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth-shell">
<div class="auth-card">
    <h2 class="mb-3">Initial Admin Setup</h2>
    <?php if ($hasAdmin): ?>
        <div class="alert alert-info">Admin already exists. Remove setup.php for security.</div>
        <a class="btn btn-primary w-100" href="<?= base_url('auth/login.php') ?>">Go to Login</a>
    <?php else: ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <a class="btn btn-primary w-100" href="<?= base_url('auth/login.php') ?>">Go to Login</a>
        <?php else: ?>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input class="form-control" name="name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input class="form-control" name="email" type="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input class="form-control" name="password" type="password" required>
                    <div class="form-text">8+ chars, uppercase, lowercase, number, symbol.</div>
                </div>
                <button class="btn btn-primary w-100" type="submit">Create Admin</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
