<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_id'])) {
    verifyCsrfOrFail();
    $cid = (int) $_POST['claim_id'];
    $clStmt = $pdo->prepare('SELECT cl.*, r.item_name, r.public_code FROM claims cl JOIN reports r ON r.report_id = cl.report_id WHERE cl.claim_id = ? LIMIT 1');
    $clStmt->execute([$cid]);
    $cl = $clStmt->fetch();

    if ($cl) {
        $pdo->prepare("UPDATE claims SET claim_status = 'returned', returned_at = NOW() WHERE claim_id = ?")->execute([$cid]);
        $pdo->prepare("UPDATE reports SET status = 'returned' WHERE report_id = ?")->execute([$cl['report_id']]);
        logAdminActivity($pdo, (int) $admin['admin_id'], 'HANDOVER_ITEM', "Mencatat serah terima barang {$cl['public_code']} ({$cl['item_name']}) untuk klaim #$cid.", 'claim', $cid);
        addNotification($pdo, (int) $cl['user_id'], (int) $cl['report_id'], "Barang {$cl['item_name']} ({$cl['public_code']}) telah resmi diserahkan kepada Anda.");
        setFlash('success', "Serah terima barang {$cl['public_code']} berhasil dicatat.");
    }
    redirect('admin/pengembalian.php');
}

$returns = $pdo->query("
    SELECT cl.*, r.item_name, r.public_code, r.storage_location, u.name AS owner_name
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    JOIN users u ON u.user_id = cl.user_id
    WHERE cl.claim_status IN ('approved', 'returned')
    ORDER BY FIELD(cl.claim_status, 'approved', 'returned'), cl.pickup_at DESC
")->fetchAll();

$pageTitle = 'Pengembalian';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="mb-4 animate-fade-up">
  <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Pengembalian &amp; Serah Terima</h1>
  <div class="small text-muted">Catat penyerahan barang kepada pemilik yang klaimnya sudah disetujui.</div>
</div>

<div class="campus-card p-4 animate-fade-up">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light small text-muted">
        <tr>
          <th>Kode</th>
          <th>Barang</th>
          <th>Pemilik</th>
          <th>Jadwal &amp; Lokasi</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($returns as $ret): ?>
          <tr>
            <td class="fw-semibold"><?= e($ret['public_code']) ?></td>
            <td class="fw-semibold" style="color: var(--warna-ink);"><?= e($ret['item_name']) ?></td>
            <td><?= e($ret['owner_name']) ?></td>
            <td class="small">
              <div><?= e(formatTanggal($ret['pickup_at'])) ?></div>
              <div class="text-muted"><?= e($ret['pickup_location'] ?: $ret['storage_location']) ?></div>
            </td>
            <td><?= renderStatusBadge($ret['claim_status']) ?></td>
            <td>
              <?php if ($ret['claim_status'] === 'approved'): ?>
                <form method="post">
                  <?= csrfField() ?>
                  <input type="hidden" name="claim_id" value="<?= (int) $ret['claim_id'] ?>">
                  <button type="submit" class="btn btn-campus-primary btn-sm" onclick="return confirm('Konfirmasi serah terima barang ini kepada pemilik?')">
                    Catat Diserahkan
                  </button>
                </form>
              <?php else: ?>
                <span class="small text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Selesai (<?= e(formatTanggal($ret['returned_at'])) ?>)</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
