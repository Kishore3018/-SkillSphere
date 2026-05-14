<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    $user = current_user();
    redirect($user['role'] === 'admin' ? 'admin/index.php' : 'employee/index.php');
}

$errors = [];
$success = null;

if (is_post()) {
    if (!verify_csrf_token($_POST['csrf'] ?? '')) {
        $errors[] = 'Invalid session token.';
    }

    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $errors[] = 'All fields are required.';
    }

    if ($password !== '' && $password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if ($password !== '') {
        $errors = array_merge($errors, password_errors($password));
    }

    if (empty($errors)) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $errors[] = 'Email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = db()->prepare('INSERT INTO users (role, name, email, password_hash, is_active) VALUES ("employee", ?, ?, ?, 1)');
            $stmt->bind_param('sss', $name, $email, $hash);
            $stmt->execute();
            log_audit((int) $stmt->insert_id, 'register', 'Employee self-registered');
            $success = 'Account created. You can now log in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth-shell">
<div class="auth-card">
    <h2 class="mb-3">Create your account</h2>
    <p class="text-muted">Employees can self-register. Admins are created in setup.</p>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="mb-3">
            <label class="form-label">Full name</label>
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
        <div class="mb-3">
            <label class="form-label">Confirm password</label>
            <input class="form-control" name="confirm" type="password" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Create account</button>
    </form>
    <div class="mt-3">
        <a href="<?= base_url('auth/login.php') ?>">Back to login</a>
    </div>
</div>
</body>
</html>
