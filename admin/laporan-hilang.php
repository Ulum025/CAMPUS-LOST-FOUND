<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['report_id'])) {
    verifyCsrfOrFail();
    $rid = (int) $_POST['report_id'];
    $action = $_POST['action'];
    $notes = trim($_POST['notes'] ?? '');
    $reauthPw = $_POST['confirm_admin_password'] ?? '';

    if (!verifyAdminReauth($pdo, (int) $admin['admin_id'], $reauthPw)) {
        setFlash('danger', 'Verifikasi ulang password admin gagal. Keputusan tidak disimpan.');
        logAdminActivity($pdo, (int) $admin['admin_id'], 'REAUTH_FAILED', "Gagal verifikasi ulang saat memverifikasi laporan kehilangan #$rid.", 'report', $rid);
        redirect('admin/laporan-hilang.php');
    }

    $repStmt = $pdo->prepare('SELECT * FROM reports WHERE report_id = ? LIMIT 1');
    $repStmt->execute([$rid]);
    $rep = $repStmt->fetch();

    if ($rep) {
        $newStatus = $action === 'approve' ? 'published' : 'rejected';
        $verStatus = $action === 'approve' ? 'approved' : 'rejected';
        $pdo->prepare('UPDATE reports SET status = ? WHERE report_id = ?')->execute([$newStatus, $rid]);
        $pdo->prepare("INSERT INTO verifications (admin_id, report_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, 'report', ?, ?, 'document')")
            ->execute([$admin['admin_id'], $rid, $verStatus, $notes]);

        logAdminActivity($pdo, (int) $admin['admin_id'], 'VERIFY_LOST_REPORT', "Laporan kehilangan {$rep['public_code']} diubah menjadi $newStatus.", 'report', $rid);

        $msg = $action === 'approve'
            ? "Laporan kehilangan {$rep['item_name']} ({$rep['public_code']}) telah diverifikasi dan dipublikasikan."
            : "Laporan kehilangan {$rep['item_name']} ({$rep['public_code']}) ditolak. Catatan: " . ($notes ?: 'Data belum lengkap.');
        addNotification($pdo, (int) $rep['user_id'], $rid, $msg);
        setFlash('success', 'Keputusan verifikasi laporan berhasil dicatat.');
    }
    redirect('admin/laporan-hilang.php');
}

$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$sql = "
    SELECT r.*, u.name AS reporter_name, c.category_name
    FROM reports r
    JOIN users u ON u.user_id = r.user_id
    JOIN categories c ON c.category_id = r.category_id
    WHERE r.report_type = 'lost'
";
$params = [];
if ($q !== '') {
    $sql .= ' AND (r.item_name LIKE ? OR r.public_code LIKE ? OR u.name LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($statusFilter !== '') {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$pageTitle = 'Laporan Kehilangan';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Laporan Kehilangan</h1>
    <div class="small text-muted">Kelola laporan barang hilang yang diajukan oleh mahasiswa.</div>
  </div>
</div>

<form method="get" class="campus-card p-3 mb-4 animate-fade-up">
  <div class="row g-2 align-items-center">
    <div class="col-md-5">
      <input type="text" name="q" class="form-control" placeholder="Cari kode, nama barang, atau pelapor..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-4">
      <select name="status" class="form-select">
        <option value="">Semua status</option>
        <?php foreach (['pending', 'published', 'returned', 'closed', 'rejected'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(statusMeta($st)['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-campus-primary flex-grow-1">Filter</button>
      <a href="<?= e(url('admin/laporan-hilang.php')) ?>" class="btn btn-campus-secondary">Reset</a>
    </div>
  </div>
</form>

<div class="campus-card p-4 animate-fade-up">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light small text-muted">
        <tr>
          <th>Kode</th>
          <th>Barang</th>
          <th>Pelapor</th>
          <th>Lokasi</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reports as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['public_code']) ?></td>
            <td>
              <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></div>
              <div class="small text-muted"><?= e($r['category_name']) ?></div>
            </td>
            <td><?= e($r['reporter_name']) ?></td>
            <td><?= e($r['location']) ?></td>
            <td><?= e(formatTanggal($r['report_date'])) ?></td>
            <td><?= renderStatusBadge($r['status']) ?></td>
            <td>
              <button type="button" class="btn btn-campus-mist btn-sm" data-bs-toggle="modal" data-bs-target="#lostDetailModal<?= (int) $r['report_id'] ?>">
                Detail
              </button>
            </td>
          </tr>

          <!-- Modal Detail Laporan Kehilangan (sesuai Dialog prototipe 86:3745) -->
          <div class="modal fade" id="lostDetailModal<?= (int) $r['report_id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content border-0 rounded-4 overflow-hidden">
                <div class="modal-accent-bar mt-2"></div>
                <div class="modal-header border-0 pb-0">
                  <div>
                    <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">
                      <?= e($r['public_code']) ?> &middot; <?= e(strtoupper(statusMeta($r['status'])['label'])) ?>
                    </div>
                    <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></h5>
                  </div>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                  <?= csrfField() ?>
                  <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                  <div class="modal-body">
                    <p class="small text-muted mb-3">Periksa data laporan sebelum mencatat keputusan.</p>
                    <div class="p-3 rounded-3 bg-light border mb-2">
                      <div class="small text-muted">Pelapor</div>
                      <div class="fw-semibold"><?= e($r['reporter_name']) ?></div>
                    </div>
                    <div class="row g-2 mb-2">
                      <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border">
                          <div class="small text-muted">Lokasi</div>
                          <div class="fw-semibold"><?= e($r['location']) ?></div>
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border">
                          <div class="small text-muted">Tanggal</div>
                          <div class="fw-semibold"><?= e(formatTanggal($r['report_date'])) ?></div>
                        </div>
                      </div>
                    </div>
                    <div class="p-3 rounded-3 bg-light border mb-2 small">
                      <div class="text-muted">Deskripsi</div>
                      <div><?= nl2br(e($r['description'])) ?></div>
                      <?php if ($r['private_details']): ?>
                        <hr class="my-2">
                        <div class="text-muted">Ciri Khusus (Privat)</div>
                        <div class="fw-semibold"><?= nl2br(e($r['private_details'])) ?></div>
                      <?php endif; ?>
                    </div>
                    <div class="mt-2">
                      <label class="form-label small fw-semibold">Catatan verifikasi (ubah keputusan kapan saja)</label>
                      <textarea name="notes" rows="2" class="form-control" placeholder="Opsional untuk persetujuan, wajib jika ditolak..."></textarea>
                    </div>
                    <div class="mt-2 p-2 rounded-3 bg-light border">
                      <label class="form-label small fw-bold text-danger mb-1"><i class="bi bi-key me-1"></i>Konfirmasi Password Admin *</label>
                      <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Masukkan password Anda" required>
                    </div>
                  </div>
                  <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="action" value="reject" class="btn btn-campus-danger btn-sm">Tolak</button>
                    <button type="submit" name="action" value="approve" class="btn btn-campus-primary btn-sm">Setujui &amp; Publikasikan</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
