<?php
require_once __DIR__ . '/config/app.php';
$user = requireLogin();
$pdo = getDbConnection();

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

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['user_id']]);
$notifs = $stmt->fetchAll();

$pageTitle = 'Notifikasi Mahasiswa';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
    <div>
      <h1 class="font-serif-display h2 mb-1" style="color: var(--warna-ink);">Notifikasi</h1>
      <p class="small text-muted mb-0">Pembaruan status laporan kehilangan dan pengajuan klaim Anda.</p>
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
        <?php foreach ($notifs as $n): ?>
          <div class="list-group-item px-2 py-3 d-flex justify-content-between align-items-start gap-3 <?= !$n['is_read'] ? 'bg-light rounded-3 px-3 my-1' : '' ?>">
            <div class="d-flex gap-3 align-items-start">
              <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background: var(--warna-mist); color: var(--warna-ink);">
                <i class="bi <?= !$n['is_read'] ? 'bi-bell-fill text-primary' : 'bi-bell' ?>"></i>
              </div>
              <div>
                <div class="<?= !$n['is_read'] ? 'fw-semibold' : '' ?>" style="color: var(--warna-ink);"><?= e($n['message']) ?></div>
                <div class="small text-muted mt-1"><?= e(formatTanggal($n['created_at'])) ?></div>
              </div>
            </div>
            <?php if (!$n['is_read']): ?>
              <form method="post">
                <input type="hidden" name="mark_id" value="<?= (int) $n['notification_id'] ?>">
                <button type="submit" class="btn btn-campus-mist btn-sm">Dibaca</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
