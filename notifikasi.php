<?php
require_once __DIR__ . '/config/app.php';
$user = requireLogin();
$pdo = getDbConnection();

function resolveStudentNotifTarget(array $notif): array
{
    $msg = strtolower((string) ($notif['message'] ?? ''));
    if (str_contains($msg, 'diserahkan') || str_contains($msg, 'dikembalikan')) {
        return ['path' => 'jadwal-pengambilan.php', 'label' => 'Lihat Dokumentasi', 'icon' => 'bi-file-earmark-check'];
    }
    if (str_contains($msg, 'klaim') && str_contains($msg, 'disetujui')) {
        return ['path' => 'jadwal-pengambilan.php', 'label' => 'Lihat Jadwal', 'icon' => 'bi-calendar-event'];
    }
    return ['path' => 'aktivitas.php', 'label' => 'Lihat Aktivitas', 'icon' => 'bi-clock-history'];
}

if (isset($_GET['open'])) {
    $nid = (int) $_GET['open'];
    if ($nid > 0) {
        $oneStmt = $pdo->prepare('SELECT * FROM notifications WHERE notification_id = ? AND user_id = ? LIMIT 1');
        $oneStmt->execute([$nid, $user['user_id']]);
        $row = $oneStmt->fetch();
        if ($row) {
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?')
                ->execute([$nid, $user['user_id']]);
            $target = resolveStudentNotifTarget($row);
            redirect($target['path']);
        }
    }
    redirect('notifikasi.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_all'])) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['user_id']]);
        setFlash('success', 'Semua notifikasi ditandai telah dibaca.');
        redirect('notifikasi.php');
    } elseif (isset($_POST['mark_id'])) {
        $nid = (int) $_POST['mark_id'];
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?')->execute([$nid, $user['user_id']]);
        redirect('notifikasi.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC');
$stmt->execute([$user['user_id']]);
$notifs = $stmt->fetchAll();

$pageTitle = 'Notifikasi Mahasiswa';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
    <div>
      <h1 class="font-serif-display h2 mb-1" style="color: var(--warna-ink);">Notifikasi</h1>
      <p class="small text-muted mb-0">Klik notifikasi untuk langsung melihat pembaruan status laporan, klaim, atau jadwal pengambilan.</p>
    </div>
    <?php if (!empty($notifs)): ?>
      <form method="post">
        <button type="submit" name="mark_all" value="1" class="btn btn-campus-secondary btn-sm">
          <i class="bi bi-check2-all me-1"></i> Tandai semua dibaca
        </button>
      </form>
    <?php endif; ?>
  </div>

  <div class="campus-card p-3 p-md-4 animate-fade-up">
    <?php if (empty($notifs)): ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-bell-slash fs-1"></i>
        <p class="mt-2 mb-0">Belum ada notifikasi baru.</p>
      </div>
    <?php else: ?>
      <div class="list-group list-group-flush">
        <?php foreach ($notifs as $n):
          $target = resolveStudentNotifTarget($n);
          $openUrl = url('notifikasi.php?open=' . (int) $n['notification_id']);
        ?>
          <div class="list-group-item list-group-item-action px-2 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3 <?= !$n['is_read'] ? 'bg-light rounded-3 px-3 my-1 border-start border-4 border-primary' : 'px-3' ?>">
            <a href="<?= e($openUrl) ?>" class="d-flex gap-3 align-items-start text-decoration-none flex-grow-1" style="min-width: 220px;">
              <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background: var(--warna-mist); color: var(--warna-ink);">
                <i class="bi <?= !$n['is_read'] ? 'bi-bell-fill text-primary' : 'bi-bell' ?>"></i>
              </div>
              <div>
                <div class="<?= !$n['is_read'] ? 'fw-semibold' : 'text-dark' ?>" style="color: var(--warna-ink);"><?= e($n['message']) ?></div>
                <div class="small text-muted mt-1"><?= e(formatTanggal($n['created_at'])) ?></div>
              </div>
            </a>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <a href="<?= e($openUrl) ?>" class="btn btn-campus-primary btn-sm text-nowrap">
                <i class="bi <?= e($target['icon']) ?> me-1"></i><?= e($target['label']) ?> &rarr;
              </a>
              <?php if (!$n['is_read']): ?>
                <form method="post" class="m-0">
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
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
