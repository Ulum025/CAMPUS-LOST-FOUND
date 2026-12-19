<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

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

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE admin_id = ? ORDER BY created_at DESC');
$stmt->execute([$admin['admin_id']]);
$notifs = $stmt->fetchAll();

$pageTitle = 'Notifikasi';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Notifikasi Petugas</h1>
    <div class="small text-muted">Pemberitahuan laporan baru dan klaim yang memerlukan tindakan.</div>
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
      <?php foreach ($notifs as $n): ?>
        <div class="list-group-item d-flex justify-content-between align-items-center gap-3 <?= !$n['is_read'] ? 'bg-light rounded-3 px-3 my-1' : '' ?>">
          <div>
            <div class="<?= !$n['is_read'] ? 'fw-semibold' : '' ?>" style="color: var(--warna-ink);"><?= e($n['message']) ?></div>
            <div class="small text-muted"><?= e(formatTanggal($n['created_at'])) ?></div>
          </div>
          <?php if (!$n['is_read']): ?>
            <form method="post">
              <?= csrfField() ?>
              <input type="hidden" name="mark_id" value="<?= (int) $n['notification_id'] ?>">
              <button type="submit" class="btn btn-campus-mist btn-sm">Dibaca</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
