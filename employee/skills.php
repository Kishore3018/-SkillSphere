<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('employee');

$pageTitle = 'Skills';
$user = current_user();
$errors = [];
$editSkill = null;

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$editId = (int) ($_GET['id'] ?? 0);

$allSkills = db()->query('SELECT id, name FROM skills ORDER BY name');

if ($action === 'edit' && $editId > 0) {
    $stmt = db()->prepare('SELECT employee_skills.*, skills.name AS skill_name FROM employee_skills JOIN skills ON skills.id = employee_skills.skill_id WHERE employee_skills.id = ? AND employee_skills.user_id = ?');
    $stmt->bind_param('ii', $editId, $user['id']);
    $stmt->execute();
    $editSkill = $stmt->get_result()->fetch_assoc();
}

if (is_post() && verify_csrf_token($_POST['csrf'] ?? '')) {
    $skillId = (int) ($_POST['skill_id'] ?? 0);
    $proficiency = (int) ($_POST['proficiency'] ?? 1);
    $target = (int) ($_POST['target_level'] ?? 3);
    $entryId = (int) ($_POST['entry_id'] ?? 0);

    if ($action === 'delete' && $entryId > 0) {
        $stmt = db()->prepare('DELETE FROM employee_skills WHERE id = ? AND user_id = ?');
        $stmt->bind_param('ii', $entryId, $user['id']);
        $stmt->execute();
        log_audit($user['id'], 'employee_skill_delete', 'Entry ID ' . $entryId);
        flash('success', 'Skill removed.');
        redirect('employee/skills.php');
    }

    if ($action === 'update' && $entryId > 0) {
        $stmt = db()->prepare('UPDATE employee_skills SET proficiency = ?, target_level = ?, last_assessed = CURDATE() WHERE id = ? AND user_id = ?');
        $stmt->bind_param('iiii', $proficiency, $target, $entryId, $user['id']);
        $stmt->execute();
        log_audit($user['id'], 'employee_skill_update', 'Entry ID ' . $entryId);
        flash('success', 'Skill updated.');
        redirect('employee/skills.php');
    }

    if ($action === 'create' || $action === '') {
        if ($skillId === 0) {
            $errors[] = 'Select a skill.';
        } else {
            $check = db()->prepare('SELECT id FROM employee_skills WHERE user_id = ? AND skill_id = ?');
            $check->bind_param('ii', $user['id'], $skillId);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $errors[] = 'Skill already added.';
            } else {
                $stmt = db()->prepare('INSERT INTO employee_skills (user_id, skill_id, proficiency, target_level, last_assessed) VALUES (?, ?, ?, ?, CURDATE())');
                $stmt->bind_param('iiii', $user['id'], $skillId, $proficiency, $target);
                $stmt->execute();
                log_audit($user['id'], 'employee_skill_create', 'Skill ID ' . $skillId);
                flash('success', 'Skill added.');
                redirect('employee/skills.php');
            }
        }
    }
}

$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

$countSql = 'SELECT COUNT(*) AS total FROM employee_skills JOIN skills ON skills.id = employee_skills.skill_id WHERE employee_skills.user_id = ?';
$listSql = 'SELECT employee_skills.*, skills.name FROM employee_skills JOIN skills ON skills.id = employee_skills.skill_id WHERE employee_skills.user_id = ?';
$params = [$user['id']];
$types = 'i';

if ($search !== '') {
    $countSql .= ' AND skills.name LIKE ?';
    $listSql .= ' AND skills.name LIKE ?';
    $like = '%' . $search . '%';
    $params[] = $like;
    $types .= 's';
}

$countStmt = db()->prepare($countSql);
$countStmt->bind_param($types, ...$params);
$countStmt->execute();
$total = (int) $countStmt->get_result()->fetch_assoc()['total'];

$listSql .= ' ORDER BY skills.name LIMIT ? OFFSET ?';
$listStmt = db()->prepare($listSql);
$typesList = $types . 'ii';
$params[] = $perPage;
$params[] = $offset;
$listStmt->bind_param($typesList, ...$params);
$listStmt->execute();
$skills = $listStmt->get_result();
$paginationParams = $search !== '' ? ['search' => $search] : [];
$pagination = paginate_links($total, $perPage, $page, base_url('employee/skills.php'), $paginationParams);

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
                    <input type="hidden" name="entry_id" value="<?= (int) $editSkill['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Skill</label>
                        <input class="form-control" value="<?= htmlspecialchars($editSkill['skill_name']) ?>" disabled>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <label class="form-label">Skill</label>
                        <select class="form-select" name="skill_id" required>
                            <option value="">Select</option>
                            <?php while ($skill = $allSkills->fetch_assoc()): ?>
                                <option value="<?= (int) $skill['id'] ?>"><?= htmlspecialchars($skill['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Proficiency (1-5)</label>
                    <input class="form-control" type="number" name="proficiency" min="1" max="5" value="<?= (int) ($editSkill['proficiency'] ?? 3) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Target (1-5)</label>
                    <input class="form-control" type="number" name="target_level" min="1" max="5" value="<?= (int) ($editSkill['target_level'] ?? 3) ?>">
                </div>
                <button class="btn btn-primary" type="submit"><?= $editSkill ? 'Update Skill' : 'Add Skill' ?></button>
                <?php if ($editSkill): ?>
                    <a class="btn btn-outline-secondary ms-2" href="<?= base_url('employee/skills.php') ?>">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Your Skills</h5>
                <form class="d-flex" method="get">
                    <input class="form-control me-2" name="search" placeholder="Search" value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit">Find</button>
                </form>
            </div>
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Skill</th>
                        <th>Proficiency</th>
                        <th>Target</th>
                        <th>Last assessed</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $skills->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= (int) $row['proficiency'] ?></td>
                            <td><?= (int) $row['target_level'] ?></td>
                            <td><?= htmlspecialchars($row['last_assessed'] ?? '-') ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('employee/skills.php?action=edit&id=' . (int) $row['id']) ?>">Edit</a>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="entry_id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Remove this skill?')">Delete</button>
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
