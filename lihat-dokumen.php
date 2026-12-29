<?php
require_once __DIR__ . '/config/app.php';
$scope = $_GET['scope'] ?? '';
if ($scope === 'admin') {
    if (!isAdmin()) {
        setFlash('danger', 'Silakan masuk sebagai Administrator untuk mengakses dokumentasi ini.', 'admin');
        redirect('login.php?role=admin');
    }
    $user = currentAdmin();
} elseif ($scope === 'student') {
    if (!isStudent()) {
        setFlash('warning', 'Silakan masuk sebagai Mahasiswa untuk mengakses dokumentasi ini.', 'student');
        redirect('login.php?role=student');
    }
    $user = currentStudent();
} else {
    $user = requireLogin();
}
$pdo = getDbConnection();

$handoverId = (int) ($_GET['id'] ?? 0);
$type = ($_GET['type'] ?? 'handover') === 'identity' ? 'identity' : 'handover';

if ($handoverId <= 0) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
}

$stmt = $pdo->prepare('SELECT id, recipient_id, handover_photo FROM handover_records WHERE id = ? LIMIT 1');
$stmt->execute([$handoverId]);
$record = $stmt->fetch();

if (!$record) {
    http_response_code(404);
    exit('Dokumentasi tidak ditemukan.');
}

// Batasi akses hanya untuk admin atau mahasiswa penerima barang itu sendiri
if ($scope === 'admin') {
    $allowed = isAdmin();
} elseif ($scope === 'student') {
    $allowed = isStudent() && ((int) (currentStudent()['user_id'] ?? 0) === (int) $record['recipient_id']);
} else {
    $allowed = isAdmin() || (isStudent() && ((int) (currentStudent()['user_id'] ?? 0) === (int) $record['recipient_id']));
}
if (!$allowed) {
    http_response_code(403);
    exit('403 Forbidden: Anda tidak berhak mengakses dokumentasi ini.');
}

$photos = parseHandoverPhotos($record['handover_photo']);
$relPath = $type === 'identity' ? $photos['identity_photo'] : $photos['handover_photo'];

if (!$relPath) {
    http_response_code(404);
    exit('File tidak tersedia.');
}

$baseDir = realpath(__DIR__ . '/assets/uploads/handovers');
$fullPath = realpath(__DIR__ . '/' . ltrim($relPath, '/\\'));

if ($baseDir === false || $fullPath === false || !str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
    http_response_code(404);
    exit('File tidak ditemukan di server.');
}

$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$mimeMap = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
    'pdf'  => 'application/pdf',
];
$mime = $mimeMap[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
readfile($fullPath);
exit;
