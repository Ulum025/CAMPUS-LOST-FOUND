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
            $noteSuffix = $notes !== '' ? " Catatan: $notes" : '';
            addNotification($pdo, (int) $cl['user_id'], (int) $cl['report_id'], "Klaim Anda untuk {$cl['item_name']} ({$cl['public_code']}) DISETUJUI. Silakan ambil di $pickupLoc.$noteSuffix");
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
                  <?php if (!empty($proof['file']) || !empty($proof['note'])):
                    $hasProofPath = !empty($proof['path']);
                    $proofUrl = $hasProofPath ? url($proof['path']) : '';
                    $proofDisplayName = $proof['file'] ?: ($hasProofPath ? basename($proof['path']) : '');
                    $proofLabel = $proofDisplayName . (!empty($proof['size']) ? ' (' . $proof['size'] . ')' : '');
                  ?>
                    <div class="mt-2 p-2 px-3 rounded-3 bg-white border d-flex flex-wrap align-items-center justify-content-between gap-2">
                      <div class="min-w-0 flex-grow-1">
                        <div class="fw-bold small d-flex align-items-center gap-1" style="color: #173b63;">
                          <i class="bi bi-paperclip text-primary"></i>
                          <span>Bukti / Nota Pengaju</span>
                        </div>
                        <?php if ($proofLabel !== ''): ?>
                          <div class="small text-dark text-truncate"><?= e($proofLabel) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($proof['note'])): ?>
                          <div class="text-muted" style="font-size: 11.5px;">Catatan: <?= e($proof['note']) ?></div>
                        <?php endif; ?>
                      </div>
                      <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <?php if ($hasProofPath): ?>
                          <button type="button" class="btn btn-sm d-inline-flex align-items-center gap-1 rounded-3 px-2 py-1" style="border: 1px solid #2455A0; color: #2455A0; background: #fff; font-weight: 600; font-size: 12px;" data-open-proof="#proofPreviewModal<?= (int) $cl['claim_id'] ?>" data-parent-claim="#claimModal<?= (int) $cl['claim_id'] ?>">
                            <i class="bi bi-eye"></i>
                            <span>Lihat Bukti</span>
                          </button>
                          <a href="<?= e($proofUrl) ?>" download="<?= e($proofDisplayName) ?>" title="Unduh bukti" class="btn btn-sm d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 30px; background: #edf3fa; color: #173b63; border: 1px solid #d5e2f2;">
                            <i class="bi bi-download"></i>
                          </a>
                        <?php else: ?>
                          <button type="button" class="btn btn-sm d-inline-flex align-items-center gap-1 rounded-3 px-2 py-1" style="border: 1px solid #a9c1e5; color: #6c8ab5; background: #fff; font-weight: 600; font-size: 12px;" disabled title="File fisik belum tersedia (data contoh)">
                            <i class="bi bi-eye"></i>
                            <span>Lihat Bukti</span>
                          </button>
                          <button type="button" class="btn btn-sm d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 30px; background: #edf3fa; color: #7a8fa8; border: 1px solid #d5e2f2;" disabled title="File fisik belum tersedia (data contoh)">
                            <i class="bi bi-download"></i>
                          </button>
                        <?php endif; ?>
                      </div>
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
          <?php if (!in_array($cl['claim_status'], ['approved', 'returned'], true)): ?>
            <div class="modal-footer border-0 pt-0">
              <button type="submit" name="decision" value="reject" class="btn btn-campus-danger btn-sm">Tolak Klaim</button>
              <button type="submit" name="decision" value="approve" class="btn btn-campus-primary btn-sm">Setujui Klaim</button>
            </div>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <?php
  if (!empty($proof['path'])):
    $pUrl = url($proof['path']);
    $pName = $proof['file'] ?: basename($proof['path']);
    $pExt = strtolower(pathinfo($proof['path'], PATHINFO_EXTENSION));
  ?>
    <!-- Modal Pratinjau Bukti Kepemilikan (tutup dengan X untuk kembali ke modal klaim) -->
    <div class="modal fade" id="proofPreviewModal<?= (int) $cl['claim_id'] ?>" tabindex="-1" aria-hidden="true" data-return-claim="#claimModal<?= (int) $cl['claim_id'] ?>">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
          <div class="modal-accent-bar mt-2"></div>
          <div class="modal-header border-0 pb-2 justify-content-between align-items-start gap-2">
            <div>
              <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">BUKTI KEPEMILIKAN &middot; CLM-<?= str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT) ?></div>
              <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?> &mdash; <?= e($pName) ?></h5>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <a href="<?= e($pUrl) ?>" download="<?= e($pName) ?>" class="btn btn-campus-secondary btn-sm text-nowrap">
                <i class="bi bi-download me-1"></i>Unduh
              </a>
              <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
          </div>
          <div class="modal-body pt-0 pb-4">
            <div class="rounded-4 border overflow-hidden text-center p-2" style="background: var(--warna-mist); min-height: 240px;">
              <?php if ($pExt === 'pdf'): ?>
                <iframe src="<?= e($pUrl) ?>" title="Pratinjau bukti PDF" style="width: 100%; height: 480px; border: 0; border-radius: 10px;"></iframe>
              <?php else: ?>
                <img src="<?= e($pUrl) ?>" alt="Pratinjau bukti kepemilikan" class="img-fluid rounded-3" style="max-height: 480px; object-fit: contain;">
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-open-proof]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var parentSel = btn.getAttribute('data-parent-claim');
      var proofSel = btn.getAttribute('data-open-proof');
      var parentEl = document.querySelector(parentSel);
      var proofEl = document.querySelector(proofSel);
      if (!proofEl) return;
      var showProof = function () {
        bootstrap.Modal.getOrCreateInstance(proofEl).show();
      };
      if (parentEl && parentEl.classList.contains('show')) {
        parentEl.addEventListener('hidden.bs.modal', showProof, { once: true });
        bootstrap.Modal.getOrCreateInstance(parentEl).hide();
      } else {
        showProof();
      }
    });
  });

  document.querySelectorAll('[data-return-claim]').forEach(function (proofEl) {
    proofEl.addEventListener('hidden.bs.modal', function () {
      var claimSel = proofEl.getAttribute('data-return-claim');
      var claimEl = document.querySelector(claimSel);
      if (claimEl) {
        bootstrap.Modal.getOrCreateInstance(claimEl).show();
      }
    });
  });
});
</script>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
