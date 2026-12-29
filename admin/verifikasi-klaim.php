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
    if ($pickupLoc === '') {
        $pickupLoc = 'Pos Induk Lost & Found (Gedung Rektorat)';
    }

    $clStmt = $pdo->prepare('SELECT cl.*, r.item_name, r.public_code FROM claims cl JOIN reports r ON r.report_id = cl.report_id WHERE cl.claim_id = ? LIMIT 1');
    $clStmt->execute([$cid]);
    $cl = $clStmt->fetch();

    if (!$cl) {
        setFlash('danger', 'Data klaim tidak ditemukan.');
    } elseif ($cl['claim_status'] !== 'pending') {
        setFlash('warning', 'Klaim ini sudah diproses sebelumnya dan tidak dapat diubah ulang.');
    } elseif ($decision === 'reject' && $notes === '') {
        setFlash('danger', 'Alasan penolakan wajib diisi agar mahasiswa dapat memperbaiki pengajuannya.');
    } else {
        if ($decision === 'approve') {
            $otherActiveStmt = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE report_id = ? AND claim_id <> ? AND claim_status IN ('approved', 'returned')");
            $otherActiveStmt->execute([(int) $cl['report_id'], $cid]);
            if ((int) $otherActiveStmt->fetchColumn() > 0) {
                setFlash('warning', "Barang {$cl['public_code']} sudah memiliki klaim lain yang disetujui atau telah dikembalikan.");
                redirect('admin/verifikasi-klaim.php');
            }
            $pickupDt = $pickupAt !== '' ? date('Y-m-d H:i:s', strtotime($pickupAt)) : date('Y-m-d 10:00:00', strtotime('+1 day'));
            $pdo->prepare("UPDATE claims SET claim_status = 'approved', pickup_at = ?, pickup_location = ? WHERE claim_id = ?")
                ->execute([$pickupDt, $pickupLoc, $cid]);
            $pdo->prepare("UPDATE reports SET status = 'claim' WHERE report_id = ?")->execute([$cl['report_id']]);
            $pdo->prepare("INSERT INTO verifications (admin_id, report_id, claim_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, ?, 'claim', 'approved', ?, 'document')")
                ->execute([$admin['admin_id'], $cl['report_id'], $cid, $notes !== '' ? $notes : 'Bukti kepemilikan cocok.']);

            logAdminActivity($pdo, (int) $admin['admin_id'], 'APPROVE_CLAIM', "Menyetujui klaim #$cid untuk {$cl['public_code']} ({$cl['item_name']}).", 'claim', $cid);
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE admin_id = ? AND report_id = ?')->execute([(int) $admin['admin_id'], (int) $cl['report_id']]);
            $jadwalLabel = formatTanggal($pickupDt) . ', ' . date('H:i', strtotime($pickupDt)) . ' WIB';
            $noteSuffix = $notes !== '' ? " Catatan: $notes" : '';
            addNotification($pdo, (int) $cl['user_id'], (int) $cl['report_id'], "Klaim Anda untuk {$cl['item_name']} ({$cl['public_code']}) DISETUJUI. Jadwal pengambilan: $jadwalLabel di $pickupLoc.$noteSuffix");
            setFlash('success', 'Klaim disetujui. Jadwal pengambilan telah dikirim ke mahasiswa.');
        } else {
            $pdo->prepare("UPDATE claims SET claim_status = 'rejected' WHERE claim_id = ?")->execute([$cid]);
            $remStmt = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE report_id = ? AND claim_id <> ? AND claim_status IN ('pending', 'approved')");
            $remStmt->execute([(int) $cl['report_id'], $cid]);
            if ((int) $remStmt->fetchColumn() === 0) {
                $pdo->prepare("UPDATE reports SET status = 'published' WHERE report_id = ? AND status = 'claim'")->execute([$cl['report_id']]);
            }
            $pdo->prepare("INSERT INTO verifications (admin_id, report_id, claim_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, ?, 'claim', 'rejected', ?, 'document')")
                ->execute([$admin['admin_id'], $cl['report_id'], $cid, $notes]);

            logAdminActivity($pdo, (int) $admin['admin_id'], 'REJECT_CLAIM', "Menolak klaim #$cid untuk {$cl['public_code']} ({$cl['item_name']}) | Alasan: $notes", 'claim', $cid);
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE admin_id = ? AND report_id = ?')->execute([(int) $admin['admin_id'], (int) $cl['report_id']]);
            addNotification($pdo, (int) $cl['user_id'], (int) $cl['report_id'], "Klaim Anda untuk {$cl['item_name']} ({$cl['public_code']}) ditolak. Alasan: $notes. Silakan ajukan klaim ulang jika memiliki bukti pendukung tambahan.");
            setFlash('success', 'Klaim ditolak. Alasan telah dikirim ke mahasiswa.');
        }
    }
    redirect('admin/verifikasi-klaim.php');
}

$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$baseClaimSelect = "
    SELECT cl.*, r.item_name, r.public_code, r.private_details, r.storage_location,
           c.category_name, u.name AS claimant_name, u.email AS claimant_email,
           (SELECT rp.photo_url FROM report_photos rp WHERE rp.report_id = r.report_id ORDER BY rp.photo_id ASC LIMIT 1) AS thumb_url,
           (SELECT v.notes FROM verifications v WHERE v.claim_id = cl.claim_id AND v.verification_type = 'claim' ORDER BY v.verified_at DESC LIMIT 1) AS decision_notes,
           (SELECT v.verified_at FROM verifications v WHERE v.claim_id = cl.claim_id AND v.verification_type = 'claim' ORDER BY v.verified_at DESC LIMIT 1) AS verified_at,
           (SELECT a.name FROM verifications v JOIN admins a ON a.admin_id = v.admin_id WHERE v.claim_id = cl.claim_id AND v.verification_type = 'claim' ORDER BY v.verified_at DESC LIMIT 1) AS verified_by_name
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    JOIN categories c ON c.category_id = r.category_id
    JOIN users u ON u.user_id = cl.user_id
";

$pendingClaims = $pdo->query($baseClaimSelect . " WHERE cl.claim_status = 'pending' ORDER BY cl.created_at DESC, cl.claim_id DESC")->fetchAll();

$histSql = $baseClaimSelect . " WHERE cl.claim_status <> 'pending'";
$histParams = [];
if ($q !== '') {
    $histSql .= " AND (r.item_name LIKE ? OR r.public_code LIKE ? OR CONCAT('CLM-', LPAD(cl.claim_id, 4, '0')) LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $likeQ = "%$q%";
    $histParams[] = $likeQ;
    $histParams[] = $likeQ;
    $histParams[] = $likeQ;
    $histParams[] = $likeQ;
    $histParams[] = $likeQ;
}
if ($statusFilter !== '' && in_array($statusFilter, ['approved', 'rejected', 'returned'], true)) {
    $histSql .= ' AND cl.claim_status = ?';
    $histParams[] = $statusFilter;
}
$histSql .= ' ORDER BY cl.created_at DESC, cl.claim_id DESC';
$histStmt = $pdo->prepare($histSql);
$histStmt->execute($histParams);
$historyClaims = $histStmt->fetchAll();

$claims = array_merge($pendingClaims, $historyClaims);
$countKlaim = count($pendingClaims);

$pageTitle = 'Verifikasi Klaim';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<style>
  .verify-tabs { display: flex; flex-wrap: wrap; gap: 6px; border-bottom: 1px solid #dde6f2; margin-bottom: 20px; }
  .verify-tab-link {
    display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px;
    border-radius: 12px 12px 0 0; text-decoration: none; font-weight: 600; font-size: 14px;
    color: var(--warna-muted); background: #edf2f8; border: 1px solid transparent; border-bottom: 0;
    transition: all 0.2s ease;
  }
  .verify-tab-link.active {
    background: #fff; color: #203b60; border-color: #dde6f2;
    box-shadow: inset 0 3px 0 #203b60; margin-bottom: -1px; padding-bottom: 11px;
  }
  .verify-pill-count {
    font-size: 11.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px;
  }
</style>

<!-- Tab Navigasi Atas (seragam dengan Verifikasi Laporan) -->
<div class="verify-tabs animate-fade-up">
  <a href="<?= e(url('admin/verifikasi-klaim.php')) ?>" class="verify-tab-link active">
    <i class="bi bi-shield-check"></i>
    <span>Verifikasi Klaim</span>
    <span class="verify-pill-count bg-danger text-white"><?= $countKlaim ?></span>
  </a>
</div>

<!-- Antrean Klaim Baru -->
<div class="campus-card p-3 p-md-4 mb-4 animate-fade-up">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h1 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Antrean Klaim Menunggu Verifikasi</h1>
      <div class="small text-muted">Cocokkan bukti kepemilikan mahasiswa dengan ciri privat barang sebelum menyetujui pengambilan.</div>
    </div>
    <span class="verify-pill-count" style="background:#efe9ff; color:#5136A5;">Klaim: <?= $countKlaim ?></span>
  </div>
  <?php if (empty($pendingClaims)): ?>
    <div class="text-center py-4 text-muted small">
      <i class="bi bi-check2-circle fs-2 text-success d-block mb-1"></i>
      Tidak ada klaim baru yang menunggu pemeriksaan.
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light small text-muted">
          <tr>
            <th>Kode</th>
            <th>Barang</th>
            <th>Pengaju Klaim</th>
            <th>Merek / Warna</th>
            <th>Tanggal Diajukan</th>
            <th>Status</th>
            <th>Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendingClaims as $cl):
            $clCode = 'CLM-' . str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT);
          ?>
            <tr>
              <td class="fw-semibold text-nowrap"><?= e($clCode) ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?></div>
                <div class="small text-muted"><?= e($cl['public_code']) ?> &middot; <?= e($cl['category_name']) ?></div>
              </td>
              <td>
                <div class="fw-semibold"><?= e($cl['claimant_name']) ?></div>
                <div class="small text-muted"><?= e($cl['claimant_email']) ?></div>
              </td>
              <td class="small"><?= e(($cl['brand'] ?: '-') . ' / ' . ($cl['color'] ?: '-')) ?></td>
              <td class="small text-nowrap"><?= e(formatTanggal($cl['created_at'])) ?>, <?= e(date('H:i', strtotime((string) $cl['created_at']))) ?></td>
              <td><?= renderStatusBadge($cl['claim_status']) ?></td>
              <td>
                <div class="d-flex flex-wrap gap-1 align-items-center">
                  <button type="button" class="btn btn-campus-mist btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#claimModal<?= (int) $cl['claim_id'] ?>">
                    <i class="bi bi-eye me-1"></i>Lihat
                  </button>
                  <button type="button" class="btn btn-campus-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#approveClaimModal<?= (int) $cl['claim_id'] ?>">
                    <i class="bi bi-check-lg me-1"></i>Setujui
                  </button>
                  <button type="button" class="btn btn-sm text-nowrap" style="background:#fff; color:#A52828; border:1px solid #f1b7b7; font-weight:600; border-radius:9px;" data-open-reject-claim data-claim-id="<?= (int) $cl['claim_id'] ?>" data-label="<?= e($clCode . ' · ' . $cl['item_name']) ?>" data-parent="">
                    <i class="bi bi-x-lg me-1"></i>Tolak
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Riwayat Verifikasi Klaim (read-only) -->
<div class="campus-card p-3 p-md-4 animate-fade-up">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
      <h2 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Riwayat Verifikasi Klaim</h2>
      <div class="small text-muted">Seluruh pengajuan klaim yang sudah diproses (disetujui, ditolak, atau dikembalikan).</div>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
      <input type="text" name="q" class="form-control form-control-sm" style="width: auto; min-width: 230px;" placeholder="Cari barang, kode, atau pengaju..." value="<?= e($q) ?>">
      <select name="status" class="form-select form-select-sm" style="width: auto; min-width: 140px;">
        <option value="">Semua Status</option>
        <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Disetujui</option>
        <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
        <option value="returned" <?= $statusFilter === 'returned' ? 'selected' : '' ?>>Dikembalikan</option>
      </select>
      <button type="submit" class="btn btn-campus-primary btn-sm">Filter</button>
      <a href="<?= e(url('admin/verifikasi-klaim.php')) ?>" class="btn btn-campus-secondary btn-sm">Reset</a>
    </form>
  </div>
  <?php if (empty($historyClaims)): ?>
    <p class="text-muted small mb-0"><?= ($q !== '' || $statusFilter !== '') ? 'Belum ada riwayat klaim sesuai filter pencarian yang dipilih.' : 'Belum ada riwayat klaim yang diproses.' ?></p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light small text-muted">
          <tr>
            <th>Kode</th>
            <th>Barang</th>
            <th>Pengaju Klaim</th>
            <th>Catatan / Alasan</th>
            <th>Tanggal Diproses</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($historyClaims as $cl):
            $clCode = 'CLM-' . str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT);
            $processedAt = $cl['verified_at'] ?: $cl['created_at'];
          ?>
            <tr>
              <td class="fw-semibold text-nowrap"><?= e($clCode) ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?></div>
                <div class="small text-muted"><?= e($cl['public_code']) ?></div>
              </td>
              <td>
                <div class="fw-semibold"><?= e($cl['claimant_name']) ?></div>
                <div class="small text-muted"><?= e($cl['claimant_email']) ?></div>
              </td>
              <td class="small" style="max-width: 240px;"><?= !empty($cl['decision_notes']) ? e($cl['decision_notes']) : '<span class="text-muted">&ndash;</span>' ?></td>
              <td class="small text-nowrap">
                <div><?= e(formatTanggal($processedAt)) ?><?= $processedAt ? ', ' . e(date('H:i', strtotime((string) $processedAt))) : '' ?></div>
                <?php if (!empty($cl['verified_by_name'])): ?>
                  <div class="text-muted" style="font-size: 11px;">Oleh: <?= e($cl['verified_by_name']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= renderStatusBadge($cl['claim_status']) ?></td>
              <td>
                <button type="button" class="btn btn-campus-mist btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#claimModal<?= (int) $cl['claim_id'] ?>">
                  <i class="bi bi-eye me-1"></i>Detail
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php foreach ($claims as $cl):
  $proof = json_decode($cl['proof_of_ownership'] ?? '{}', true) ?: [];
  $isPending = $cl['claim_status'] === 'pending';
  $hasProofPath = !empty($proof['path']);
  $proofUrl = $hasProofPath ? url($proof['path']) : '';
  $proofDisplayName = $proof['file'] ?? ($hasProofPath ? basename($proof['path']) : '');
  $proofLabel = $proofDisplayName . (!empty($proof['size']) ? ' (' . $proof['size'] . ')' : '');
?>
  <!-- Modal Periksa / Detail Klaim (di luar tabel) -->
  <div class="modal fade" id="claimModal<?= (int) $cl['claim_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-0 justify-content-between align-items-start gap-2">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">CLM-<?= str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT) ?> &middot; BUKTI KEPEMILIKAN</div>
            <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="claim_id" value="<?= (int) $cl['claim_id'] ?>">
          <div class="modal-body <?= !$isPending ? 'pb-4' : '' ?>">
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100 small">
                  <div class="fw-bold mb-1" style="color: var(--warna-ink);">Keterangan Pengaju (<?= e($cl['claimant_name']) ?>)</div>
                  <p class="mb-2"><?= nl2br(e($cl['claim_description'])) ?></p>
                  <div><strong>Merek:</strong> <?= e($cl['brand'] ?: '-') ?> &middot; <strong>Warna:</strong> <?= e($cl['color'] ?: '-') ?></div>
                  <div><strong>No. Seri:</strong> <?= e($cl['serial_number'] ?: '-') ?></div>
                  <?php if ($proofDisplayName !== '' || !empty($proof['note'])): ?>
                    <div class="mt-2 p-2 px-3 rounded-3 bg-white border d-flex flex-wrap align-items-center justify-content-between gap-2">
                      <div class="flex-grow-1" style="min-width: 0;">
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
                <div class="p-3 rounded-3 mb-2 small" style="background: var(--warna-cream); border: 1px solid #f0e6c2;">
                  <div class="fw-bold mb-1" style="color: var(--warna-ink);">Ciri Khusus Privat (Data Petugas)</div>
                  <p class="mb-0"><?= nl2br(e($cl['private_details'] ?: 'Tidak ada catatan privat tambahan.')) ?></p>
                </div>
                <div class="row g-2 small">
                  <div class="col-6">
                    <div class="p-2 rounded-3 bg-light border text-center h-100">
                      <div class="fw-semibold mb-1" style="font-size: 11px;">Foto Barang</div>
                      <?php if (!empty($cl['thumb_url'])): ?>
                        <img src="<?= e(url($cl['thumb_url'])) ?>" alt="Foto barang" class="img-fluid rounded-2" style="max-height: 115px; object-fit: contain;">
                      <?php else: ?>
                        <div class="text-muted py-4" style="font-size: 11px;">Tidak ada foto</div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="col-6">
                    <div class="p-2 rounded-3 bg-light border text-center h-100">
                      <div class="fw-semibold mb-1" style="font-size: 11px;">Bukti Mahasiswa</div>
                      <?php if ($hasProofPath):
                        $inlineExt = strtolower(pathinfo($proof['path'], PATHINFO_EXTENSION));
                      ?>
                        <?php if ($inlineExt === 'pdf'): ?>
                          <button type="button" class="btn btn-sm btn-outline-primary my-3" data-open-proof="#proofPreviewModal<?= (int) $cl['claim_id'] ?>" data-parent-claim="#claimModal<?= (int) $cl['claim_id'] ?>"><i class="bi bi-file-earmark-pdf me-1"></i>Buka PDF</button>
                        <?php else: ?>
                          <img src="<?= e($proofUrl) ?>" alt="Bukti mahasiswa" class="img-fluid rounded-2" style="max-height: 115px; object-fit: contain; cursor: pointer;" data-open-proof="#proofPreviewModal<?= (int) $cl['claim_id'] ?>" data-parent-claim="#claimModal<?= (int) $cl['claim_id'] ?>" title="Klik untuk perbesar">
                        <?php endif; ?>
                      <?php else: ?>
                        <div class="text-muted py-4" style="font-size: 11px;">Tidak ada file bukti</div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <?php if ($isPending): ?>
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
                  <label class="form-label small fw-semibold">Catatan persetujuan (opsional)</label>
                  <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Catatan tambahan jika klaim disetujui..."></textarea>
                </div>
              </div>
            <?php else: ?>
              <?php if (!empty($cl['decision_notes'])): ?>
                <div class="p-2 px-3 rounded-3 bg-light border small mb-2">
                  <strong>Catatan / Alasan Keputusan:</strong> <?= nl2br(e($cl['decision_notes'])) ?>
                </div>
              <?php endif; ?>
              <?php if ($cl['claim_status'] === 'rejected'): ?>
                <div class="p-2 px-3 rounded-3 small" style="background:#FCE0E0; color:#A52828;">
                  <i class="bi bi-info-circle me-1"></i>Klaim yang sudah ditolak tidak dapat diubah ulang. Mahasiswa harus mengajukan klaim baru.
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
          <?php if ($isPending): ?>
            <div class="modal-footer border-0 pt-0">
              <button type="button" class="btn btn-campus-danger btn-sm" data-open-reject-claim data-claim-id="<?= (int) $cl['claim_id'] ?>" data-label="CLM-<?= str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT) ?> · <?= e($cl['item_name']) ?>" data-parent="#claimModal<?= (int) $cl['claim_id'] ?>">Tolak Klaim</button>
              <button type="submit" name="decision" value="approve" class="btn btn-campus-primary btn-sm">Setujui Klaim</button>
            </div>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <?php
  if ($hasProofPath):
    $pUrl = url($proof['path']);
    $pName = $proofDisplayName;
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

  <?php if ($isPending): ?>
    <!-- Modal Setujui Klaim Cepat (seragam dengan Verifikasi Laporan) -->
    <div class="modal fade" id="approveClaimModal<?= (int) $cl['claim_id'] ?>" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
          <div class="modal-accent-bar mt-2"></div>
          <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
            <div>
              <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">SETUJUI KLAIM &middot; CLM-<?= str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT) ?></div>
              <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?></h5>
            </div>
            <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="claim_id" value="<?= (int) $cl['claim_id'] ?>">
            <input type="hidden" name="decision" value="approve">
            <div class="modal-body pt-2 small">
              <p class="text-muted mb-3">Tentukan jadwal dan lokasi pengambilan di pos untuk <strong><?= e($cl['claimant_name']) ?></strong>.</p>
              <div class="mb-2">
                <label class="form-label fw-semibold">Jadwal pengambilan</label>
                <input type="datetime-local" name="pickup_at" class="form-control form-control-sm" value="<?= e($cl['pickup_at'] ? date('Y-m-d\TH:i', strtotime($cl['pickup_at'])) : date('Y-m-d\T10:00', strtotime('+1 day'))) ?>" required>
              </div>
              <div class="mb-2">
                <label class="form-label fw-semibold">Lokasi pengambilan</label>
                <input type="text" name="pickup_location" class="form-control form-control-sm" value="<?= e($cl['pickup_location'] ?: ($cl['storage_location'] ?: 'Pos Induk Lost & Found (Gedung Rektorat)')) ?>" required>
              </div>
              <div>
                <label class="form-label fw-semibold">Catatan petugas (opsional)</label>
                <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Contoh: Harap membawa KTM/KTP asli saat pengambilan di pos."></textarea>
              </div>
            </div>
            <div class="modal-footer border-0 pt-0">
              <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-campus-primary btn-sm px-3">Konfirmasi Setujui Klaim</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endforeach; ?>

<!-- Modal Tolak Verifikasi (Wajib Alasan) -->
<div class="modal fade" id="rejectClaimModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
      <div class="modal-accent-bar mt-2" style="background: #dc3545;"></div>
      <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
        <div>
          <h5 class="font-serif-display modal-title mb-1" style="color: var(--warna-ink);">Tolak Verifikasi</h5>
          <p class="small text-muted mb-0">Berikan alasan agar mahasiswa dapat memperbaiki pengajuannya.</p>
        </div>
        <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="decision" value="reject">
        <input type="hidden" name="claim_id" id="rejectClaimIdInput" value="">
        <div class="modal-body pt-2">
          <div class="small fw-semibold px-3 py-2 rounded-3 bg-light border mb-3" id="rejectClaimLabel" style="color: var(--warna-ink);">-</div>
          <label for="rejectClaimReason" class="form-label small fw-semibold d-flex align-items-center gap-2">
            <span>Alasan penolakan</span>
            <span class="badge rounded-pill" style="background:#FCE0E0; color:#A52828; font-size: 10.5px;">Wajib</span>
          </label>
          <textarea name="notes" id="rejectClaimReason" rows="3" class="form-control" placeholder="Contoh: Informasi lokasi kehilangan belum lengkap. Mohon cantumkan gedung dan area kejadian." required></textarea>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-campus-danger btn-sm px-3">Konfirmasi Penolakan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-open-proof]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var parentEl = document.querySelector(btn.getAttribute('data-parent-claim'));
      var proofEl = document.querySelector(btn.getAttribute('data-open-proof'));
      if (!proofEl) return;
      var showProof = function () { bootstrap.Modal.getOrCreateInstance(proofEl).show(); };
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
      var claimEl = document.querySelector(proofEl.getAttribute('data-return-claim'));
      if (claimEl) { bootstrap.Modal.getOrCreateInstance(claimEl).show(); }
    });
  });

  var rejModal = document.getElementById('rejectClaimModal');
  var rejId = document.getElementById('rejectClaimIdInput');
  var rejLabel = document.getElementById('rejectClaimLabel');
  var rejReason = document.getElementById('rejectClaimReason');

  document.querySelectorAll('[data-open-reject-claim]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var parentSelector = btn.getAttribute('data-parent');
      var parentEl = parentSelector ? document.querySelector(parentSelector) : null;
      rejId.value = btn.getAttribute('data-claim-id');
      rejLabel.textContent = btn.getAttribute('data-label') || '-';
      rejReason.value = '';
      var showReject = function () {
        bootstrap.Modal.getOrCreateInstance(rejModal).show();
        setTimeout(function () { rejReason.focus(); }, 250);
      };
      if (parentEl && parentEl.classList.contains('show')) {
        parentEl.addEventListener('hidden.bs.modal', showReject, { once: true });
        bootstrap.Modal.getOrCreateInstance(parentEl).hide();
      } else {
        showReject();
      }
    });
  });
});
</script>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
