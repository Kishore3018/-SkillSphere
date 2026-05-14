<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle = 'Departments';
$errors = [];
$editDepartment = null;

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$editId = (int) ($_GET['id'] ?? 0);

if ($action === 'edit' && $editId > 0) {
    $stmt = db()->prepare('SELECT * FROM departments WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editDepartment = $stmt->get_result()->fetch_assoc();
}

if (is_post() && verify_csrf_token($_POST['csrf'] ?? '')) {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $departmentId = (int) ($_POST['department_id'] ?? 0);

    if ($name === '' && $action !== 'delete') {
        $errors[] = 'Department name is required.';
    }

    if (empty($errors)) {
        if ($action === 'update' && $departmentId > 0) {
            $stmt = db()->prepare('UPDATE departments SET name = ?, description = ? WHERE id = ?');
            $stmt->bind_param('ssi', $name, $description, $departmentId);
            $stmt->execute();
            log_audit((int) current_user()['id'], 'department_update', 'Department ID ' . $departmentId);
            flash('success', 'Department updated.');
            redirect('admin/departments.php');
        }

        if ($action === 'delete' && $departmentId > 0) {
            $check = db()->prepare('SELECT COUNT(*) AS total FROM users WHERE department_id = ?');
            $check->bind_param('i', $departmentId);
            $check->execute();
            $total = (int) $check->get_result()->fetch_assoc()['total'];
            if ($total > 0) {
                $errors[] = 'Department has assigned employees.';
            } else {
                $stmt = db()->prepare('DELETE FROM departments WHERE id = ?');
                $stmt->bind_param('i', $departmentId);
                $stmt->execute();
                log_audit((int) current_user()['id'], 'department_delete', 'Department ID ' . $departmentId);
                flash('success', 'Department deleted.');
                redirect('admin/departments.php');
            }
        }

        if ($action === 'create' || $action === '') {
            $stmt = db()->prepare('INSERT INTO departments (name, description) VALUES (?, ?)');
            $stmt->bind_param('ss', $name, $description);
            $stmt->execute();
            log_audit((int) current_user()['id'], 'department_create', 'Department ID ' . $stmt->insert_id);
            flash('success', 'Department added.');
            redirect('admin/departments.php');
        }
    }
}

$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

$countSql = 'SELECT COUNT(*) AS total FROM departments';
$listSql = 'SELECT * FROM departments';
$params = [];
$types = '';

if ($search !== '') {
    $countSql .= ' WHERE name LIKE ? OR description LIKE ?';
    $listSql .= ' WHERE name LIKE ? OR description LIKE ?';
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

$listSql .= ' ORDER BY name ASC LIMIT ? OFFSET ?';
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
$departments = $listStmt->get_result();
$paginationParams = $search !== '' ? ['search' => $search] : [];
$pagination = paginate_links($total, $perPage, $page, base_url('admin/departments.php'), $paginationParams);

require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-surface p-4">
            <h5 class="mb-3"><?= $editDepartment ? 'Edit Department' : 'Add Department' ?></h5>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
            <?php if ($msg = flash('success')): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="<?= $editDepartment ? 'update' : 'create' ?>">
                <?php if ($editDepartment): ?>
                    <input type="hidden" name="department_id" value="<?= (int) $editDepartment['id'] ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input class="form-control" name="name" value="<?= htmlspecialchars($editDepartment['name'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description"><?= htmlspecialchars($editDepartment['description'] ?? '') ?></textarea>
                </div>
                <button class="btn btn-primary" type="submit"><?= $editDepartment ? 'Update' : 'Save' ?></button>
                <?php if ($editDepartment): ?>
                    <a class="btn btn-outline-secondary ms-2" href="<?= base_url('admin/departments.php') ?>">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">All Departments</h5>
                <form class="d-flex" method="get">
                    <input class="form-control me-2" name="search" placeholder="Search" value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit">Find</button>
                </form>
            </div>
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $departments->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['description'] ?? '') ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('admin/departments.php?action=edit&id=' . (int) $row['id']) ?>">Edit</a>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="department_id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this department?')">Delete</button>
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
