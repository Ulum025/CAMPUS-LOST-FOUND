<?php
require_once __DIR__ . '/config/app.php';
$rawReportId = (int) ($_GET['id'] ?? $_POST['report_id'] ?? 0);
$adminBack = $rawReportId > 0 ? 'detail-barang.php?id=' . $rawReportId : 'admin/index.php';
$user = requireStudent($adminBack, 'Fitur pengajuan klaim khusus akun Mahasiswa. Anda sedang masuk sebagai Admin.');
$pdo = getDbConnection();

$reportId = $rawReportId;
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

// Cegah pengajuan klaim ganda oleh mahasiswa yang sama selama masih pending atau approved
$activeClaimStmt = $pdo->prepare("SELECT claim_id, claim_status FROM claims WHERE report_id = ? AND user_id = ? AND claim_status IN ('pending', 'approved') LIMIT 1");
$activeClaimStmt->execute([$reportId, $user['user_id']]);
$existingActiveClaim = $activeClaimStmt->fetch();
if ($existingActiveClaim) {
    $msg = $existingActiveClaim['claim_status'] === 'approved'
        ? 'Klaim Anda untuk barang ini sudah disetujui. Silakan cek Jadwal Pengambilan.'
        : 'Anda sudah memiliki pengajuan klaim yang sedang diverifikasi untuk barang ini.';
    setFlash('warning', $msg);
    redirect($existingActiveClaim['claim_status'] === 'approved' ? 'jadwal-pengambilan.php' : 'aktivitas.php');
}

$errors = [];
$claimSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $desc = trim($_POST['claim_description'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $serial = trim($_POST['serial_number'] ?? '');
    $proofNote = trim($_POST['proof_note'] ?? '');

    if ($brand === '') {
        $errors[] = 'Merek (Brand) wajib diisi.';
    }
    if ($color === '') {
        $errors[] = 'Warna dominan wajib diisi.';
    }
    if ($desc === '') {
        $errors[] = 'Penjelasan ciri khusus kepemilikan wajib diisi.';
    }
    if ($proofNote === '') {
        $errors[] = 'Catatan bukti pendukung wajib diisi.';
    }

    $uploadedFile = null;
    $uploadError = $_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE;
    if (empty($_FILES['proof_file']['name']) || $uploadError === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'File keterangan bukti kepemilikan wajib diunggah (JPG, PNG, WEBP, atau PDF maks. 5 MB).';
    } elseif ($uploadError !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengunggah file bukti kepemilikan. Silakan coba lagi.';
    } else {
        $ext = strtolower(pathinfo($_FILES['proof_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        $fileSize = (int) ($_FILES['proof_file']['size'] ?? 0);

        if (!in_array($ext, $allowed, true)) {
            $errors[] = 'Format file bukti tidak didukung. Gunakan JPG, JPEG, PNG, WEBP, atau PDF.';
        } elseif ($fileSize > 5 * 1024 * 1024) {
            $errors[] = 'Ukuran file bukti maksimal 5 MB.';
        }
    }

    if (empty($errors)) {
        $uploadedFile = handlePhotoUpload($_FILES['proof_file'], 'claims');
        if (!$uploadedFile) {
            $errors[] = 'File bukti gagal disimpan di server. Silakan coba lagi.';
        }
    }

    if (empty($errors)) {
        try {
            $origName = basename($_FILES['proof_file']['name']);
            $sizeLabel = round(((int) $_FILES['proof_file']['size']) / 1024) . ' KB';
            $proofJson = json_encode([
                'file' => $origName,
                'path' => $uploadedFile,
                'size' => $sizeLabel,
                'note' => $proofNote,
            ], JSON_UNESCAPED_UNICODE);

            $pdo->beginTransaction();
            $ins = $pdo->prepare("
                INSERT INTO claims (report_id, user_id, claim_description, brand, color, serial_number, proof_of_ownership, claim_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $ins->execute([
                $reportId,
                (int) $user['user_id'],
                $desc,
                $brand,
                $color,
                $serial !== '' ? $serial : null,
                $proofJson,
            ]);

            // Tandai laporan sedang dalam proses klaim jika masih published
            $pdo->prepare("UPDATE reports SET status = 'claim' WHERE report_id = ? AND status = 'published'")->execute([$reportId]);
            $pdo->commit();

            addNotification($pdo, (int) $user['user_id'], $reportId, "Pengajuan klaim untuk {$item['item_name']} ({$item['public_code']}) telah dikirim.");
            notifyAllAdmins($pdo, $reportId, "Klaim baru masuk dari {$user['name']} untuk {$item['item_name']} ({$item['public_code']}).");

            $claimSuccess = true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($uploadedFile) {
                @unlink(__DIR__ . '/' . $uploadedFile);
            }
            error_log('[Claim Submit Error] ' . $e->getMessage());
            $errors[] = 'Terjadi kendala saat menyimpan pengajuan klaim. Silakan coba beberapa saat lagi.';
        }
    }
}

$pageTitle = 'Ajukan Klaim';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <?php if ($claimSuccess): ?>
    <!-- Klaim terkirim -->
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
    <!-- Form Ajukan Klaim -->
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
          <p class="small text-muted mb-4">Lengkapi seluruh kolom bertanda bintang (*) dan unggah bukti kepemilikan untuk diverifikasi petugas.</p>

          <form id="claimForm" method="post" action="<?= e(url('ajukan-klaim.php')) ?>" enctype="multipart/form-data" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="report_id" value="<?= (int) $reportId ?>">
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="claimBrand">Merek (Brand) <span class="text-danger">*</span></label>
                <input type="text" name="brand" id="claimBrand" class="form-control" placeholder="Contoh: Eiger / SoundCore" value="<?= e($_POST['brand'] ?? '') ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="claimColor">Warna dominan <span class="text-danger">*</span></label>
                <input type="text" name="color" id="claimColor" class="form-control" placeholder="Contoh: Hitam / Biru" value="<?= e($_POST['color'] ?? '') ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="claimSerial">Nomor seri (jika ada)</label>
                <input type="text" name="serial_number" id="claimSerial" class="form-control" placeholder="Opsional" value="<?= e($_POST['serial_number'] ?? '') ?>">
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold" for="claimDesc">Penjelasan ciri khusus kepemilikan <span class="text-danger">*</span></label>
                <textarea name="claim_description" id="claimDesc" rows="3" class="form-control" placeholder="Sebutkan isi di dalam barang, goresan unik, atau ciri khusus yang hanya diketahui pemilik..." required><?= e($_POST['claim_description'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold d-flex align-items-center gap-2" for="proofFileInput">
                  <span>Upload keterangan bukti kepemilikan <span class="text-danger">*</span></span>
                  <span class="badge rounded-pill" style="background:#FCE0E0; color:#A52828; font-size: 10.5px;">Wajib</span>
                </label>
                <input type="file" name="proof_file" id="proofFileInput" class="d-none" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                <div id="proofPreviewBox" class="upload-dropzone text-center p-4 d-flex flex-column align-items-center justify-content-center" style="min-height: 140px;" role="button" tabindex="0" data-dropzone="proofFileInput" title="Klik atau tarik file bukti ke sini">
                  <img data-dropzone-img src="" alt="Pratinjau bukti/nota" class="img-fluid rounded-2 d-none" style="max-height: 160px; object-fit: contain;">
                  <div data-dropzone-placeholder class="small text-muted">
                    <i class="bi bi-cloud-arrow-up fs-2 d-block mb-1 text-primary"></i>
                    <span class="fw-semibold d-block" style="color: var(--warna-ink);">Klik atau tarik file ke sini</span>
                    <span class="d-block mt-1">Klik lagi untuk mengganti file yang sudah dipilih</span>
                  </div>
                </div>
                <div class="small text-muted mt-2">
                  <i class="bi bi-paperclip me-1"></i>Bukti pendukung kepemilikan barang (nota pembelian, foto barang, atau KTM) &middot; JPG, PNG, WEBP, PDF maks. 5 MB.
                </div>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold" for="claimProofNote">Catatan bukti pendukung <span class="text-danger">*</span></label>
                <input type="text" name="proof_note" id="claimProofNote" class="form-control" placeholder="Contoh: Nota pembelian / foto lama barang" value="<?= e($_POST['proof_note'] ?? '') ?>" required>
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

    <!-- Modal Pop-Up Validasi Wajib Klaim -->
    <div class="modal fade" id="claimValidationModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
          <div class="modal-accent-bar mt-2" style="background: #dc3545;"></div>
          <div class="modal-header border-0 pb-0 justify-content-end">
            <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body text-center pt-0 px-4 pb-4">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; background: #FCE0E0; color: #A52828;">
              <i class="bi bi-x-lg fs-2"></i>
            </div>
            <h5 class="font-serif-display mb-1" style="color: var(--warna-ink);">Data Wajib Belum Lengkap</h5>
            <p class="small text-muted mb-3">Pengajuan klaim belum bisa dikirim. Mohon lengkapi bagian berikut:</p>
            <ul id="claimErrorList" class="text-start small rounded-3 p-3 ps-4 mb-4" style="background: #fff5f5; border: 1px solid #f5c2c7; color: #842029;">
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
            <button type="button" class="btn btn-campus-danger px-4" data-bs-dismiss="modal">Oke, Lengkapi</button>
          </div>
        </div>
      </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
      var form = document.getElementById('claimForm');
      var modalEl = document.getElementById('claimValidationModal');
      var errorList = document.getElementById('claimErrorList');
      var proofInput = document.getElementById('proofFileInput');
      var proofBox = document.getElementById('proofPreviewBox');

      function showErrorPopup(messages) {
        errorList.innerHTML = '';
        messages.forEach(function (msg) {
          var li = document.createElement('li');
          li.textContent = msg;
          errorList.appendChild(li);
        });
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }

      function clearInvalidStyles() {
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
        proofBox.style.borderColor = '';
        proofBox.style.background = '';
      }

      proofInput.addEventListener('change', function () {
        if (proofInput.files && proofInput.files.length) {
          proofBox.style.borderColor = '';
          proofBox.style.background = '';
        }
      });

      form.addEventListener('submit', function (e) {
        clearInvalidStyles();
        var missing = [];

        var brand = document.getElementById('claimBrand');
        var color = document.getElementById('claimColor');
        var desc = document.getElementById('claimDesc');
        var note = document.getElementById('claimProofNote');

        if (!brand.value.trim()) {
          missing.push('Merek (Brand) wajib diisi.');
          brand.classList.add('is-invalid');
        }
        if (!color.value.trim()) {
          missing.push('Warna dominan wajib diisi.');
          color.classList.add('is-invalid');
        }
        if (!desc.value.trim()) {
          missing.push('Penjelasan ciri khusus kepemilikan wajib diisi.');
          desc.classList.add('is-invalid');
        }
        if (!proofInput.files || proofInput.files.length === 0) {
          missing.push('File keterangan bukti kepemilikan wajib diunggah (JPG, PNG, WEBP, atau PDF maks. 5 MB).');
          proofBox.style.borderColor = '#dc3545';
          proofBox.style.background = '#fff5f5';
        } else {
          var file = proofInput.files[0];
          var ext = (file.name.split('.').pop() || '').toLowerCase();
          if (['jpg', 'jpeg', 'png', 'webp', 'pdf'].indexOf(ext) === -1) {
            missing.push('Format file bukti tidak didukung. Gunakan JPG, PNG, WEBP, atau PDF.');
            proofBox.style.borderColor = '#dc3545';
            proofBox.style.background = '#fff5f5';
          } else if (file.size > 5 * 1024 * 1024) {
            missing.push('Ukuran file bukti maksimal 5 MB.');
            proofBox.style.borderColor = '#dc3545';
            proofBox.style.background = '#fff5f5';
          }
        }
        if (!note.value.trim()) {
          missing.push('Catatan bukti pendukung wajib diisi.');
          note.classList.add('is-invalid');
        }

        if (missing.length > 0) {
          e.preventDefault();
          showErrorPopup(missing);
        }
      });

      <?php if (!empty($errors)): ?>
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      <?php endif; ?>
    });
    </script>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
