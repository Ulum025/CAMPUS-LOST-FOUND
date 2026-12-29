<?php
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$scope = $_GET['scope'] ?? '';
if ($scope === 'admin') {
    $user = currentAdmin();
    $role = 'admin';
    $id = $user['admin_id'] ?? null;
} elseif ($scope === 'student') {
    $user = currentStudent();
    $role = 'student';
    $id = $user['user_id'] ?? null;
} else {
    $user = currentStudent() ?? currentAdmin();
    $role = ($user['role'] ?? '') === 'admin' ? 'admin' : 'student';
    $id = $role === 'admin' ? ($user['admin_id'] ?? null) : ($user['user_id'] ?? null);
}

if (!$user || !$id) {
    http_response_code(401);
    echo json_encode(['unread' => 0, 'authenticated' => false]);
    exit;
}

$pdo = getDbConnection();
$unread = getUnreadNotificationCount($pdo, (int) $id, $role);

// Sidik versi data untuk mendeteksi perubahan laporan, foto, klaim, verifikasi, jadwal, dan serah terima secara real-time
$fpRow = $pdo->query("
    SELECT
        (SELECT CONCAT_WS(':', COUNT(*), COALESCE(MAX(notification_id), 0), COALESCE(SUM(is_read = 0), 0)) FROM notifications) AS n_fp,
        (SELECT CONCAT_WS(':', COUNT(*), COALESCE(MAX(report_id), 0), COALESCE(SUM(CRC32(CONCAT_WS('|', report_id, status, item_name, location))), 0)) FROM reports) AS r_fp,
        (SELECT CONCAT_WS(':', COUNT(*), COALESCE(MAX(photo_id), 0), COALESCE(SUM(CRC32(photo_url)), 0)) FROM report_photos) AS p_fp,
        (SELECT CONCAT_WS(':', COUNT(*), COALESCE(MAX(claim_id), 0), COALESCE(SUM(CRC32(CONCAT_WS('|', claim_id, claim_status, COALESCE(pickup_at, ''), COALESCE(pickup_location, '')))), 0)) FROM claims) AS c_fp,
        (SELECT CONCAT_WS(':', COUNT(*), COALESCE(MAX(verification_id), 0)) FROM verifications) AS v_fp,
        (SELECT CONCAT_WS(':', COUNT(*), COALESCE(MAX(id), 0)) FROM handover_records) AS h_fp
")->fetch();
$version = md5(implode('#', $fpRow ?: []));

echo json_encode([
    'authenticated' => true,
    'unread' => $unread,
    'version' => $version,
]);
exit;
