<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_id'], $_POST['decision'])) {
    verifyCsrfOrFail();
    $cid = (int) $_POST['claim_id'];
    $decision = $_POST['decision']; // approve | reject
    $notes = trim($_POST['notes'] ?? '');
    $pickupAt = trim($_POST['pickup_at'] ?? '');
    $pickupLoc = trim($_POST['pickup_location'] ?? 'Pos Induk Lost & Found (Gedung Rektorat)');

    $clStmt = $pdo->prepare('SELECT cl.*, r.item_name, r.public_code FROM claims cl JOIN reports r ON r.report_id = cl.report_id WHERE cl.claim_id = ? LIMIT 1');
    $clStmt->execute([$cid]);
    $cl = $clStmt->fetch();

    if ($cl) {
        if ($decision === 'approve') {
            $pickupDt = $pickupAt !== '' ? date('Y-m-d H:i:s', strtotime($pickupAt)) : date('Y-m-d 10:00:00', strtotime('+1 day'));
            $pdo->prepare("UPDATE claims SET claim_status = 'approved', pickup_at = ?, pickup_location = ? WHERE claim_id = ?")
                ->execute([$pickupDt, $pickupLoc, $cid]);
            $pdo->prepare("UPDATE reports SET status = 'claim' WHERE report_id = ?")->execute([$cl['report_id']]);
            $pdo->prepare("INSERT INTO verifications (admin_id, report_id, claim_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, ?, 'claim', 'approved', ?, 'document')")
                ->execute([$admin['admin_id'], $cl['report_id'], $cid, $notes ?: 'Bukti kepemilikan cocok.']);

            logAdminActivity($pdo, (int) $admin['admin_id'], 'APPROVE_CLAIM', "Menyetujui klaim #$cid untuk {$cl['public_code']} ({$cl['item_name']}).", 'claim', $cid);
            addNotification($pdo, (int) $cl['user_id'], (int) $cl['report_id'], "Klaim Anda untuk {$cl['item_name']} ({$cl['public_code']}) DISETUJUI. Silakan ambil di $pickupLoc.");
        } else {
            $pdo->prepare("UPDATE claims SET claim_status = 'rejected' WHERE claim_id = ?")->execute([$cid]);
            $pdo->prepare("UPDATE reports SET status = 'published' WHERE report_id = ? AND status = 'claim'")->execute([$cl['report_id']]);
            $pdo->prepare("INSERT INTO verifications (admin_id, report_id, claim_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, ?, 'claim', 'rejected', ?, 'document')")
                ->execute([$admin['admin_id'], $cl['report_id'], $cid, $notes ?: 'Ciri-ciri barang tidak sesuai.']);

            logAdminActivity($pdo, (int) $admin['admin_id'], 'REJECT_CLAIM', "Menolak klaim #$cid untuk {$cl['public_code']} ({$cl['item_name']}).", 'claim', $cid);
            addNotification($pdo, (int) $cl['user_id'], (int) $cl['report_id'], "Klaim Anda untuk {$cl['item_name']} ({$cl['public_code']}) ditolak. Catatan: " . ($notes ?: 'Ciri tidak cocok.'));
        }
        setFlash('success', 'Keputusan verifikasi klaim berhasil disimpan.');
    }
    redirect('admin/verifikasi-klaim.php');
}

$claims = $pdo->query("
    SELECT cl.*, r.item_name, r.public_code, r.private_details, u.name AS claimant_name, u.email AS claimant_email
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    JOIN users u ON u.user_id = cl.user_id
    ORDER BY FIELD(cl.claim_status, 'pending', 'approved', 'returned', 'rejected'), cl.created_at DESC
")->fetchAll();

$pageTitle = 'Verifikasi Klaim';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="mb-4 animate-fade-up">
  <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Verifikasi Klaim</h1>
  <div class="small text-muted">Cocokkan bukti kepemilikan mahasiswa dengan ciri privat barang sebelum menyetujui pengambilan.</div>
</div>

<div class="campus-card p-4 animate-fade-up">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light small text-muted">
        <tr>
          <th>Barang</th>
          <th>Pengaju Klaim</th>
          <th>Merek / Warna</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($claims as $cl):
          $proof = json_decode($cl['proof_of_ownership'] ?? '{}', true) ?: [];
        ?>
          <tr>
            <td>
              <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?></div>
              <div class="small text-muted"><?= e($cl['public_code']) ?></div>
            </td>
            <td>
              <div class="fw-semibold"><?= e($cl['claimant_name']) ?></div>
              <div class="small text-muted"><?= e($cl['claimant_email']) ?></div>
            </td>
            <td class="small"><?= e(($cl['brand'] ?: '-') . ' / ' . ($cl['color'] ?: '-')) ?></td>
            <td class="small"><?= e(formatTanggal($cl['created_at'])) ?></td>
            <td><?= renderStatusBadge($cl['claim_status']) ?></td>
            <td>
              <button type="button" class="btn btn-campus-mist btn-sm" data-bs-toggle="modal" data-bs-target="#claimModal<?= (int) $cl['claim_id'] ?>">
                Periksa Klaim
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php foreach ($claims as $cl):
  $proof = json_decode($cl['proof_of_ownership'] ?? '{}', true) ?: [];
?>
  <!-- Modal Periksa Klaim (di luar tabel) -->
  <div class="modal fade" id="claimModal<?= (int) $cl['claim_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-0">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">CLM-<?= str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT) ?> &middot; BUKTI KEPEMILIKAN</div>
            <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="claim_id" value="<?= (int) $cl['claim_id'] ?>">
          <div class="modal-body">
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100 small">
                  <div class="fw-bold mb-1" style="color: var(--warna-ink);">Keterangan Pengaju (<?= e($cl['claimant_name']) ?>)</div>
                  <p class="mb-2"><?= nl2br(e($cl['claim_description'])) ?></p>
                  <div><strong>Merek:</strong> <?= e($cl['brand'] ?: '-') ?> &middot; <strong>Warna:</strong> <?= e($cl['color'] ?: '-') ?></div>
                  <div><strong>No. Seri:</strong> <?= e($cl['serial_number'] ?: '-') ?></div>
                  <?php if (!empty($proof['file']) || !empty($proof['note'])): ?>
                    <div class="mt-2 p-2 rounded bg-white border">
                      <div class="fw-semibold small mb-1" style="color: var(--warna-ink);">
                        <i class="bi bi-paperclip me-1 text-primary"></i>Bukti / Nota Pengaju
                      </div>
                      <?php if (!empty($proof['path'])):
                        $proofExt = strtolower(pathinfo($proof['path'], PATHINFO_EXTENSION));
                        $isProofImg = in_array($proofExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                      ?>
                        <?php if ($isProofImg): ?>
                          <a href="<?= e(url($proof['path'])) ?>" target="_blank" rel="noopener" class="d-block mb-1">
                            <img src="<?= e(url($proof['path'])) ?>" alt="Bukti klaim" class="img-fluid rounded border" style="max-height: 150px; object-fit: contain; background: #f8fafc;">
                          </a>
                        <?php endif; ?>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1">
                          <span class="small text-truncate"><?= e($proof['file'] ?: basename($proof['path'])) ?><?= !empty($proof['size']) ? ' (' . e($proof['size']) . ')' : '' ?></span>
                          <a href="<?= e(url($proof['path'])) ?>" target="_blank" rel="noopener" class="btn btn-campus-mist btn-sm py-0 px-2" style="font-size: 11.5px;">
                            <?= $isProofImg ? 'Buka penuh' : 'Buka PDF' ?>
                          </a>
                        </div>
                      <?php elseif (!empty($proof['file'])): ?>
                        <div class="small"><?= e($proof['file']) ?><?= !empty($proof['size']) ? ' (' . e($proof['size']) . ')' : '' ?></div>
                      <?php endif; ?>
                      <?php if (!empty($proof['note'])): ?>
                        <div class="small text-muted mt-1">Catatan: <?= e($proof['note']) ?></div>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 rounded-3 h-100 small" style="background: var(--warna-cream); border: 1px solid #f0e6c2;">
                  <div class="fw-bold mb-1" style="color: var(--warna-ink);">Ciri Khusus Privat (Data Petugas)</div>
                  <p class="mb-0"><?= nl2br(e($cl['private_details'] ?: 'Tidak ada catatan privat tambahan.')) ?></p>
                </div>
              </div>
            </div>

            <?php if (!in_array($cl['claim_status'], ['approved', 'returned'], true)): ?>
              <div class="row g-2">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Jadwal pengambilan (jika disetujui)</label>
                  <input type="datetime-local" name="pickup_at" class="form-control form-control-sm" value="<?= e($cl['pickup_at'] ? date('Y-m-d\TH:i', strtotime($cl['pickup_at'])) : date('Y-m-d\T10:00', strtotime('+1 day'))) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Lokasi pengambilan</label>
                  <input type="text" name="pickup_location" class="form-control form-control-sm" value="<?= e($cl['pickup_location'] ?: 'Pos Induk Lost & Found (Gedung Rektorat)') ?>">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Catatan verifikasi</label>
                  <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Catatan persetujuan atau alasan penolakan..."></textarea>
                </div>
              </div>
            <?php endif; ?>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            <?php if (!in_array($cl['claim_status'], ['approved', 'returned'], true)): ?>
              <button type="submit" name="decision" value="reject" class="btn btn-campus-danger btn-sm">Tolak Klaim</button>
              <button type="submit" name="decision" value="approve" class="btn btn-campus-primary btn-sm">Setujui Klaim</button>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
