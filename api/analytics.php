<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

$scope = $_GET['scope'] ?? 'admin';

$skillLabels = [];
$skillCounts = [];
$skillQuery = db()->query('SELECT skills.name, COUNT(employee_skills.id) AS total FROM skills LEFT JOIN employee_skills ON skills.id = employee_skills.skill_id GROUP BY skills.id ORDER BY total DESC');
while ($row = $skillQuery->fetch_assoc()) {
    $skillLabels[] = $row['name'];
    $skillCounts[] = (int) $row['total'];
}

$today = (new DateTime())->format('Y-m-d');
$expiring = db()->prepare('SELECT COUNT(*) AS total FROM certifications WHERE expiry_date BETWEEN ? AND DATE_ADD(?, INTERVAL 30 DAY)');
$expiring->bind_param('ss', $today, $today);
$expiring->execute();
$expiringCount = (int) $expiring->get_result()->fetch_assoc()['total'];

$expired = db()->prepare('SELECT COUNT(*) AS total FROM certifications WHERE expiry_date < ?');
$expired->bind_param('s', $today);
$expired->execute();
$expiredCount = (int) $expired->get_result()->fetch_assoc()['total'];

$valid = db()->query('SELECT COUNT(*) AS total FROM certifications WHERE expiry_date >= CURDATE()')->fetch_assoc()['total'] ?? 0;

echo json_encode([
    'skillLabels' => $skillLabels,
    'skillCounts' => $skillCounts,
    'certStatus' => [(int) $valid, $expiringCount, $expiredCount],
    'scope' => $scope,
]);
