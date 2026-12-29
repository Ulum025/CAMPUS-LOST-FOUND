<?php
require_once __DIR__ . '/config/app.php';
$user = requireStudent('admin/index.php', 'Fitur laporan kehilangan mahasiswa khusus akun Mahasiswa. Anda sedang masuk sebagai Admin.');
$pdo = getDbConnection();

$categories = $pdo->query('SELECT * FROM categories ORDER BY category_name ASC')->fetchAll();
$error = '';
$submittedReport = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $itemName = trim($_POST['item_name'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $campus = trim($_POST['campus'] ?? '');
    $building = trim($_POST['building'] ?? '');
    $locationDetail = trim($_POST['location_detail'] ?? '');
    $location = buildLocationString($campus, $building, $locationDetail);
    $reportDate = trim($_POST['report_date'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $privateDetails = trim($_POST['private_details'] ?? '');

    $errors = [];
    if ($itemName === '') $errors[] = 'Nama barang wajib diisi.';
    if ($categoryId <= 0) $errors[] = 'Kategori wajib dipilih.';
    if ($campus === '' || $building === '' || $locationDetail === '') $errors[] = 'Kampus, gedung, dan detail lokasi wajib diisi.';
    if ($reportDate === '' || strtotime($reportDate) === false) $errors[] = 'Tanggal dan waktu kehilangan wajib diisi.';
    if ($description === '') $errors[] = 'Deskripsi umum barang wajib diisi.';
    if ($privateDetails === '') $errors[] = 'Ciri khusus / detail privat wajib diisi.';

    $photoErr = $_FILES['item_photo']['error'] ?? UPLOAD_ERR_NO_FILE;
    if (empty($_FILES['item_photo']['name']) || $photoErr === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Foto barang hilang wajib diunggah (JPG, PNG, atau WEBP maks. 5 MB).';
    } elseif ($photoErr !== UPLOAD_ERR_OK) {
        $errors[] = 'Foto barang gagal diunggah. Pastikan ukuran file sesuai batas server (maks. 5 MB).';
    } else {
        $ext = strtolower(pathinfo($_FILES['item_photo']['name'], PATHINFO_EXTENSION));
        $fSize = (int) ($_FILES['item_photo']['size'] ?? 0);
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $errors[] = 'Format foto barang wajib JPG, JPEG, PNG, atau WEBP.';
        } elseif ($fSize <= 0 || $fSize > 5 * 1024 * 1024) {
            $errors[] = 'Ukuran foto barang maksimal 5 MB.';
        }
    }

    if (!empty($errors)) {
        $error = implode(' ', $errors);
    } else {
        $uploadedPhoto = handlePhotoUpload($_FILES['item_photo'], 'reports');
        if (!$uploadedPhoto) {
            $error = 'Foto barang gagal disimpan di server. Silakan coba lagi.';
        } else {
            $publicCode = generatePublicCode($pdo, 'lost');
            $dateTime = date('Y-m-d H:i:s', strtotime($reportDate));

            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("
                    INSERT INTO reports (user_id, category_id, report_type, item_name, description, private_details, location, report_date, status, public_code)
                    VALUES (?, ?, 'lost', ?, ?, ?, ?, ?, 'pending', ?)
                ");
                $stmt->execute([
                    $user['user_id'],
                    $categoryId,
                    $itemName,
                    $description,
                    $privateDetails,
                    $location,
                    $dateTime,
                    $publicCode,
                ]);
                $reportId = (int) $pdo->lastInsertId();

                $pdo->prepare("INSERT INTO report_photos (report_id, photo_url, uploaded_by, angle) VALUES (?, ?, ?, 'front')")
                    ->execute([$reportId, $uploadedPhoto, $user['user_id']]);
                $pdo->commit();

                // Notifikasi untuk pelapor & semua admin aktif
                addNotification($pdo, (int) $user['user_id'], $reportId, "Laporan kehilangan $itemName ($publicCode) berhasil dikirim dan menunggu verifikasi petugas.");
                notifyAllAdmins($pdo, $reportId, "Laporan kehilangan baru $publicCode ($itemName) dari {$user['name']} menunggu verifikasi.");

                $submittedReport = [
                    'public_code' => $publicCode,
                    'item_name' => $itemName,
                    'location' => $location,
                    'report_date' => $dateTime,
                ];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                @unlink(__DIR__ . '/' . $uploadedPhoto);
                error_log('[Lost Report Submit Error] ' . $e->getMessage());
                $error = 'Gagal menyimpan laporan kehilangan. Silakan coba kembali.';
            }
        }
    }
}

$pageTitle = 'Laporkan Kehilangan';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <?php if ($submittedReport): ?>
    <!-- 09 · Laporan terkirim -->
    <div class="row justify-content-center animate-fade-up">
      <div class="col-lg-7">
        <div class="campus-card p-5 text-center">
          <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px;">
            <i class="bi bi-check-circle-fill fs-1"></i>
          </div>
          <div class="small fw-bold text-uppercase text-muted mb-1">LAPORAN TERKIRIM</div>
          <h1 class="font-serif-display h2 mb-2" style="color: var(--warna-ink);">Laporan Kehilangan Berhasil Dicatat</h1>
          <p class="text-muted mb-4">
            Kode laporan Anda adalah <strong><?= e($submittedReport['public_code']) ?></strong>. Petugas akan memeriksa laporan Anda sebelum dipublikasikan.
          </p>

          <div class="p-3 rounded-4 bg-light border text-start mb-4">
            <div class="row g-2 small">
              <div class="col-sm-6"><span class="text-muted">Barang:</span> <strong><?= e($submittedReport['item_name']) ?></strong></div>
              <div class="col-sm-6"><span class="text-muted">Lokasi:</span> <strong><?= e($submittedReport['location']) ?></strong></div>
              <div class="col-sm-6"><span class="text-muted">Tanggal:</span> <strong><?= e(formatTanggal($submittedReport['report_date'])) ?></strong></div>
              <div class="col-sm-6"><span class="text-muted">Status:</span> <?= renderStatusBadge('pending') ?></div>
            </div>
          </div>

          <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="<?= e(url('aktivitas.php')) ?>" class="btn btn-campus-primary">Pantau di Aktivitas Saya</a>
            <a href="<?= e(url('katalog.php')) ?>" class="btn btn-campus-secondary">Cari Barang Temuan</a>
          </div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <!-- 08 · Lapor kehilangan -->
    <div class="hero-banner-compact p-4 p-md-5 mb-4 animate-fade-up">
      <div class="small fw-semibold opacity-75 mb-1">PELAPORAN MAHASISWA</div>
      <h1 class="font-serif-display h2 mb-1">Laporkan barang hilang</h1>
      <p class="mb-0 opacity-90 small">Isi seluruh data, ciri barang, dan unggah foto barang secara lengkap.</p>
    </div>

    <div class="row justify-content-center animate-fade-up">
      <div class="col-lg-9">
        <div class="campus-card p-4 p-md-5">
          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small rounded-3"><?= e($error) ?></div>
          <?php endif; ?>

          <form method="post" action="<?= e(url('lapor-hilang.php')) ?>" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Nama barang *</label>
                <input type="text" name="item_name" class="form-control" placeholder="Contoh: Laptop ASUS Zenbook / Dompet hitam" value="<?= e($_POST['item_name'] ?? '') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Kategori *</label>
                <select name="category_id" class="form-select" required>
                  <option value="">Pilih kategori</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['category_id'] ?>" <?= ((int) ($_POST['category_id'] ?? 0) === (int) $cat['category_id']) ? 'selected' : '' ?>>
                      <?= e($cat['category_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <?php
              $locCampus = $_POST['campus'] ?? '';
              $locBuilding = $_POST['building'] ?? '';
              $locDetail = $_POST['location_detail'] ?? '';
              $locColClass = 'col-md-6';
              $locCompact = false;
              require __DIR__ . '/includes/location_fields.php';
              ?>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Tanggal &amp; perkiraan waktu hilang *</label>
                <input type="datetime-local" name="report_date" class="form-control" value="<?= e($_POST['report_date'] ?? date('Y-m-d\TH:i')) ?>" required>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Deskripsi umum barang *</label>
                <textarea name="description" rows="3" class="form-control" placeholder="Jelaskan warna, ukuran, merek, dan kondisi barang..." required><?= e($_POST['description'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Ciri khusus / detail privat (hanya dilihat petugas) *</label>
                <textarea name="private_details" rows="2" class="form-control" placeholder="Contoh: Stiker khusus, nomor seri, isi di dalam dompet/tas untuk verifikasi kepemilikan..." required><?= e($_POST['private_details'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Foto barang hilang * <span class="badge rounded-pill ms-1" style="background:#FCE0E0; color:#A52828; font-size: 10.5px;">Wajib</span></label>
                <input type="file" name="item_photo" id="lostItemPhotoInput" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" required>
                <div class="upload-dropzone text-center p-3 d-flex align-items-center justify-content-center" style="min-height: 120px;" role="button" tabindex="0" data-dropzone="lostItemPhotoInput">
                  <img data-dropzone-img src="" alt="Preview foto barang hilang" class="img-fluid rounded-2 d-none" style="max-height: 140px; object-fit: contain;">
                  <span data-dropzone-placeholder class="small text-muted"><i class="bi bi-cloud-arrow-up fs-3 d-block mb-1 text-primary"></i>Klik atau tarik foto barang ke sini (JPG, PNG, WEBP maks. 5 MB)</span>
                </div>
              </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
              <a href="<?= e(url('index.php')) ?>" class="btn btn-campus-secondary">Batal</a>
              <button type="submit" class="btn btn-campus-primary px-4">
                <i class="bi bi-send me-1"></i> Kirim Laporan Kehilangan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
