<?php
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['unread' => 0, 'authenticated' => false]);
    exit;
}

$user = currentUser();
$pdo = getDbConnection();
$role = ($user['role'] ?? '') === 'admin' ? 'admin' : 'student';
$id = $role === 'admin' ? ($user['admin_id'] ?? null) : ($user['user_id'] ?? null);
$unread = getUnreadNotificationCount($pdo, $id ? (int) $id : null, $role);

echo json_encode([
    'authenticated' => true,
    'unread' => $unread,
]);
exit;
