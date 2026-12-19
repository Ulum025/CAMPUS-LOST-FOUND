<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_id'], $_POST['decision'])) {
    verifyCsrfOrFail();
    $rid = (int) $_POST['report_id'];
    $decision = $_POST['decision']; // publish | reject
    $notes = trim($_POST['notes'] ?? '');
    $reauthPw = $_POST['confirm_admin_password'] ?? '';

    if (!verifyAdminReauth($pdo, (int) $admin['admin_id'], $reauthPw)) {
        setFlash('danger', 'Verifikasi ulang password admin gagal. Keputusan tidak disimpan.');
        logAdminActivity($pdo, (int) $admin['admin_id'], 'REAUTH_FAILED', "Gagal verifikasi ulang saat memverifikasi laporan #$rid.", 'report', $rid);
        redirect('admin/verifikasi-laporan.php');
    }

    $repStmt = $pdo->prepare('SELECT * FROM reports WHERE report_id = ? LIMIT 1');
    $repStmt->execute([$rid]);
    $rep = $repStmt->fetch();

    if ($rep) {
        $newStatus = $decision === 'publish' ? 'published' : 'rejected';
        $verStatus = $decision === 'publish' ? 'approved' : 'rejected';

        $pdo->prepare('UPDATE reports SET status = ? WHERE report_id = ?')->execute([$newStatus, $rid]);
        $pdo->prepare("INSERT INTO verifications (admin_id, report_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, 'report', ?, ?, 'physical')")
            ->execute([$admin['admin_id'], $rid, $verStatus, $notes]);

        logAdminActivity($pdo, (int) $admin['admin_id'], 'VERIFY_REPORT', "Verifikasi laporan {$rep['public_code']} ({$rep['item_name']}) -> $newStatus.", 'report', $rid);

        if (!empty($rep['user_id'])) {
            $msg = $decision === 'publish'
                ? "Laporan {$rep['item_name']} ({$rep['public_code']}) telah disetujui dan dipublikasikan."
                : "Laporan {$rep['item_name']} ({$rep['public_code']}) ditolak. Catatan: " . ($notes ?: 'Perlu kelengkapan data.');
            addNotification($pdo, (int) $rep['user_id'], $rid, $msg);
        }

        setFlash('success', "Keputusan verifikasi untuk {$rep['public_code']} berhasil disimpan.");
    }
    redirect('admin/verifikasi-laporan.php');
}

$pendingReports = $pdo->query("
    SELECT r.*, COALESCE(u.name, a.name, 'Petugas Pos') AS reporter_name, c.category_name
    FROM reports r
    LEFT JOIN users u ON u.user_id = r.user_id
    LEFT JOIN admins a ON a.admin_id = r.admin_id
    JOIN categories c ON c.category_id = r.category_id
    WHERE r.status IN ('pending', 'verified')
    ORDER BY r.created_at ASC
")->fetchAll();

$allReports = $pdo->query("
    SELECT r.*, COALESCE(u.name, a.name, 'Petugas Pos') AS reporter_name, c.category_name
    FROM reports r
    LEFT JOIN users u ON u.user_id = r.user_id
    LEFT JOIN admins a ON a.admin_id = r.admin_id
    JOIN categories c ON c.category_id = r.category_id
    ORDER BY r.report_id DESC
")->fetchAll();

$historyVerifications = $pdo->query("
    SELECT v.*, r.item_name, r.public_code, a.name AS admin_name
    FROM verifications v
    JOIN reports r ON r.report_id = v.report_id
    JOIN admins a ON a.admin_id = v.admin_id
    WHERE v.verification_type = 'report'
    ORDER BY v.verified_at DESC
    LIMIT 10
")->fetchAll();

$pageTitle = 'Verifikasi Laporan';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="mb-4 animate-fade-up">
  <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Verifikasi Laporan</h1>
  <div class="small text-muted">Tinjau laporan masuk sebelum dipublikasikan ke katalog mahasiswa.</div>
</div>

<div class="campus-card p-4 mb-4 animate-fade-up">
  <h2 class="font-serif-display h5 mb-3" style="color: var(--warna-ink);">Antrean Menunggu Verifikasi (<?= count($pendingReports) ?>)</h2>
  <?php if (empty($pendingReports)): ?>
    <p class="text-muted small mb-0">Semua laporan masuk sudah diverifikasi.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light small text-muted">
          <tr>
            <th>Kode</th>
            <th>Barang</th>
            <th>Jenis</th>
            <th>Pelapor</th>
            <th>Lokasi</th>
            <th>Status</th>
            <th>Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendingReports as $r): ?>
            <tr>
              <td class="fw-semibold"><?= e($r['public_code']) ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></div>
                <div class="small text-muted"><?= e($r['category_name']) ?></div>
              </td>
              <td><?= $r['report_type'] === 'lost' ? 'Hilang' : 'Ditemukan' ?></td>
              <td><?= e($r['reporter_name']) ?></td>
              <td><?= e($r['location']) ?></td>
              <td><?= renderStatusBadge($r['status']) ?></td>
              <td>
                <form method="post" class="d-flex gap-1 align-items-center flex-wrap">
                  <?= csrfField() ?>
                  <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                  <input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan..." style="max-width: 130px;">
                  <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Password admin *" style="max-width: 135px;" required>
                  <button type="submit" name="decision" value="publish" class="btn btn-campus-primary btn-sm">Setujui</button>
                  <button type="submit" name="decision" value="reject" class="btn btn-campus-danger btn-sm">Tolak</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="campus-card p-4 mb-4 animate-fade-up">
  <h2 class="font-serif-display h5 mb-3" style="color: var(--warna-ink);">Semua Laporan &amp; Ubah Status Verifikasi</h2>
  <div class="table-responsive">
    <table class="table align-middle mb-0 small">
      <thead class="table-light text-muted">
        <tr>
          <th>Kode</th>
          <th>Barang</th>
          <th>Jenis</th>
          <th>Status Saat Ini</th>
          <th>Ubah Verifikasi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($allReports as $ar): ?>
          <tr>
            <td class="fw-semibold"><?= e($ar['public_code']) ?></td>
            <td><?= e($ar['item_name']) ?></td>
            <td><?= $ar['report_type'] === 'lost' ? 'Hilang' : 'Ditemukan' ?></td>
            <td><?= renderStatusBadge($ar['status']) ?></td>
            <td>
              <form method="post" class="d-flex gap-1 align-items-center flex-wrap">
                <?= csrfField() ?>
                <input type="hidden" name="report_id" value="<?= (int) $ar['report_id'] ?>">
                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Alasan perubahan..." style="max-width: 140px;">
                <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Password admin *" style="max-width: 135px;" required>
                <button type="submit" name="decision" value="publish" class="btn btn-campus-primary btn-sm">Setujui / Publikasi</button>
                <button type="submit" name="decision" value="reject" class="btn btn-campus-danger btn-sm">Tolak</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="campus-card p-4 animate-fade-up">
  <h2 class="font-serif-display h5 mb-3" style="color: var(--warna-ink);">Riwayat Verifikasi Terbaru</h2>
  <div class="table-responsive">
    <table class="table align-middle mb-0 small">
      <thead class="table-light text-muted">
        <tr>
          <th>Kode</th>
          <th>Barang</th>
          <th>Keputusan</th>
          <th>Petugas</th>
          <th>Catatan</th>
          <th>Waktu</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($historyVerifications as $v): ?>
          <tr>
            <td class="fw-semibold"><?= e($v['public_code']) ?></td>
            <td><?= e($v['item_name']) ?></td>
            <td><?= renderStatusBadge($v['verification_status']) ?></td>
            <td><?= e($v['admin_name']) ?></td>
            <td><?= e($v['notes'] ?: '-') ?></td>
            <td><?= e(formatTanggal($v['verified_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
