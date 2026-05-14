<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle = 'Assign Skills';
$errors = [];

$employees = db()->query('SELECT id, name FROM users WHERE role = "employee" ORDER BY name');
$skills = db()->query('SELECT id, name FROM skills ORDER BY name');

if (is_post() && verify_csrf_token($_POST['csrf'] ?? '')) {
    $employeeId = (int) ($_POST['employee_id'] ?? 0);
    $skillId = (int) ($_POST['skill_id'] ?? 0);
    $proficiency = (int) ($_POST['proficiency'] ?? 1);
    $target = (int) ($_POST['target_level'] ?? 3);

    if ($employeeId === 0 || $skillId === 0) {
        $errors[] = 'Select employee and skill.';
    } else {
        $check = db()->prepare('SELECT id FROM employee_skills WHERE user_id = ? AND skill_id = ?');
        $check->bind_param('ii', $employeeId, $skillId);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $errors[] = 'Skill already assigned to this employee.';
        } else {
            $stmt = db()->prepare('INSERT INTO employee_skills (user_id, skill_id, proficiency, target_level, last_assessed) VALUES (?, ?, ?, ?, CURDATE())');
            $stmt->bind_param('iiii', $employeeId, $skillId, $proficiency, $target);
            $stmt->execute();
            log_audit((int) current_user()['id'], 'assign_skill', 'Employee ID ' . $employeeId . ', Skill ID ' . $skillId);
            flash('success', 'Skill assigned.');
            redirect('admin/assign-skills.php');
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="card-surface p-4">
    <h5 class="mb-3">Assign Skill to Employee</h5>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>
    <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <form method="post" class="row g-3">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="col-md-4">
            <label class="form-label">Employee</label>
            <select class="form-select" name="employee_id" required>
                <option value="">Select</option>
                <?php while ($emp = $employees->fetch_assoc()): ?>
                    <option value="<?= (int) $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Skill</label>
            <select class="form-select" name="skill_id" required>
                <option value="">Select</option>
                <?php while ($skill = $skills->fetch_assoc()): ?>
                    <option value="<?= (int) $skill['id'] ?>"><?= htmlspecialchars($skill['name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Current</label>
            <input class="form-control" type="number" name="proficiency" min="1" max="5" value="3">
        </div>
        <div class="col-md-2">
            <label class="form-label">Target</label>
            <input class="form-control" type="number" name="target_level" min="1" max="5" value="4">
        </div>
        <div class="col-12">
            <button class="btn btn-primary" type="submit">Assign Skill</button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
