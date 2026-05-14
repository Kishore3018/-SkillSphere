<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$token = sanitize($_GET['token'] ?? '');
$errors = [];
$success = null;

if ($token === '') {
    $errors[] = 'Invalid reset token.';
}

if (is_post() && $token !== '') {
    if (!verify_csrf_token($_POST['csrf'] ?? '')) {
        $errors[] = 'Invalid session token.';
    }

    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($password === '' || $confirm === '') {
        $errors[] = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } elseif (empty($errors)) {
        $errors = array_merge($errors, password_errors($password));
    } else {
        $stmt = db()->prepare('SELECT id, user_id, expires_at FROM password_resets WHERE token = ? ORDER BY id DESC LIMIT 1');
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $reset = $stmt->get_result()->fetch_assoc();

        if (!$reset || new DateTime($reset['expires_at']) < new DateTime()) {
            $errors[] = 'Reset token expired.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $update->bind_param('si', $hash, $reset['user_id']);
            $update->execute();

            log_audit((int) $reset['user_id'], 'password_reset', 'Password reset completed');

            $delete = db()->prepare('DELETE FROM password_resets WHERE token = ?');
            $delete->bind_param('s', $token);
            $delete->execute();

            $success = 'Password updated. You can log in now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth-shell">
<div class="auth-card">
    <h2 class="mb-3">Set a new password</h2>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <a class="btn btn-primary w-100" href="<?= base_url('auth/login.php') ?>">Go to login</a>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <div class="mb-3">
                <label class="form-label">New password</label>
                <input class="form-control" name="password" type="password" required>
                <div class="form-text">8+ chars, uppercase, lowercase, number, symbol.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm password</label>
                <input class="form-control" name="confirm" type="password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Update password</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
