<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

// Proses penyimpanan dokumentasi serah terima barang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_handover'], $_POST['claim_id'])) {
    verifyCsrfOrFail();
    $cid = (int) $_POST['claim_id'];
    $identityType = ($_POST['identity_type'] ?? '') === 'KTP' ? 'KTP' : 'KTM';
    $identityVerified = isset($_POST['identity_verified']) ? 1 : 0;
    $handoverDateRaw = trim($_POST['handover_date'] ?? '');
    $handoverDate = $handoverDateRaw !== '' ? date('Y-m-d H:i:s', strtotime($handoverDateRaw)) : date('Y-m-d H:i:s');
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    $clStmt = $pdo->prepare("
        SELECT cl.*, r.item_name, r.public_code, r.status AS report_status, u.name AS owner_name, u.nim
        FROM claims cl
        JOIN reports r ON r.report_id = cl.report_id
        JOIN users u ON u.user_id = cl.user_id
        WHERE cl.claim_id = ?
        LIMIT 1
    ");
    $clStmt->execute([$cid]);
    $cl = $clStmt->fetch();

    if (!$cl) {
        setFlash('danger', 'Data klaim tidak ditemukan.');
        redirect('admin/pengembalian.php');
    }

    if (!in_array($cl['claim_status'], ['approved', 'returned'], true)) {
        setFlash('warning', 'Klaim ini belum disetujui untuk serah terima.');
        redirect('admin/pengembalian.php');
    }

    // Cegah duplikasi jika dokumentasi serah terima sudah tercatat sebelumnya
    $dupHr = $pdo->prepare('SELECT id FROM handover_records WHERE claim_id = ? LIMIT 1');
    $dupHr->execute([$cid]);
    if ($dupHr->fetchColumn()) {
        setFlash('warning', 'Dokumentasi serah terima untuk klaim ini sudah pernah disimpan.');
        redirect('admin/pengembalian.php');
    }

    if ($identityVerified !== 1) {
        setFlash('danger', 'Pemeriksaan identitas asli (KTM/KTP) wajib dicentang sebelum serah terima.');
        redirect('admin/pengembalian.php');
    }

    // Validasi wajib unggah foto bukti serah terima
    $photoPath = null;
    if (!empty($_FILES['handover_photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['handover_photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $photoPath = handlePhotoUpload($_FILES['handover_photo'], 'handovers');
        }
    }

    if (!$photoPath) {
        setFlash('danger', 'Foto dokumentasi serah terima wajib diunggah (format JPG, JPEG, PNG, atau WEBP).');
        redirect('admin/pengembalian.php');
    }

    try {
        $pdo->beginTransaction();

        $ins = $pdo->prepare("
            INSERT INTO handover_records
                (item_id, claim_id, recipient_id, admin_id, identity_type, identity_verified, handover_date, handover_photo, admin_notes, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'returned')
        ");
        $ins->execute([
            (int) $cl['report_id'],
            $cid,
            (int) $cl['user_id'],
            (int) $admin['admin_id'],
            $identityType,
            $identityVerified,
            $handoverDate,
            $photoPath,
            $adminNotes !== '' ? $adminNotes : null,
        ]);
        $handoverId = (int) $pdo->lastInsertId();

        $pdo->prepare("UPDATE claims SET claim_status = 'returned', returned_at = COALESCE(returned_at, ?) WHERE claim_id = ?")
            ->execute([$handoverDate, $cid]);
        $pdo->prepare("UPDATE reports SET status = 'returned' WHERE report_id = ?")
            ->execute([(int) $cl['report_id']]);

        $pdo->commit();

        logAdminActivity(
            $pdo,
            (int) $admin['admin_id'],
            'HANDOVER_ITEM',
            "Menyerahkan barang {$cl['public_code']} ({$cl['item_name']}) kepada {$cl['owner_name']} (NIM: {$cl['nim']}) dengan bukti foto #$handoverId.",
            'handover',
            $handoverId
        );
        $wasAlreadyReturned = $cl['claim_status'] === 'returned';
        if (!$wasAlreadyReturned) {
            addNotification(
                $pdo,
                (int) $cl['user_id'],
                (int) $cl['report_id'],
                "Barang {$cl['item_name']} ({$cl['public_code']}) telah resmi diserahkan kepada Anda pada " . formatTanggal($handoverDate) . "."
            );
        }

        setFlash(
            'success',
            $wasAlreadyReturned
                ? "Foto dokumentasi serah terima {$cl['public_code']} berhasil ditambahkan ke Riwayat Pengembalian."
                : "Serah terima barang {$cl['public_code']} berhasil didokumentasikan dan status diubah menjadi Dikembalikan."
        );
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[Handover Error] ' . $e->getMessage());
        setFlash('danger', 'Gagal menyimpan laporan serah terima. Pastikan klaim belum pernah diproses.');
    }

    redirect('admin/pengembalian.php');
}

// Daftar klaim yang menunggu pengambilan (approved) dan yang sudah dikembalikan
$returns = $pdo->query("
    SELECT cl.*, r.item_name, r.public_code, r.storage_location, c.category_name,
           u.name AS owner_name, u.nim AS owner_nim,
           hr.id AS handover_id, hr.handover_photo, hr.handover_date
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    JOIN categories c ON c.category_id = r.category_id
    JOIN users u ON u.user_id = cl.user_id
    LEFT JOIN handover_records hr ON hr.claim_id = cl.claim_id
    WHERE cl.claim_status IN ('approved', 'returned')
    ORDER BY FIELD(cl.claim_status, 'approved', 'returned'), cl.pickup_at DESC
")->fetchAll();

$pageTitle = 'Pengembalian';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: #2F3185;">Pengembalian &amp; Serah Terima</h1>
    <div class="small text-muted">Verifikasi identitas asli (KTM/KTP) dan unggah foto dokumentasi sebelum menyerahkan barang.</div>
  </div>
  <a href="<?= e(url('admin/riwayat-pengembalian.php')) ?>" class="btn btn-campus-secondary btn-sm">
    <i class="bi bi-clock-history me-1"></i> Riwayat Pengembalian
  </a>
</div>

<div class="campus-card p-4 animate-fade-up">
  <?php if (empty($returns)): ?>
    <p class="text-muted small mb-0">Belum ada barang yang menunggu pengambilan atau dikembalikan.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light small text-muted">
          <tr>
            <th>Kode</th>
            <th>Barang</th>
            <th>Pemilik &amp; NIM</th>
            <th>Jadwal &amp; Lokasi</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($returns as $ret): ?>
            <tr>
              <td class="fw-semibold"><?= e($ret['public_code']) ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($ret['item_name']) ?></div>
                <div class="small text-muted"><?= e($ret['category_name']) ?></div>
              </td>
              <td>
                <div class="fw-semibold"><?= e($ret['owner_name']) ?></div>
                <div class="small text-muted"><?= e($ret['owner_nim'] ?: '-') ?></div>
              </td>
              <td class="small">
                <div><?= e(formatTanggal($ret['pickup_at'])) ?></div>
                <div class="text-muted"><?= e($ret['pickup_location'] ?: $ret['storage_location']) ?></div>
              </td>
              <td>
                <?php if ($ret['claim_status'] === 'approved'): ?>
                  <span class="badge-status" style="background:#FFBB0026; color:#805B00;">Menunggu Pengambilan</span>
                <?php else: ?>
                  <?= renderStatusBadge('returned') ?>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($ret['claim_status'] === 'approved'): ?>
                  <button type="button" class="btn btn-campus-primary btn-sm" style="background:#2F3185; border-color:#2F3185;" data-bs-toggle="modal" data-bs-target="#handoverModal<?= (int) $ret['claim_id'] ?>">
                    <i class="bi bi-camera me-1"></i> Proses Serah Terima
                  </button>
                <?php elseif (empty($ret['handover_id'])): ?>
                  <button type="button" class="btn btn-sm" style="background:#FFBB002E; color:#805B00; border:1px solid #FFBB0088; font-weight:600; border-radius:9px;" data-bs-toggle="modal" data-bs-target="#handoverModal<?= (int) $ret['claim_id'] ?>">
                    <i class="bi bi-camera me-1"></i> Upload Foto Bukti
                  </button>
                <?php else: ?>
                  <a href="<?= e(url('admin/riwayat-pengembalian.php?q=' . urlencode($ret['public_code']))) ?>" class="btn btn-sm" style="background:#1CBDB322; color:#126B65; font-weight:600; border-radius:9px;">
                    <i class="bi bi-check-circle me-1"></i> Lihat Bukti
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php foreach ($returns as $ret):
  if (!empty($ret['handover_id'])) continue;
  $cid = (int) $ret['claim_id'];
?>
  <!-- Modal Formulir Dokumentasi Serah Terima -->
  <div class="modal fade" id="handoverModal<?= $cid ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2" style="background: #2F3185;"></div>
        <div class="modal-header border-0 pb-1">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">DOKUMENTASI SERAH TERIMA &middot; <?= e($ret['public_code']) ?></div>
            <h5 class="font-serif-display modal-title mb-0" style="color: #2F3185;">Formulir Penyerahan Barang</h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form id="handoverForm<?= $cid ?>" method="post" enctype="multipart/form-data" onsubmit="return confirm('Konfirmasi serah terima barang <?= e(addslashes($ret['item_name'])) ?> kepada <?= e(addslashes($ret['owner_name'])) ?>? Status barang akan berubah menjadi Dikembalikan dan tidak dapat diklaim lagi.');">
          <?= csrfField() ?>
          <input type="hidden" name="confirm_handover" value="1">
          <input type="hidden" name="claim_id" value="<?= $cid ?>">
          <div class="modal-body pt-2">
            <!-- Data otomatis dari klaim -->
            <div class="row g-2 mb-3">
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Nama penerima barang</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($ret['owner_name']) ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">NIM mahasiswa</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($ret['owner_nim'] ?: '-') ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Admin bertugas</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($admin['name']) ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Nama barang</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($ret['item_name']) ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Kategori barang</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($ret['category_name']) ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Tanggal &amp; waktu serah terima</label>
                <input type="datetime-local" name="handover_date" class="form-control form-control-sm" value="<?= date('Y-m-d\TH:i') ?>" required>
              </div>
            </div>

            <!-- Pemeriksaan identitas & dokumentasi foto -->
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Jenis identitas yang diperiksa *</label>
                <select name="identity_type" class="form-select form-select-sm" required>
                  <option value="KTM">KTM (Kartu Tanda Mahasiswa)</option>
                  <option value="KTP">KTP (Kartu Tanda Penduduk)</option>
                </select>
                <div class="form-check mt-2 p-2 ps-4 rounded-3 border" style="background: #FFBB0018; border-color: #FFBB0066 !important;">
                  <input class="form-check-input" type="checkbox" name="identity_verified" id="idVerified<?= $cid ?>" value="1" required>
                  <label class="form-check-label small fw-semibold" for="idVerified<?= $cid ?>" style="color: #805B00;">
                    Identitas asli sesuai dengan data pengaju klaim
                  </label>
                </div>
                <div class="mt-3">
                  <label class="form-label small fw-semibold">Catatan tambahan admin (opsional)</label>
                  <textarea name="admin_notes" rows="2" class="form-control form-control-sm" placeholder="Contoh: Barang diterima dalam kondisi lengkap dan baik."></textarea>
                </div>
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold">Upload foto dokumentasi serah terima *</label>
                <input type="file" name="handover_photo" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" required onchange="previewHandoverFile(this, 'handoverPreview<?= $cid ?>')">
                <div class="rounded-3 border text-center p-2 d-flex align-items-center justify-content-center" style="background: var(--warna-mist); height: 150px;">
                  <img id="handoverPreview<?= $cid ?>" src="" alt="Preview foto serah terima" class="img-fluid rounded-2 d-none" style="max-height: 134px; object-fit: contain;">
                  <span id="handoverPreview<?= $cid ?>Text" class="small text-muted"><i class="bi bi-image fs-4 d-block mb-1"></i>Pratinjau foto akan muncul di sini</span>
                </div>
                <div class="text-muted mt-1" style="font-size: 11px;">Foto memperlihatkan penerima, barang, dan proses penyerahan.</div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-campus-primary btn-sm px-3" style="background:#1CBDB3; border-color:#1CBDB3; color:#0d4a46;">
              <i class="bi bi-check2-circle me-1"></i> Konfirmasi Serah Terima
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<script>
function previewHandoverFile(input, imgId) {
  const img = document.getElementById(imgId);
  const placeholder = document.getElementById(imgId + 'Text');
  if (!img || !input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = (e) => {
    img.src = e.target.result;
    img.classList.remove('d-none');
    if (placeholder) placeholder.classList.add('d-none');
  };
  reader.readAsDataURL(input.files[0]);
}
</script>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
