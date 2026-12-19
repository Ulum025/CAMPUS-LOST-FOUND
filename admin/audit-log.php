<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

// Audit log bersifat read-only (tidak boleh diubah atau dihapus melalui dashboard)
$actionFilter = trim($_GET['action'] ?? '');
$sql = "
    SELECT l.*, a.name AS admin_name, a.email AS admin_email
    FROM admin_activity_logs l
    LEFT JOIN admins a ON a.admin_id = l.admin_id
";
$params = [];
if ($actionFilter !== '') {
    $sql .= ' WHERE l.action = ?';
    $params[] = $actionFilter;
}
$sql .= ' ORDER BY l.log_id DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actions = $pdo->query('SELECT DISTINCT action FROM admin_activity_logs ORDER BY action ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Audit Log';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Audit Log Aktivitas Admin</h1>
    <div class="small text-muted">Catatan aktivitas keamanan &amp; operasional (read-only, tidak dapat diubah atau dihapus).</div>
  </div>
</div>

<form method="get" class="campus-card p-3 mb-4 animate-fade-up">
  <div class="row g-2 align-items-center">
    <div class="col-md-5">
      <select name="action" class="form-select">
        <option value="">Semua jenis aktivitas</option>
        <?php foreach ($actions as $act): ?>
          <option value="<?= e($act) ?>" <?= $actionFilter === $act ? 'selected' : '' ?>><?= e($act) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button type="submit" class="btn btn-campus-primary btn-sm px-3">Filter</button>
      <a href="<?= e(url('admin/audit-log.php')) ?>" class="btn btn-campus-secondary btn-sm">Reset</a>
    </div>
  </div>
</form>

<div class="campus-card p-4 animate-fade-up">
  <div class="table-responsive">
    <table class="table align-middle mb-0 small">
      <thead class="table-light text-muted">
        <tr>
          <th>Waktu</th>
          <th>Admin</th>
          <th>Aksi</th>
          <th>Deskripsi</th>
          <th>Target</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada catatan log aktivitas.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td class="text-nowrap"><?= e($l['created_at']) ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($l['admin_name'] ?: 'Sistem / Anonim') ?></div>
                <div class="text-muted" style="font-size: 11px;"><?= e($l['admin_email'] ?: '-') ?></div>
              </td>
              <td><span class="badge text-bg-light border"><?= e($l['action']) ?></span></td>
              <td><?= e($l['description']) ?></td>
              <td class="text-muted"><?= e(($l['target_type'] ?: '-') . ($l['target_id'] ? ' #' . $l['target_id'] : '')) ?></td>
              <td class="text-muted text-nowrap"><?= e($l['ip_address']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
