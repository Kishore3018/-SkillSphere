<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    $user = current_user();
    redirect($user['role'] === 'admin' ? 'admin/index.php' : 'employee/index.php');
}

$errors = [];

if (is_post()) {
    if (!verify_csrf_token($_POST['csrf'] ?? '')) {
        $errors[] = 'Invalid session token.';
    }

    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Email and password are required.';
    } elseif (empty($errors) && is_rate_limited($email)) {
        $errors[] = 'Too many attempts. Try again in a few minutes.';
    } elseif (empty($errors)) {
        $stmt = db()->prepare('SELECT id, name, email, role, password_hash, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            record_login_attempt($email, false);
            log_audit(null, 'login_failed', 'Email ' . $email);
            $errors[] = 'Invalid credentials.';
        } elseif ((int) $user['is_active'] !== 1) {
            record_login_attempt($email, false);
            log_audit((int) $user['id'], 'login_blocked', 'Account inactive');
            $errors[] = 'Account is inactive.';
        } else {
            record_login_attempt($email, true);
            clear_login_attempts($email);
            login_user($user);
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'employee/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth-shell">
<div class="auth-card">
    <h2 class="mb-3">Welcome back</h2>
    <p class="text-muted">Log in to your SkillSphere workspace.</p>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" name="email" type="email" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input class="form-control" name="password" type="password" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Login</button>
    </form>
    <div class="d-flex justify-content-between mt-3">
        <a href="<?= base_url('auth/forgot.php') ?>">Forgot password?</a>
        <a href="<?= base_url('auth/register.php') ?>">Create account</a>
    </div>
</div>
</body>
</html>
