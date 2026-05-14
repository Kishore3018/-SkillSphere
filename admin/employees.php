<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle = 'Employees';
$errors = [];
$editEmployee = null;

$departments = db()->query('SELECT id, name FROM departments ORDER BY name');

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$editId = (int) ($_GET['id'] ?? 0);

if ($action === 'edit' && $editId > 0) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND role = "employee"');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editEmployee = $stmt->get_result()->fetch_assoc();
}

if (is_post() && verify_csrf_token($_POST['csrf'] ?? '')) {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $departmentId = (int) ($_POST['department_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $password = $_POST['password'] ?? '';
    $employeeId = (int) ($_POST['employee_id'] ?? 0);
    $isActive = (int) ($_POST['is_active'] ?? 1);

    if ($name === '' || $email === '') {
        $errors[] = 'Name and email are required.';
    }

    if (($action === 'create') && $password === '') {
        $errors[] = 'Temporary password is required.';
    }

    if ($password !== '') {
        $errors = array_merge($errors, password_errors($password));
    }

    if (empty($errors)) {
        if ($action === 'update' && $employeeId > 0) {
            $check = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $check->bind_param('si', $email, $employeeId);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $errors[] = 'Email is already registered.';
            } else {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = db()->prepare('UPDATE users SET department_id = ?, name = ?, email = ?, title = ?, password_hash = ?, is_active = ? WHERE id = ? AND role = "employee"');
                    $stmt->bind_param('issssii', $departmentId, $name, $email, $title, $hash, $isActive, $employeeId);
                } else {
                    $stmt = db()->prepare('UPDATE users SET department_id = ?, name = ?, email = ?, title = ?, is_active = ? WHERE id = ? AND role = "employee"');
                    $stmt->bind_param('isssii', $departmentId, $name, $email, $title, $isActive, $employeeId);
                }
                $stmt->execute();
                log_audit((int) current_user()['id'], 'employee_update', 'Employee ID ' . $employeeId);
                flash('success', 'Employee updated.');
                redirect('admin/employees.php');
            }
        }

        if ($action === 'delete' && $employeeId > 0) {
            $cleanup = [
                'DELETE FROM employee_skills WHERE user_id = ?',
                'DELETE FROM certifications WHERE user_id = ?',
                'DELETE FROM notifications WHERE user_id = ?',
                'DELETE FROM password_resets WHERE user_id = ?',
                'DELETE FROM employee_projects WHERE user_id = ?',
            ];
            foreach ($cleanup as $sql) {
                $stmt = db()->prepare($sql);
                $stmt->bind_param('i', $employeeId);
                $stmt->execute();
            }
            $stmt = db()->prepare('DELETE FROM users WHERE id = ? AND role = "employee"');
            $stmt->bind_param('i', $employeeId);
            $stmt->execute();
            log_audit((int) current_user()['id'], 'employee_delete', 'Employee ID ' . $employeeId);
            flash('success', 'Employee deleted.');
            redirect('admin/employees.php');
        }

        if ($action === 'create' || $action === '') {
            $check = db()->prepare('SELECT id FROM users WHERE email = ?');
            $check->bind_param('s', $email);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $errors[] = 'Email is already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = db()->prepare('INSERT INTO users (role, department_id, name, email, title, password_hash, is_active) VALUES ("employee", ?, ?, ?, ?, ?, 1)');
                $stmt->bind_param('issss', $departmentId, $name, $email, $title, $hash);
                $stmt->execute();
                log_audit((int) current_user()['id'], 'employee_create', 'Employee ID ' . $stmt->insert_id);
                flash('success', 'Employee created.');
                redirect('admin/employees.php');
            }
        }
    }
}

$search = sanitize($_GET['search'] ?? '');
$query = 'SELECT users.*, departments.name AS department FROM users LEFT JOIN departments ON users.department_id = departments.id WHERE role = "employee"';
$params = [];
$types = '';

if ($search !== '') {
    $query .= ' AND (users.name LIKE ? OR users.email LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like];
    $types = 'ss';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$countStmt = db()->prepare(str_replace('users.*', 'COUNT(*) AS total', $query));
if ($params) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = (int) $countStmt->get_result()->fetch_assoc()['total'];

$stmt = db()->prepare($query . ' ORDER BY users.created_at DESC LIMIT ? OFFSET ?');
if ($params) {
    $typesList = $types . 'ii';
    $params[] = $perPage;
    $params[] = $offset;
    $stmt->bind_param($typesList, ...$params);
} else {
    $stmt->bind_param('ii', $perPage, $offset);
}
$stmt->execute();
$employees = $stmt->get_result();
$paginationParams = $search !== '' ? ['search' => $search] : [];
$pagination = paginate_links($total, $perPage, $page, base_url('admin/employees.php'), $paginationParams);

require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-surface p-4">
            <h5 class="mb-3"><?= $editEmployee ? 'Edit Employee' : 'Add Employee' ?></h5>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
            <?php if ($msg = flash('success')): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="<?= $editEmployee ? 'update' : 'create' ?>">
                <?php if ($editEmployee): ?>
                    <input type="hidden" name="employee_id" value="<?= (int) $editEmployee['id'] ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Full name</label>
                    <input class="form-control" name="name" value="<?= htmlspecialchars($editEmployee['name'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input class="form-control" name="email" type="email" value="<?= htmlspecialchars($editEmployee['email'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Department</label>
                    <select class="form-select" name="department_id">
                        <option value="">Unassigned</option>
                        <?php while ($dept = $departments->fetch_assoc()): ?>
                            <option value="<?= (int) $dept['id'] ?>" <?= (int) ($editEmployee['department_id'] ?? 0) === (int) $dept['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dept['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input class="form-control" name="title" value="<?= htmlspecialchars($editEmployee['title'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label"><?= $editEmployee ? 'Reset password (optional)' : 'Temporary password' ?></label>
                    <input class="form-control" name="password" type="password" <?= $editEmployee ? '' : 'required' ?>>
                    <div class="form-text">8+ chars, uppercase, lowercase, number, symbol.</div>
                </div>
                <?php if ($editEmployee): ?>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="is_active">
                            <option value="1" <?= (int) ($editEmployee['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= (int) ($editEmployee['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit"><?= $editEmployee ? 'Update employee' : 'Create employee' ?></button>
                <?php if ($editEmployee): ?>
                    <a class="btn btn-outline-secondary ms-2" href="<?= base_url('admin/employees.php') ?>">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Employee Directory</h5>
                <form class="d-flex" method="get">
                    <input class="form-control me-2" name="search" placeholder="Search" value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit">Find</button>
                </form>
            </div>
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $employees->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['department'] ?? 'Unassigned') ?></td>
                            <td><?= htmlspecialchars($row['title'] ?? '-') ?></td>
                            <td><?= (int) $row['is_active'] === 1 ? 'Active' : 'Inactive' ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('admin/employees.php?action=edit&id=' . (int) $row['id']) ?>">Edit</a>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="employee_id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this employee?')">Delete</button>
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
