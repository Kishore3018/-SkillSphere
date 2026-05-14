<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('employee');

$pageTitle = 'Profile';
$user = current_user();
$errors = [];
$success = null;

$stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

if (is_post() && verify_csrf_token($_POST['csrf'] ?? '')) {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $title = sanitize($_POST['title'] ?? '');
    $bio = sanitize($_POST['bio'] ?? '');

    try {
        $avatarPath = upload_file('avatar', ALLOWED_IMAGE_TYPES, ALLOWED_IMAGE_EXT, 'avatars');
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }

    if (empty($errors)) {
        $stmt = db()->prepare('UPDATE users SET name = ?, phone = ?, title = ?, bio = ?, avatar_path = COALESCE(?, avatar_path) WHERE id = ?');
        $stmt->bind_param('sssssi', $name, $phone, $title, $bio, $avatarPath, $user['id']);
        $stmt->execute();
        $success = 'Profile updated.';
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="card-surface p-4">
    <h5 class="mb-3">Profile Details</h5>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="row g-3">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="col-md-6">
            <label class="form-label">Name</label>
            <input class="form-control" name="name" value="<?= htmlspecialchars($profile['name']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input class="form-control" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Title</label>
            <input class="form-control" name="title" value="<?= htmlspecialchars($profile['title'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Profile image</label>
            <input class="form-control" name="avatar" type="file" accept="image/*">
        </div>
        <div class="col-12">
            <label class="form-label">Bio</label>
            <textarea class="form-control" name="bio" rows="4"><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
            <button class="btn btn-primary" type="submit">Save profile</button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
