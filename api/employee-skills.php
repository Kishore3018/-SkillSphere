<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('employee');

header('Content-Type: application/json');

$user = current_user();
$stmt = db()->prepare('SELECT skills.name, employee_skills.proficiency FROM employee_skills JOIN skills ON skills.id = employee_skills.skill_id WHERE employee_skills.user_id = ?');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$result = $stmt->get_result();

$labels = [];
$values = [];
while ($row = $result->fetch_assoc()) {
    $labels[] = $row['name'];
    $values[] = (int) $row['proficiency'];
}

echo json_encode([
    'labels' => $labels,
    'values' => $values,
]);
