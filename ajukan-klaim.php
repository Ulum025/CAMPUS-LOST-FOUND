<?php
require_once __DIR__ . '/config/app.php';
$user = requireLogin();
$pdo = getDbConnection();

$reportId = (int) ($_GET['id'] ?? $_POST['report_id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT r.*, c.category_name,
           (SELECT rp.photo_url FROM report_photos rp WHERE rp.report_id = r.report_id ORDER BY rp.photo_id ASC LIMIT 1) AS thumb_url
    FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    WHERE r.report_id = ? AND r.report_type = 'found'
    LIMIT 1
");
$stmt->execute([$reportId]);
$item = $stmt->fetch();

if (!$item) {
    setFlash('warning', 'Barang temuan tidak ditemukan.');
    redirect('katalog.php');
}

if (in_array($item['status'], ['returned', 'closed'], true)) {
    setFlash('warning', 'Barang ini sudah dikembalikan kepada pemiliknya dan tidak dapat diklaim kembali.');
    redirect('detail-barang.php?id=' . $reportId);
}

$error = '';
$claimSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $desc = trim($_POST['claim_description'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $serial = trim($_POST['serial_number'] ?? '');
    $proofNote = trim($_POST['proof_note'] ?? '');

    if ($desc === '') {
        $error = 'Mohon jelaskan ciri-ciri kepemilikan barang Anda.';
    } else {
        $uploadedFile = null;
        $uploadError = $_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!empty($_FILES['proof_file']['name']) && $uploadError !== UPLOAD_ERR_NO_FILE) {
            $ext = strtolower(pathinfo($_FILES['proof_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            $fileSize = (int) ($_FILES['proof_file']['size'] ?? 0);

            if ($uploadError !== UPLOAD_ERR_OK) {
                $error = 'Gagal mengunggah file bukti/nota. Silakan coba lagi.';
            } elseif (!in_array($ext, $allowed, true)) {
                $error = 'Format file bukti tidak didukung. Gunakan JPG, JPEG, PNG, WEBP, atau PDF.';
            } elseif ($fileSize > 5 * 1024 * 1024) {
                $error = 'Ukuran file bukti maksimal 5 MB.';
            } else {
                $uploadedFile = handlePhotoUpload($_FILES['proof_file'], 'claims');
                if (!$uploadedFile) {
                    $error = 'File bukti gagal disimpan di server. Silakan coba lagi.';
                }
            }
        }

        if ($error === '') {
            $origName = $uploadedFile ? basename($_FILES['proof_file']['name']) : null;
            $sizeLabel = $uploadedFile ? round(((int) $_FILES['proof_file']['size']) / 1024) . ' KB' : null;
            $proofJson = json_encode([
                'file' => $origName,
                'path' => $uploadedFile,
                'size' => $sizeLabel,
                'note' => $proofNote,
            ], JSON_UNESCAPED_UNICODE);

            $ins = $pdo->prepare("
                INSERT INTO claims (report_id, user_id, claim_description, brand, color, serial_number, proof_of_ownership, claim_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $ins->execute([
                $reportId,
                $user['user_id'],
                $desc,
                $brand !== '' ? $brand : null,
                $color !== '' ? $color : null,
                $serial !== '' ? $serial : null,
                $proofJson,
            ]);

            // Tandai laporan sedang dalam proses klaim jika masih published
            $pdo->prepare("UPDATE reports SET status = 'claim' WHERE report_id = ? AND status = 'published'")->execute([$reportId]);

            addNotification($pdo, (int) $user['user_id'], $reportId, "Pengajuan klaim untuk {$item['item_name']} ({$item['public_code']}) telah dikirim.");
            notifyAllAdmins($pdo, $reportId, "Klaim baru masuk dari {$user['name']} untuk {$item['item_name']} ({$item['public_code']}).");

            $claimSuccess = true;
        }
    }
}

$pageTitle = 'Ajukan Klaim';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <?php if ($claimSuccess): ?>
    <!-- 11 · Klaim terkirim -->
    <div class="row justify-content-center animate-fade-up">
      <div class="col-lg-7">
        <div class="campus-card p-5 text-center">
          <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px;">
            <i class="bi bi-patch-check-fill fs-1"></i>
          </div>
          <div class="small fw-bold text-uppercase text-muted mb-1">KLAIM TERKIRIM</div>
          <h1 class="font-serif-display h2 mb-2" style="color: var(--warna-ink);">Pengajuan Klaim Sedang Diverifikasi</h1>
          <p class="text-muted mb-4">
            Klaim Anda untuk <strong><?= e($item['item_name']) ?></strong> (<?= e($item['public_code']) ?>) telah diterima. Pantau persetujuan dan jadwal pengambilan melalui menu Aktivitas saya.
          </p>
          <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="<?= e(url('aktivitas.php')) ?>" class="btn btn-campus-primary">Lihat Aktivitas Saya</a>
            <a href="<?= e(url('jadwal-pengambilan.php')) ?>" class="btn btn-campus-secondary">Jadwal Pengambilan</a>
          </div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <!-- 10 · Ajukan klaim -->
    <div class="mb-3">
      <a href="<?= e(url('detail-barang.php?id=' . $reportId)) ?>" class="btn btn-campus-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Barang
      </a>
    </div>

    <div class="row g-4 animate-fade-up">
      <div class="col-lg-4">
        <div class="campus-card p-3">
          <div class="item-thumb-wrap mb-3">
            <img src="<?= e(url($item['thumb_url'] ?: 'assets/images/imgFotoDompetHitam.png')) ?>" alt="<?= e($item['item_name']) ?>">
          </div>
          <div class="small text-muted mb-1"><?= e($item['public_code']) ?> &middot; <?= e($item['category_name']) ?></div>
          <h3 class="font-serif-display h4 mb-1" style="color: var(--warna-ink);"><?= e($item['item_name']) ?></h3>
          <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($item['location']) ?></div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="campus-card p-4 p-md-5">
          <h1 class="font-serif-display h3 mb-1" style="color: var(--warna-ink);">Ajukan klaim kepemilikan</h1>
          <p class="small text-muted mb-4">Berikan ciri spesifik barang dan bukti pendukung untuk diverifikasi oleh petugas.</p>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small rounded-3"><?= e($error) ?></div>
          <?php endif; ?>

          <form method="post" action="<?= e(url('ajukan-klaim.php')) ?>" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="report_id" value="<?= (int) $reportId ?>">
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Merek (Brand)</label>
                <input type="text" name="brand" class="form-control" placeholder="Contoh: Eiger / SoundCore">
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Warna dominan</label>
                <input type="text" name="color" class="form-control" placeholder="Contoh: Hitam / Biru">
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Nomor seri (jika ada)</label>
                <input type="text" name="serial_number" class="form-control" placeholder="Opsional">
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Penjelasan ciri khusus kepemilikan *</label>
                <textarea name="claim_description" rows="3" class="form-control" placeholder="Sebutkan isi di dalam barang, goresan unik, atau ciri khusus yang hanya diketahui pemilik..." required></textarea>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Unggah file bukti / nota kepemilikan (JPG, PNG, WEBP, atau PDF &middot; maks. 5 MB)</label>
                <div class="p-3 rounded-3 border bg-light">
                  <div class="row g-3 align-items-center">
                    <div class="col-md-7">
                      <input type="file" name="proof_file" id="proofFileInput" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" onchange="previewClaimProof(this)">
                      <div class="small text-muted mt-1">
                        <i class="bi bi-paperclip me-1"></i>Lampirkan nota pembelian, foto barang saat masih dimiliki, atau foto KTM/identitas pendukung.
                      </div>
                    </div>
                    <div class="col-md-5">
                      <div id="proofPreviewBox" class="rounded-3 border bg-white text-center p-2 d-flex align-items-center justify-content-center" style="min-height: 110px;">
                        <img id="proofPreviewImg" src="" alt="Pratinjau bukti/nota" class="img-fluid rounded-2 d-none" style="max-height: 100px; object-fit: contain;">
                        <div id="proofPreviewMeta" class="small text-muted">
                          <i class="bi bi-file-earmark-arrow-up fs-4 d-block mb-1"></i>
                          Belum ada file dipilih
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Catatan bukti pendukung</label>
                <input type="text" name="proof_note" class="form-control" placeholder="Contoh: Nota pembelian / foto lama barang" value="<?= e($_POST['proof_note'] ?? '') ?>">
              </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
              <a href="<?= e(url('detail-barang.php?id=' . $reportId)) ?>" class="btn btn-campus-secondary">Batal</a>
              <button type="submit" class="btn btn-campus-primary px-4">
                <i class="bi bi-check2-circle me-1"></i> Kirim Pengajuan Klaim
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</section>

<script>
function previewClaimProof(input) {
  const img = document.getElementById('proofPreviewImg');
  const meta = document.getElementById('proofPreviewMeta');
  if (!img || !meta) return;

  const file = input.files && input.files[0];
  if (!file) {
    img.src = '';
    img.classList.add('d-none');
    meta.classList.remove('d-none');
    meta.innerHTML = '<i class="bi bi-file-earmark-arrow-up fs-4 d-block mb-1"></i>Belum ada file dipilih';
    return;
  }

  const sizeKb = Math.max(1, Math.round(file.size / 1024));
  if (file.type.startsWith('image/')) {
    const reader = new FileReader();
    reader.onload = (e) => {
      img.src = e.target.result;
      img.classList.remove('d-none');
      meta.classList.add('d-none');
    };
    reader.readAsDataURL(file);
  } else {
    img.src = '';
    img.classList.add('d-none');
    meta.classList.remove('d-none');
    const safeName = file.name.replace(/[<>&"]/g, '');
    meta.innerHTML = '<i class="bi bi-file-earmark-pdf-fill text-danger fs-3 d-block mb-1"></i><strong>' + safeName + '</strong><br><span>' + sizeKb + ' KB</span>';
  }
}
</script>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
