<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle = 'Skills';
$errors = [];
$editSkill = null;

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$editId = (int) ($_GET['id'] ?? 0);

$categories = db()->query('SELECT * FROM skill_categories ORDER BY name ASC');

if ($action === 'edit' && $editId > 0) {
    $stmt = db()->prepare('SELECT * FROM skills WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editSkill = $stmt->get_result()->fetch_assoc();
}

if (is_post() && verify_csrf_token($_POST['csrf'] ?? '')) {
    $name = sanitize($_POST['name'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $skillId = (int) ($_POST['skill_id'] ?? 0);

    if ($name === '' && $action !== 'delete') {
        $errors[] = 'Skill name is required.';
    }

    if (empty($errors)) {
        if ($action === 'update' && $skillId > 0) {
            $stmt = db()->prepare('UPDATE skills SET category_id = ?, name = ?, description = ? WHERE id = ?');
            $stmt->bind_param('issi', $categoryId, $name, $description, $skillId);
            $stmt->execute();
            log_audit((int) current_user()['id'], 'skill_update', 'Skill ID ' . $skillId);
            flash('success', 'Skill updated.');
            redirect('admin/skills.php');
        }

        if ($action === 'delete' && $skillId > 0) {
            $check1 = db()->prepare('SELECT COUNT(*) AS total FROM employee_skills WHERE skill_id = ?');
            $check1->bind_param('i', $skillId);
            $check1->execute();
            $total1 = (int) $check1->get_result()->fetch_assoc()['total'];

            $check2 = db()->prepare('SELECT COUNT(*) AS total FROM learning_paths WHERE skill_id = ?');
            $check2->bind_param('i', $skillId);
            $check2->execute();
            $total2 = (int) $check2->get_result()->fetch_assoc()['total'];

            $check3 = db()->prepare('SELECT COUNT(*) AS total FROM company_skill_requirements WHERE skill_id = ?');
            $check3->bind_param('i', $skillId);
            $check3->execute();
            $total3 = (int) $check3->get_result()->fetch_assoc()['total'];

            if ($total1 + $total2 + $total3 > 0) {
                $errors[] = 'Skill is in use and cannot be deleted.';
            } else {
                $stmt = db()->prepare('DELETE FROM skills WHERE id = ?');
                $stmt->bind_param('i', $skillId);
                $stmt->execute();
                log_audit((int) current_user()['id'], 'skill_delete', 'Skill ID ' . $skillId);
                flash('success', 'Skill deleted.');
                redirect('admin/skills.php');
            }
        }

        if ($action === 'create' || $action === '') {
            $stmt = db()->prepare('INSERT INTO skills (category_id, name, description) VALUES (?, ?, ?)');
            $stmt->bind_param('iss', $categoryId, $name, $description);
            $stmt->execute();
            log_audit((int) current_user()['id'], 'skill_create', 'Skill ID ' . $stmt->insert_id);
            flash('success', 'Skill added.');
            redirect('admin/skills.php');
        }
    }
}

$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$countSql = 'SELECT COUNT(*) AS total FROM skills LEFT JOIN skill_categories ON skills.category_id = skill_categories.id';
$listSql = 'SELECT skills.*, skill_categories.name AS category FROM skills LEFT JOIN skill_categories ON skills.category_id = skill_categories.id';
$params = [];
$types = '';

if ($search !== '') {
    $countSql .= ' WHERE skills.name LIKE ? OR skill_categories.name LIKE ?';
    $listSql .= ' WHERE skills.name LIKE ? OR skill_categories.name LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like];
    $types = 'ss';
}

$countStmt = db()->prepare($countSql);
if ($params) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = (int) $countStmt->get_result()->fetch_assoc()['total'];

$listSql .= ' ORDER BY skills.name LIMIT ? OFFSET ?';
$listStmt = db()->prepare($listSql);
if ($params) {
    $typesList = $types . 'ii';
    $params[] = $perPage;
    $params[] = $offset;
    $listStmt->bind_param($typesList, ...$params);
} else {
    $listStmt->bind_param('ii', $perPage, $offset);
}
$listStmt->execute();
$skills = $listStmt->get_result();
$paginationParams = $search !== '' ? ['search' => $search] : [];
$pagination = paginate_links($total, $perPage, $page, base_url('admin/skills.php'), $paginationParams);

require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-surface p-4">
            <h5 class="mb-3"><?= $editSkill ? 'Edit Skill' : 'Add Skill' ?></h5>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
            <?php if ($msg = flash('success')): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="<?= $editSkill ? 'update' : 'create' ?>">
                <?php if ($editSkill): ?>
                    <input type="hidden" name="skill_id" value="<?= (int) $editSkill['id'] ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Skill name</label>
                    <input class="form-control" name="name" value="<?= htmlspecialchars($editSkill['name'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category_id">
                        <option value="">Uncategorized</option>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (int) ($editSkill['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description"><?= htmlspecialchars($editSkill['description'] ?? '') ?></textarea>
                </div>
                <button class="btn btn-primary" type="submit"><?= $editSkill ? 'Update' : 'Save' ?></button>
                <?php if ($editSkill): ?>
                    <a class="btn btn-outline-secondary ms-2" href="<?= base_url('admin/skills.php') ?>">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">All Skills</h5>
                <form class="d-flex" method="get">
                    <input class="form-control me-2" name="search" placeholder="Search" value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit">Find</button>
                </form>
            </div>
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Skill</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $skills->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['category'] ?? 'Uncategorized') ?></td>
                            <td><?= htmlspecialchars($row['description'] ?? '') ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('admin/skills.php?action=edit&id=' . (int) $row['id']) ?>">Edit</a>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="skill_id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this skill?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?= $pagination ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
