<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$errors = [];
$success = null;

if (is_post()) {
    if (!verify_csrf_token($_POST['csrf'] ?? '')) {
        $errors[] = 'Invalid session token.';
    }

    $email = sanitize($_POST['email'] ?? '');

    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (empty($errors)) {
        $stmt = db()->prepare('SELECT id, name FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            $token = random_token(16);
            $expires = (new DateTime('+30 minutes'))->format('Y-m-d H:i:s');

            $insert = db()->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)');
            $insert->bind_param('iss', $user['id'], $token, $expires);
            $insert->execute();

            $resetLink = base_url('auth/reset.php?token=' . urlencode($token));
            $message = "<p>Hello {$user['name']},</p><p>Reset your password: <a href=\"{$resetLink}\">Reset Password</a></p>";
            send_mail($email, 'SkillSphere Password Reset', $message);
        }
        $success = 'If the email exists, a reset link has been sent.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth-shell">
<div class="auth-card">
    <h2 class="mb-3">Reset your password</h2>
    <p class="text-muted">We will send a reset link to your email.</p>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" name="email" type="email" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Send reset link</button>
    </form>
    <div class="mt-3">
        <a href="<?= base_url('auth/login.php') ?>">Back to login</a>
    </div>
</div>
</body>
</html>
