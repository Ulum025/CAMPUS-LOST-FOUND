<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

// Klasifikasi kategori notifikasi untuk tab filter
function classifyNotifCategory(array $n): string
{
    $msg = strtolower((string) ($n['message'] ?? ''));
    if (str_contains($msg, 'klaim') || str_contains($msg, 'serah terima') || str_contains($msg, 'pengembalian') || str_contains($msg, 'dikembalikan') || str_contains($msg, 'jadwal pengambilan')) {
        return 'klaim';
    }
    if (str_contains($msg, 'laporan') || in_array($n['report_type'] ?? '', ['lost', 'found'], true)) {
        return 'laporan';
    }
    return 'lainnya';
}

// Tentukan halaman langkah berikutnya dari status DB terbaru dan isi notifikasi
function resolveAdminNotifTarget(array $notif): array
{
    $msg = strtolower((string) ($notif['message'] ?? ''));
    $reportType = $notif['report_type'] ?? '';
    $reportStatus = $notif['report_status'] ?? '';

    if (str_contains($msg, 'serah terima') || str_contains($msg, 'pengembalian') || str_contains($msg, 'dikembalikan') || in_array($reportStatus, ['returned', 'closed'], true)) {
        return ['path' => 'admin/pengembalian.php', 'label' => 'Buka Pengembalian', 'icon' => 'bi-arrow-left-right', 'style' => 'solid'];
    }
    if (str_contains($msg, 'klaim') || $reportStatus === 'claim') {
        return ['path' => 'admin/verifikasi-klaim.php', 'label' => 'Periksa Klaim', 'icon' => 'bi-file-earmark-text', 'style' => 'solid'];
    }
    if (in_array($reportStatus, ['pending', 'verified'], true)) {
        return ['path' => 'admin/verifikasi-laporan.php', 'label' => 'Verifikasi Laporan', 'icon' => 'bi-check2-square', 'style' => $notif['is_read'] ? 'solid' : 'outline'];
    }
    if ($reportStatus === 'rejected') {
        return ['path' => 'admin/verifikasi-laporan.php?tab=riwayat&status=rejected', 'label' => 'Lihat Detail', 'icon' => 'bi-book', 'style' => 'outline'];
    }
    if ($reportType === 'lost') {
        return ['path' => 'admin/laporan-hilang.php', 'label' => 'Lihat Detail', 'icon' => 'bi-book', 'style' => 'outline'];
    }
    if ($reportType === 'found') {
        return ['path' => 'admin/laporan-temuan.php', 'label' => 'Lihat Detail', 'icon' => 'bi-book', 'style' => 'outline'];
    }
    if (str_contains($msg, 'menunggu verifikasi')) {
        return ['path' => 'admin/verifikasi-laporan.php', 'label' => 'Verifikasi Laporan', 'icon' => 'bi-check2-square', 'style' => 'solid'];
    }
    if (str_contains($msg, 'kehilangan')) {
        return ['path' => 'admin/laporan-hilang.php', 'label' => 'Lihat Detail', 'icon' => 'bi-book', 'style' => 'outline'];
    }
    if (str_contains($msg, 'penemuan')) {
        return ['path' => 'admin/laporan-temuan.php', 'label' => 'Lihat Detail', 'icon' => 'bi-book', 'style' => 'outline'];
    }
    return ['path' => 'admin/index.php', 'label' => 'Buka Dasbor', 'icon' => 'bi-speedometer2', 'style' => 'outline'];
}

function notifIconStyle(array $n, string $cat): array
{
    $status = $n['report_status'] ?? '';
    if ($status === 'rejected') {
        return ['bg' => '#fdecec', 'color' => '#c0392b', 'icon' => 'bi-box-seam'];
    }
    if ($status === 'returned' || $status === 'closed') {
        return ['bg' => '#e6f7ee', 'color' => '#176B40', 'icon' => 'bi-box-seam'];
    }
    if ($cat === 'klaim') {
        return ['bg' => '#f1ebff', 'color' => '#5136A5', 'icon' => 'bi-shield-check'];
    }
    if ($status === 'pending' || $status === 'verified') {
        return ['bg' => '#fff5dc', 'color' => '#b7791f', 'icon' => 'bi-laptop'];
    }
    if ($cat === 'laporan') {
        return ['bg' => '#e8f1ff', 'color' => '#2455A0', 'icon' => 'bi-file-earmark-text'];
    }
    return ['bg' => '#eef2f7', 'color' => '#334155', 'icon' => 'bi-info-circle'];
}

// Klik notifikasi: tandai sudah dibaca lalu arahkan ke langkah berikutnya
if (isset($_GET['open'])) {
    $nid = (int) $_GET['open'];
    if ($nid > 0) {
        $oneStmt = $pdo->prepare("
            SELECT n.*, r.report_type, r.status AS report_status
            FROM notifications n
            LEFT JOIN reports r ON r.report_id = n.report_id
            WHERE n.notification_id = ? AND n.admin_id = ?
            LIMIT 1
        ");
        $oneStmt->execute([$nid, $admin['admin_id']]);
        $row = $oneStmt->fetch();
        if ($row) {
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND admin_id = ?')
                ->execute([$nid, $admin['admin_id']]);
            $target = resolveAdminNotifTarget($row);
            redirect($target['path']);
        }
    }
    redirect('admin/notifikasi.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    if (isset($_POST['mark_all'])) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE admin_id = ?')->execute([$admin['admin_id']]);
        setFlash('success', 'Semua notifikasi petugas ditandai sudah dibaca.');
    } elseif (isset($_POST['mark_id'])) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND admin_id = ?')->execute([(int) $_POST['mark_id'], $admin['admin_id']]);
    }
    redirect('admin/notifikasi.php');
}

$stmt = $pdo->prepare("
    SELECT n.*, r.public_code, r.item_name, r.report_type, r.status AS report_status,
           (SELECT v.notes FROM verifications v WHERE v.report_id = n.report_id ORDER BY v.verified_at DESC LIMIT 1) AS latest_note
    FROM notifications n
    LEFT JOIN reports r ON r.report_id = n.report_id
    WHERE n.admin_id = ?
    ORDER BY n.created_at DESC, n.notification_id DESC
");
$stmt->execute([$admin['admin_id']]);
$allNotifs = $stmt->fetchAll();

// Hitung jumlah tiap kategori untuk pill filter
$counts = ['semua' => count($allNotifs), 'laporan' => 0, 'klaim' => 0, 'lainnya' => 0];
foreach ($allNotifs as &$item) {
    $cat = classifyNotifCategory($item);
    $item['_cat'] = $cat;
    $counts[$cat]++;
}
unset($item);

$filterCat = $_GET['cat'] ?? 'semua';
if (!in_array($filterCat, ['semua', 'laporan', 'klaim', 'lainnya'], true)) {
    $filterCat = 'semua';
}
$search = trim($_GET['q'] ?? '');

$filteredNotifs = array_values(array_filter($allNotifs, static function (array $n) use ($filterCat, $search): bool {
    if ($filterCat !== 'semua' && $n['_cat'] !== $filterCat) {
        return false;
    }
    if ($search !== '') {
        $hay = strtolower(($n['message'] ?? '') . ' ' . ($n['public_code'] ?? '') . ' ' . ($n['item_name'] ?? '') . ' ' . ($n['latest_note'] ?? ''));
        if (!str_contains($hay, strtolower($search))) {
            return false;
        }
    }
    return true;
}));

$pageTitle = 'Notifikasi';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="mb-3 animate-fade-up">
  <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Notifikasi Petugas</h1>
  <div class="small text-muted">Pantau laporan baru, pengajuan klaim, dan aktivitas verifikasi secara real-time.</div>
</div>

<!-- Toolbar Filter & Pencarian -->
<div class="campus-card p-3 mb-3 animate-fade-up">
  <div class="notif-toolbar">
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= e(url('admin/notifikasi.php?cat=semua' . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>" class="notif-filter-pill <?= $filterCat === 'semua' ? 'active' : '' ?>">
        <span>Semua</span>
        <span class="notif-filter-count"><?= $counts['semua'] ?></span>
      </a>
      <a href="<?= e(url('admin/notifikasi.php?cat=laporan' . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>" class="notif-filter-pill <?= $filterCat === 'laporan' ? 'active' : '' ?>">
        <i class="bi bi-file-earmark-text"></i>
        <span>Laporan</span>
        <span class="notif-filter-count"><?= $counts['laporan'] ?></span>
      </a>
      <a href="<?= e(url('admin/notifikasi.php?cat=klaim' . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>" class="notif-filter-pill <?= $filterCat === 'klaim' ? 'active' : '' ?>">
        <i class="bi bi-shield-check"></i>
        <span>Klaim</span>
        <span class="notif-filter-count"><?= $counts['klaim'] ?></span>
      </a>
      <a href="<?= e(url('admin/notifikasi.php?cat=lainnya' . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>" class="notif-filter-pill <?= $filterCat === 'lainnya' ? 'active' : '' ?>">
        <i class="bi bi-info-circle"></i>
        <span>Lainnya</span>
        <?php if ($counts['lainnya'] > 0): ?><span class="notif-filter-count"><?= $counts['lainnya'] ?></span><?php endif; ?>
      </a>
    </div>

    <div class="d-flex flex-wrap gap-2 align-items-center">
      <form method="get" class="d-flex align-items-center m-0">
        <input type="hidden" name="cat" value="<?= e($filterCat) ?>">
        <div class="input-group input-group-sm" style="width: 210px;">
          <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
          <input type="text" name="q" class="form-control border-start-0" placeholder="Cari notifikasi..." value="<?= e($search) ?>">
        </div>
      </form>
      <form method="post" class="m-0">
        <?= csrfField() ?>
        <button type="submit" name="mark_all" value="1" class="btn btn-sm notif-btn-outline">
          <i class="bi bi-check2 me-1"></i>Tandai semua dibaca
        </button>
      </form>
    </div>
  </div>
</div>

<!-- Daftar Kartu Notifikasi -->
<div class="d-flex flex-column gap-2 animate-fade-up">
  <?php if (empty($filteredNotifs)): ?>
    <div class="campus-card p-5 text-center text-muted">
      <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>
      <div class="small">Tidak ada notifikasi yang sesuai.</div>
    </div>
  <?php else: ?>
    <?php foreach ($filteredNotifs as $n):
      $target = resolveAdminNotifTarget($n);
      $openUrl = url('admin/notifikasi.php?open=' . (int) $n['notification_id']);
      $icon = notifIconStyle($n, $n['_cat']);
      $noteText = trim((string) ($n['latest_note'] ?? ''));
      $showNote = $noteText !== '' && ($n['report_status'] ?? '') === 'rejected' && !str_contains($noteText, '@');
    ?>
      <div class="notif-card-row <?= !$n['is_read'] ? 'is-unread' : '' ?>">
        <div class="d-flex align-items-center gap-3 flex-grow-1" style="min-width: 250px;">
          <span class="notif-icon-tile" style="background: <?= e($icon['bg']) ?>; color: <?= e($icon['color']) ?>;">
            <i class="bi <?= e($icon['icon']) ?>"></i>
          </span>
          <a href="<?= e($openUrl) ?>" class="text-decoration-none flex-grow-1" style="min-width: 0;">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <?php if (!$n['is_read']): ?>
                <span class="notif-badge-new">Baru</span>
              <?php endif; ?>
              <?php if (!empty($n['public_code'])): ?>
                <span class="badge text-bg-light border text-dark fw-semibold" style="font-size: 11px;"><?= e($n['public_code']) ?></span>
              <?php endif; ?>
              <?php if (!empty($n['report_status'])): ?>
                <?= renderStatusBadge($n['report_status']) ?>
              <?php endif; ?>
            </div>
            <div class="<?= !$n['is_read'] ? 'fw-semibold' : 'fw-medium' ?>" style="color: #16263f; font-size: 14px;"><?= e($n['message']) ?></div>
            <?php if ($showNote): ?>
              <div class="small text-muted mt-1"><i class="bi bi-chat-left-text me-1"></i>Catatan: <?= e($noteText) ?></div>
            <?php endif; ?>
          </a>
        </div>

        <div class="d-flex align-items-center gap-3 flex-shrink-0 ms-auto">
          <div class="small text-muted text-nowrap">
            <i class="bi bi-calendar3 me-1"></i><?= e(formatTanggal($n['created_at'])) ?>, <?= e(date('H:i', strtotime((string) $n['created_at']))) ?>
          </div>
          <a href="<?= e($openUrl) ?>" class="btn btn-sm <?= $target['style'] === 'solid' ? 'notif-btn-navy' : 'notif-btn-outline' ?>">
            <i class="bi <?= e($target['icon']) ?> me-1"></i><?= e($target['label']) ?>
          </a>
          <div class="dropdown">
            <button type="button" class="btn btn-sm btn-link text-muted p-1" data-bs-toggle="dropdown" aria-label="Menu notifikasi">
              <i class="bi bi-three-dots-vertical"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 small">
              <li><a class="dropdown-item" href="<?= e($openUrl) ?>"><i class="bi bi-box-arrow-up-right me-2"></i>Buka halaman terkait</a></li>
              <?php if (!$n['is_read']): ?>
                <li>
                  <form method="post" class="m-0">
                    <?= csrfField() ?>
                    <input type="hidden" name="mark_id" value="<?= (int) $n['notification_id'] ?>">
                    <button type="submit" class="dropdown-item"><i class="bi bi-check2 me-2"></i>Tandai sudah dibaca</button>
                  </form>
                </li>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
