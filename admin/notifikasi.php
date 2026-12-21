<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

// Tentukan halaman langkah berikutnya dari isi notifikasi dan status laporan
function resolveAdminNotifTarget(array $notif): array
{
    $msg = strtolower((string) ($notif['message'] ?? ''));
    $reportType = $notif['report_type'] ?? '';
    $reportStatus = $notif['report_status'] ?? '';

    if (str_contains($msg, 'serah terima') || str_contains($msg, 'pengembalian') || str_contains($msg, 'dikembalikan') || in_array($reportStatus, ['returned', 'closed'], true)) {
        return ['path' => 'admin/pengembalian.php', 'label' => 'Buka Pengembalian', 'icon' => 'bi-arrow-left-right'];
    }
    if (str_contains($msg, 'klaim') || $reportStatus === 'claim') {
        return ['path' => 'admin/verifikasi-klaim.php', 'label' => 'Periksa Klaim', 'icon' => 'bi-clipboard-check'];
    }
    if (in_array($reportStatus, ['pending', 'verified'], true)) {
        return ['path' => 'admin/verifikasi-laporan.php', 'label' => 'Verifikasi Laporan', 'icon' => 'bi-check2-square'];
    }
    if ($reportType === 'lost') {
        return ['path' => 'admin/laporan-hilang.php', 'label' => 'Buka Laporan', 'icon' => 'bi-journal-text'];
    }
    if ($reportType === 'found') {
        return ['path' => 'admin/laporan-temuan.php', 'label' => 'Buka Penemuan', 'icon' => 'bi-box-seam'];
    }
    if (str_contains($msg, 'menunggu verifikasi')) {
        return ['path' => 'admin/verifikasi-laporan.php', 'label' => 'Verifikasi Laporan', 'icon' => 'bi-check2-square'];
    }
    if (str_contains($msg, 'kehilangan')) {
        return ['path' => 'admin/laporan-hilang.php', 'label' => 'Buka Laporan', 'icon' => 'bi-journal-text'];
    }
    if (str_contains($msg, 'penemuan')) {
        return ['path' => 'admin/laporan-temuan.php', 'label' => 'Buka Penemuan', 'icon' => 'bi-box-seam'];
    }
    return ['path' => 'admin/index.php', 'label' => 'Buka Dasbor', 'icon' => 'bi-speedometer2'];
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
    SELECT n.*, r.public_code, r.item_name, r.report_type, r.status AS report_status
    FROM notifications n
    LEFT JOIN reports r ON r.report_id = n.report_id
    WHERE n.admin_id = ?
    ORDER BY n.created_at DESC, n.notification_id DESC
");
$stmt->execute([$admin['admin_id']]);
$notifs = $stmt->fetchAll();

$pageTitle = 'Notifikasi';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Notifikasi Petugas</h1>
    <div class="small text-muted">Klik notifikasi untuk langsung membuka halaman tindak lanjut berikutnya.</div>
  </div>
  <?php if (!empty($notifs)): ?>
    <form method="post">
      <?= csrfField() ?>
      <button type="submit" name="mark_all" value="1" class="btn btn-campus-secondary btn-sm">Tandai semua dibaca</button>
    </form>
  <?php endif; ?>
</div>

<div class="campus-card p-4 animate-fade-up">
  <?php if (empty($notifs)): ?>
    <p class="text-muted small mb-0">Belum ada notifikasi.</p>
  <?php else: ?>
    <div class="list-group list-group-flush">
      <?php foreach ($notifs as $n):
        $target = resolveAdminNotifTarget($n);
        $openUrl = url('admin/notifikasi.php?open=' . (int) $n['notification_id']);
      ?>
        <div class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-3 <?= !$n['is_read'] ? 'bg-light rounded-3 px-3 my-1 border-start border-4 border-primary' : 'px-3' ?>">
          <a href="<?= e($openUrl) ?>" class="text-decoration-none flex-grow-1" style="min-width: 220px;">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <?php if (!$n['is_read']): ?>
                <span class="badge rounded-pill text-bg-primary" style="font-size: 10px;">Baru</span>
              <?php endif; ?>
              <?php if (!empty($n['public_code'])): ?>
                <span class="badge text-bg-light border" style="font-size: 10.5px;"><?= e($n['public_code']) ?></span>
              <?php endif; ?>
              <?php if (!empty($n['report_status'])): ?>
                <?= renderStatusBadge($n['report_status']) ?>
              <?php endif; ?>
            </div>
            <div class="<?= !$n['is_read'] ? 'fw-semibold' : 'text-dark' ?>" style="color: var(--warna-ink);"><?= e($n['message']) ?></div>
            <div class="small text-muted mt-1"><i class="bi bi-clock me-1"></i><?= e(formatTanggal($n['created_at'])) ?></div>
          </a>
          <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <a href="<?= e($openUrl) ?>" class="btn btn-campus-primary btn-sm text-nowrap">
              <i class="bi <?= e($target['icon']) ?> me-1"></i><?= e($target['label']) ?> &rarr;
            </a>
            <?php if (!$n['is_read']): ?>
              <form method="post" class="m-0">
                <?= csrfField() ?>
                <input type="hidden" name="mark_id" value="<?= (int) $n['notification_id'] ?>">
                <button type="submit" class="btn btn-campus-mist btn-sm">Dibaca</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
