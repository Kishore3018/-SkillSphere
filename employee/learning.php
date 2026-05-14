<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('employee');

$pageTitle = 'Learning Recommendations';
$user = current_user();

$stmt = db()->prepare('SELECT skills.id, skills.name FROM skills LEFT JOIN employee_skills ON skills.id = employee_skills.skill_id AND employee_skills.user_id = ? WHERE employee_skills.id IS NULL');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$missingSkills = $stmt->get_result();

$recommendations = [];
while ($skill = $missingSkills->fetch_assoc()) {
    $recStmt = db()->prepare('SELECT title, provider, url, level FROM learning_paths WHERE skill_id = ?');
    $recStmt->bind_param('i', $skill['id']);
    $recStmt->execute();
    $recommendations[] = [
        'skill' => $skill['name'],
        'paths' => $recStmt->get_result()->fetch_all(MYSQLI_ASSOC),
    ];
}

require __DIR__ . '/../includes/header.php';
?>
<div class="card-surface p-4">
    <h5 class="mb-3">Personalized Learning Paths</h5>
    <p class="text-muted">Based on your current skill gaps.</p>
    <?php if (empty($recommendations)): ?>
        <div class="alert alert-success">You're fully aligned with required skills. Great job!</div>
    <?php endif; ?>
    <?php foreach ($recommendations as $rec): ?>
        <div class="mb-4">
            <h6><?= htmlspecialchars($rec['skill']) ?></h6>
            <?php if (empty($rec['paths'])): ?>
                <div class="text-muted">No learning paths available.</div>
            <?php else: ?>
                <ul class="list-group">
                    <?php foreach ($rec['paths'] as $path): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?= htmlspecialchars($path['title']) ?> - <?= htmlspecialchars($path['provider'] ?? '') ?></span>
                            <?php if (!empty($path['url'])): ?>
                                <a href="<?= htmlspecialchars($path['url']) ?>" target="_blank">Open</a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
