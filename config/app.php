<?php

declare(strict_types=1);

// Sembunyikan detail error PHP/DB dari output publik
ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Jakarta');

define('SESSION_IDLE_TIMEOUT', 900); // Batas tidak aktif sesi 15 menit (900 detik)
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 15); // Kunci sementara 15 detik jika gagal 5 kali

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/database.php';

define('APP_NAME', 'Campus Lost & Found');
define('APP_SUBTITLE', 'Universitas Muhammadiyah Surakarta');
$hostHeader = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocalBase = php_sapi_name() === 'cli'
    || str_starts_with($hostHeader, 'localhost')
    || str_starts_with($hostHeader, '127.0.0.1');
define('BASE_URL', $isLocalBase ? '/campus-lost-found' : '');

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getClientIp(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function getClientUserAgent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 255);
}

function destroyCurrentSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

// Cek session timeout otomatis setelah 15 menit tidak aktif
if (isset($_SESSION['user'])) {
    $lastActivity = (int) ($_SESSION['last_activity'] ?? time());
    if ((time() - $lastActivity) > SESSION_IDLE_TIMEOUT) {
        destroyCurrentSession();
        session_start();
        setFlash('warning', 'Sesi Anda telah berakhir karena tidak aktif selama 15 menit. Silakan masuk kembali.');
        redirect('login.php?timeout=1');
    }
    $_SESSION['last_activity'] = time();
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']['role']) && (isset($_SESSION['user']['user_id']) || isset($_SESSION['user']['admin_id']));
}

function isAdmin(): bool
{
    return (currentUser()['role'] ?? '') === 'admin' && isset($_SESSION['user']['admin_id']);
}

function isSuperAdmin(): bool
{
    return isAdmin() && ((currentUser()['admin_role'] ?? '') === 'super_admin');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrfOrFail(): void
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        exit('403 Forbidden: Token keamanan (CSRF) tidak valid atau kedaluwarsa.');
    }
}

function hashSecurePassword(string $password): string
{
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($password, PASSWORD_ARGON2ID);
    }
    return password_hash($password, PASSWORD_BCRYPT);
}

function isStrongAdminPassword(string $password): bool
{
    $len = strlen($password);
    if ($len < 8 || $len > 12) {
        return false;
    }
    return preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1
        && preg_match('/[^A-Za-z0-9]/', $password) === 1;
}

/**
 * Daftar lokasi kampus dan gedung di UMS untuk dropdown bertingkat.
 */
function getCampusLocations(): array
{
    return [
        'Kampus 1 (Pabelan)' => [
            'Bookstore',
            'Gd. Menwa/Lab KESMASY',
            'Gd.Satpam',
            'Gedung A (FAI-FIK)',
            'Gedung A. LAB TERPADU FAI',
            'Gedung B (FKIP + Microteaching)',
            'Gedung C (FKIP)',
            'Gedung CC (FKIP)',
            'Gedung D (FIK)',
            'Gedung E (FKIP)',
            'Gedung FIK/Eks BPD',
            'Gedung I (FH-FG-LBIPU)',
            'Gedung K (FFAR + OSCEE)',
            'Gedung M (FIK + Masjid Fadlurahman)',
            'Gedung Mahad Abu Bakar',
            'Gedung MUP',
            'Gedung O (Auditorium)',
            'Gedung P (Loket Mahasiswa)',
            'Gedung POR',
            'Gedung Q',
            'Gedung S (Islamic Center)',
            'Gedung T (Griya Mahasiswa)',
            'PPG',
            'Toko Koperasi',
        ],
        'Kampus 2 (Pabelan)' => [
            'Gedung F (FT)',
            'Gedung G (FEB)',
            'Gedung GG',
            'Gedung H (FT)',
            'Gedung J (FT-FKI)',
            'Gedung L (FPSI-PASCA+PROFESI)',
            'Gedung N (Perpustakaan)',
            'Gedung R (GOR)',
            'Gedung Siti Walidah',
            'Gedung W (LPPIK & Masjid Sudalmiyah Rais)',
            'Pos Satpam',
        ],
        'Kampus 4 (FKU/Rusunawa)' => [
            'Gedung Biru',
            'Gedung FK',
            'Gedung Hijau',
            'Gedung Kuning',
            'Gedung Rusunawa I (Putri)',
            'Gedung Rusunawa II (Putra)',
            'Masjid KH. Mas Mansyur',
        ],
    ];
}

/**
 * Gabungkan pilihan kampus, gedung, dan detail alamat menjadi satu teks lokasi.
 */
function buildLocationString(string $campus, string $building, string $detail = ''): string
{
    $campus = trim($campus);
    $building = trim($building);
    $detail = trim($detail);

    if ($campus === '' && $building === '') {
        return $detail;
    }

    $base = $campus !== '' && $building !== ''
        ? "$campus - $building"
        : ($campus !== '' ? $campus : $building);

    return $detail !== '' ? "$base | $detail" : $base;
}

/**
 * Render tampilan lokasi berbentuk pill kampus, nama gedung, dan detail alamat.
 */
function renderLocationChips(?string $location): string
{
    $loc = trim((string) $location);
    if ($loc === '') {
        return '<span class="text-muted">-</span>';
    }

    $campus = '';
    $building = '';
    $detail = '';

    if (str_contains($loc, ' | ')) {
        [$left, $detail] = explode(' | ', $loc, 2);
    } else {
        $left = $loc;
    }

    if (str_contains($left, ' - ')) {
        [$campus, $building] = explode(' - ', $left, 2);
    } elseif (preg_match('/^Kampus\s+\d+/i', $left)) {
        $campus = $left;
    } else {
        $building = $left;
    }

    $html = '<div class="loc-chips-wrap">';
    if ($campus !== '') {
        $html .= '<span class="loc-campus-pill"><i class="bi bi-geo-alt-fill me-1"></i>' . e($campus) . '</span>';
    }
    if ($campus !== '' && $building !== '') {
        $html .= '<span class="loc-divider">|</span>';
    }
    if ($building !== '' || $detail !== '') {
        $html .= '<div class="loc-building-box">';
        if ($building !== '') {
            $html .= '<div class="loc-building-name"><i class="bi bi-building me-1"></i>' . e($building) . '</div>';
        }
        if ($detail !== '') {
            $html .= '<div class="loc-detail-text">' . e($detail) . '</div>';
        }
        $html .= '</div>';
    }
    $html .= '</div>';

    return $html;
}

function logAdminActivity(
    PDO $pdo,
    ?int $adminId,
    string $action,
    string $description,
    ?string $targetType = null,
    ?int $targetId = null
): void {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_activity_logs (admin_id, action, description, target_type, target_id, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $adminId,
            substr($action, 0, 100),
            $description,
            $targetType ? substr($targetType, 0, 60) : null,
            $targetId,
            getClientIp(),
            getClientUserAgent(),
        ]);
    } catch (Throwable $e) {
        error_log('[AuditLog Error] ' . $e->getMessage());
    }
}

function verifyAdminReauth(PDO $pdo, int $adminId, string $password): bool
{
    if ($password === '') {
        return false;
    }
    $stmt = $pdo->prepare("SELECT password_hash, status FROM admins WHERE admin_id = ? LIMIT 1");
    $stmt->execute([$adminId]);
    $row = $stmt->fetch();
    if (!$row || $row['status'] !== 'active') {
        return false;
    }
    return password_verify($password, $row['password_hash']);
}

function requireAdminReauthOrRedirect(
    PDO $pdo,
    array $admin,
    string $redirectPath,
    string $contextDesc,
    ?string $targetType = null,
    ?int $targetId = null
): void {
    $reauthPw = $_POST['confirm_admin_password'] ?? '';
    if (!verifyAdminReauth($pdo, (int) $admin['admin_id'], $reauthPw)) {
        setFlash('danger', 'Verifikasi ulang password administrator gagal. Tindakan dibatalkan.');
        logAdminActivity($pdo, (int) $admin['admin_id'], 'REAUTH_FAILED', $contextDesc, $targetType, $targetId);
        redirect($redirectPath);
    }
}

function requireLogin(): array
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        redirect('login.php');
    }
    return currentUser();
}

function requireStudent(string $redirectForAdmin = 'admin/index.php', ?string $adminMsg = null): array
{
    $u = requireLogin();
    if (isAdmin() || empty($u['user_id'])) {
        setFlash('warning', $adminMsg ?? 'Fitur ini khusus akun Mahasiswa. Anda sedang masuk sebagai Admin.');
        redirect($redirectForAdmin);
    }
    return $u;
}

function requireAdmin(bool $requireSuperAdmin = false): array
{
    if (!isLoggedIn() || !isAdmin()) {
        setFlash('danger', 'Akses ditolak. Halaman ini khusus Administrator.');
        redirect(isLoggedIn() ? 'index.php' : 'login.php');
    }

    $pdo = getDbConnection();
    $adminId = (int) ($_SESSION['user']['admin_id'] ?? 0);

    // Selalu verifikasi status dan hak akses langsung dari database (jangan percaya session lama / input browser)
    $stmt = $pdo->prepare("SELECT admin_id, name, email, jabatan, admin_role, must_change_password, status FROM admins WHERE admin_id = ? LIMIT 1");
    $stmt->execute([$adminId]);
    $dbAdmin = $stmt->fetch();

    if (!$dbAdmin || $dbAdmin['status'] !== 'active') {
        logAdminActivity($pdo, $adminId ?: null, 'ACCESS_REVOKED', 'Akses ditolak karena akun admin tidak aktif atau tidak ditemukan.', 'admin', $adminId ?: null);
        destroyCurrentSession();
        session_start();
        setFlash('danger', 'Sesi dihentikan: akun administrator Anda tidak aktif.');
        redirect('login.php');
    }

    $_SESSION['user'] = [
        'admin_id'             => (int) $dbAdmin['admin_id'],
        'name'                 => $dbAdmin['name'],
        'email'                => $dbAdmin['email'],
        'jabatan'              => $dbAdmin['jabatan'],
        'admin_role'           => $dbAdmin['admin_role'],
        'must_change_password' => (int) $dbAdmin['must_change_password'],
        'role'                 => 'admin',
    ];

    $currentScript = basename($_SERVER['PHP_SELF']);
    if ((int) $dbAdmin['must_change_password'] === 1 && !in_array($currentScript, ['ganti-password.php', 'logout.php'], true)) {
        setFlash('warning', 'Anda wajib mengganti password awal sebelum menggunakan dashboard administrator.');
        redirect('admin/ganti-password.php');
    }

    if ($requireSuperAdmin && $dbAdmin['admin_role'] !== 'super_admin') {
        logAdminActivity($pdo, (int) $dbAdmin['admin_id'], 'UNAUTHORIZED_ACCESS', "Percobaan akses halaman khusus super_admin: $currentScript", 'page', null);
        http_response_code(403);
        exit('403 Forbidden: Akses ditolak. Fitur ini hanya untuk Super Admin pengelola akun.');
    }

    return $_SESSION['user'];
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function renderFlashAlert(?array $flash, string $wrapperClass = ''): void
{
    if (!$flash) {
        return;
    }
    $cls = $wrapperClass !== '' ? ' ' . $wrapperClass : '';
    echo '<div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show alert-auto-dismiss shadow-sm rounded-3' . $cls . '" role="alert">';
    echo e($flash['message']);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
    echo '</div>';
}

function formatTanggal(?string $dateStr): string
{
    if (!$dateStr) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function statusMeta(string $status): array
{
    return match ($status) {
        'pending'   => ['label' => 'Menunggu verifikasi', 'class' => 'badge-status-pending'],
        'verified'  => ['label' => 'Terverifikasi',       'class' => 'badge-status-verified'],
        'published' => ['label' => 'Dipublikasikan',      'class' => 'badge-status-published'],
        'claim'     => ['label' => 'Dalam proses klaim',  'class' => 'badge-status-claim'],
        'returned'  => ['label' => 'Dikembalikan',        'class' => 'badge-status-returned'],
        'closed'    => ['label' => 'Ditutup',             'class' => 'badge-status-closed'],
        'rejected'  => ['label' => 'Ditolak',             'class' => 'badge-status-rejected'],
        'approved'  => ['label' => 'Disetujui',           'class' => 'badge-status-returned'],
        'active'    => ['label' => 'Aktif',               'class' => 'badge-status-returned'],
        'inactive'  => ['label' => 'Nonaktif',            'class' => 'badge-status-rejected'],
        default     => ['label' => ucfirst($status),      'class' => 'badge-status-closed'],
    };
}

function renderStatusBadge(string $status): string
{
    $meta = statusMeta($status);
    return '<span class="badge-status ' . e($meta['class']) . '">' . e($meta['label']) . '</span>';
}

function getUnreadNotificationCount(PDO $pdo, ?int $id, string $role = 'student'): int
{
    if (!$id) {
        return 0;
    }
    $col = $role === 'admin' ? 'admin_id' : 'user_id';
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE $col = ? AND is_read = 0");
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn();
}

function addNotification(PDO $pdo, int $targetId, ?int $reportId, string $message, string $targetRole = 'student'): void
{
    $col = $targetRole === 'admin' ? 'admin_id' : 'user_id';
    // Cegah duplikasi notifikasi identik dalam 60 detik (misal double-click)
    if ($reportId !== null) {
        $dup = $pdo->prepare("SELECT notification_id FROM notifications WHERE $col = ? AND report_id = ? AND message = ? AND created_at >= (NOW() - INTERVAL 60 SECOND) LIMIT 1");
        $dup->execute([$targetId, $reportId, $message]);
    } else {
        $dup = $pdo->prepare("SELECT notification_id FROM notifications WHERE $col = ? AND report_id IS NULL AND message = ? AND created_at >= (NOW() - INTERVAL 60 SECOND) LIMIT 1");
        $dup->execute([$targetId, $message]);
    }
    if ($dup->fetchColumn()) {
        return;
    }
    $stmt = $pdo->prepare("INSERT INTO notifications ($col, report_id, message, is_read) VALUES (?, ?, ?, 0)");
    $stmt->execute([$targetId, $reportId, $message]);
}

function notifyAllAdmins(PDO $pdo, ?int $reportId, string $message): void
{
    $admins = $pdo->query("SELECT admin_id FROM admins WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $admId) {
        addNotification($pdo, (int) $admId, $reportId, $message, 'admin');
    }
}

function generatePublicCode(PDO $pdo, string $type): string
{
    $prefix = $type === 'found' ? 'FND' : 'LST';
    $stmt = $pdo->query('SELECT COALESCE(MAX(report_id), 0) + 1 FROM reports');
    $next = (int) $stmt->fetchColumn() + 240;
    return sprintf('%s-%04d', $prefix, $next);
}

function handlePhotoUpload(array $file, string $subDir = 'reports'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    if (!in_array($ext, $allowed, true)) {
        return null;
    }
    $dir = __DIR__ . '/../assets/uploads/' . $subDir;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $filename = uniqid($subDir . '_', true) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'assets/uploads/' . $subDir . '/' . $filename;
    }
    return null;
}

/**
 * Baca path foto serah terima dan dokumen identitas dari kolom handover_photo
 * (mendukung format JSON baru maupun string path lama).
 */
function parseHandoverPhotos(?string $raw): array
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return ['handover_photo' => null, 'identity_photo' => null];
    }
    if (str_starts_with($raw, '{')) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return [
                'handover_photo' => $decoded['handover_photo'] ?? null,
                'identity_photo' => $decoded['identity_photo'] ?? null,
            ];
        }
    }
    return ['handover_photo' => $raw, 'identity_photo' => null];
}

function handoverDocUrl(int $handoverId, string $type = 'handover'): string
{
    return url('lihat-dokumen.php?id=' . $handoverId . '&type=' . ($type === 'identity' ? 'identity' : 'handover'));
}
