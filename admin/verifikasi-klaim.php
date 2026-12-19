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
    $reauthPw = $_POST['confirm_admin_password'] ?? '';

    if (!verifyAdminReauth($pdo, (int) $admin['admin_id'], $reauthPw)) {
        setFlash('danger', 'Verifikasi ulang password admin gagal. Keputusan klaim tidak disimpan.');
        logAdminActivity($pdo, (int) $admin['admin_id'], 'REAUTH_FAILED', "Gagal verifikasi ulang saat memproses klaim #$cid.", 'claim', $cid);
        redirect('admin/verifikasi-klaim.php');
    }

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

          <!-- Modal Periksa Klaim (sesuai Dialog 86:3766 & 86:3821) -->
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
                          <?php if (!empty($proof['file'])): ?>
                            <div class="mt-2 p-2 rounded bg-white border">
                              <i class="bi bi-file-earmark-text me-1 text-primary"></i>
                              <strong><?= e($proof['file']) ?></strong>
                              <?php if (!empty($proof['path'])): ?>
                                <a href="<?= e(url($proof['path'])) ?>" target="_blank" class="ms-2 small">Buka file</a>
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
                        <label class="form-label small fw-semibold">Catatan verifikasi (keputusan dapat diubah kapan saja)</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Catatan persetujuan atau alasan penolakan..."></textarea>
                      </div>
                      <div class="col-12">
                        <div class="p-2 rounded-3 bg-light border">
                          <label class="form-label small fw-bold text-danger mb-1"><i class="bi bi-key me-1"></i>Verifikasi Ulang Password Admin *</label>
                          <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Masukkan password Anda" required>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="decision" value="reject" class="btn btn-campus-danger btn-sm">Tolak Klaim</button>
                    <button type="submit" name="decision" value="approve" class="btn btn-campus-primary btn-sm">Setujui Klaim</button>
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
