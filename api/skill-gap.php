<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

$user = current_user();
if (!$user) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$stmt = db()->prepare('SELECT skills.name, company_skill_requirements.required_level, COALESCE(employee_skills.proficiency, 0) AS current_level FROM company_skill_requirements JOIN skills ON skills.id = company_skill_requirements.skill_id LEFT JOIN employee_skills ON employee_skills.skill_id = skills.id AND employee_skills.user_id = ?');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$result = $stmt->get_result();

$gaps = [];
while ($row = $result->fetch_assoc()) {
    $gap = (int) $row['required_level'] - (int) $row['current_level'];
    if ($gap > 0) {
        $gaps[] = [
            'skill' => $row['name'],
            'required' => (int) $row['required_level'],
            'current' => (int) $row['current_level'],
            'gap' => $gap,
        ];
    }
}

echo json_encode(['gaps' => $gaps]);
