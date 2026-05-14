<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

$user = current_user();
if (!$user) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$stmt = db()->prepare('SELECT id, type, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
$stmt->bind_param('i', $user['id']);
$stmt->execute();

$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode(['notifications' => $rows]);
