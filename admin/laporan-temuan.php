<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

// Hapus laporan penemuan langsung (tolak penghapusan jika barang sudah dikembalikan/terdokumentasi/diarsipkan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_found'], $_POST['report_id'])) {
    verifyCsrfOrFail();
    $rid = (int) $_POST['report_id'];
    if ($rid > 0) {
        $delStmt = $pdo->prepare("
            DELETE FROM reports
            WHERE report_id = ?
              AND report_type = 'found'
              AND status NOT IN ('returned', 'closed')
              AND NOT EXISTS (
                  SELECT 1 FROM handover_records hr
                  WHERE hr.item_id = reports.report_id AND hr.status IN ('returned', 'closed')
              )
        ");
        $delStmt->execute([$rid]);
        if ($delStmt->rowCount() > 0) {
            logAdminActivity($pdo, (int) $admin['admin_id'], 'DELETE_FOUND_REPORT', "Menghapus laporan penemuan #$rid.", 'report', $rid);
            setFlash('success', "Laporan penemuan #$rid berhasil dihapus.");
        } else {
            setFlash('warning', 'Laporan penemuan yang sudah dikembalikan/terdokumentasi atau diarsipkan tidak dapat dihapus.');
        }
    }
    redirect('admin/laporan-temuan.php');
}

// Tambah laporan penemuan baru (seluruh data & 3 sudut foto wajib diisi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_found'])) {
    verifyCsrfOrFail();
    $itemName = trim($_POST['item_name'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $campus = trim($_POST['campus'] ?? '');
    $building = trim($_POST['building'] ?? '');
    $locationDetail = trim($_POST['location_detail'] ?? '');
    $location = $campus !== '' ? buildLocationString($campus, $building, $locationDetail) : trim($_POST['location'] ?? '');
    $reportDate = trim($_POST['report_date'] ?? '');
    $finderName = trim($_POST['finder_name'] ?? '');
    $storageLoc = trim($_POST['storage_location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $privateDetails = trim($_POST['private_details'] ?? '');
    $publishNow = isset($_POST['publish_now']);

    $errs = [];
    if ($itemName === '') $errs[] = 'Nama barang wajib diisi.';
    if ($categoryId <= 0) $errs[] = 'Kategori wajib dipilih.';
    if ($campus === '' || $building === '' || $locationDetail === '') $errs[] = 'Kampus, gedung, dan detail lokasi wajib diisi.';
    if ($reportDate === '' || strtotime($reportDate) === false) $errs[] = 'Waktu ditemukan wajib diisi.';
    if ($finderName === '') $errs[] = 'Nama penemu wajib diisi.';
    if ($storageLoc === '') $errs[] = 'Lokasi penyimpanan wajib diisi.';
    if ($description === '') $errs[] = 'Deskripsi barang wajib diisi.';
    if ($privateDetails === '') $errs[] = 'Ciri khusus (privat petugas) wajib diisi.';

    $angles = ['front' => ['field' => 'photo_front', 'label' => 'Foto Depan'], 'back' => ['field' => 'photo_back', 'label' => 'Foto Belakang'], 'side' => ['field' => 'photo_side', 'label' => 'Foto Samping']];
    foreach ($angles as $angle => $meta) {
        $field = $meta['field'];
        $errCode = $_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE;
        if (empty($_FILES[$field]['name']) || $errCode === UPLOAD_ERR_NO_FILE) {
            $errs[] = "{$meta['label']} wajib diunggah.";
        } elseif ($errCode !== UPLOAD_ERR_OK) {
            $errs[] = "{$meta['label']} gagal diunggah (maks. 5 MB).";
        } else {
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            $fSize = (int) ($_FILES[$field]['size'] ?? 0);
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $errs[] = "{$meta['label']} wajib berformat JPG, JPEG, PNG, atau WEBP.";
            } elseif ($fSize <= 0 || $fSize > 5 * 1024 * 1024) {
                $errs[] = "{$meta['label']} maksimal berukuran 5 MB.";
            }
        }
    }

    if (!empty($errs)) {
        setFlash('danger', 'Gagal mencatat penemuan: ' . implode(' ', $errs));
        redirect('admin/laporan-temuan.php');
    }

    $uploadedPaths = [];
    foreach ($angles as $angle => $meta) {
        $path = handlePhotoUpload($_FILES[$meta['field']], 'reports');
        if (!$path) {
            foreach ($uploadedPaths as $up) {
                @unlink(__DIR__ . '/../' . $up);
            }
            setFlash('danger', "{$meta['label']} gagal disimpan di server. Laporan dibatalkan.");
            redirect('admin/laporan-temuan.php');
        }
        $uploadedPaths[$angle] = $path;
    }

    $publicCode = generatePublicCode($pdo, 'found');
    $dateTime = date('Y-m-d H:i:s', strtotime($reportDate));
    $status = $publishNow ? 'published' : 'pending';

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO reports (admin_id, category_id, report_type, item_name, description, private_details, location, report_date, status, public_code, finder_name, storage_location)
            VALUES (?, ?, 'found', ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $admin['admin_id'],
            $categoryId,
            $itemName,
            $description,
            $privateDetails,
            $location,
            $dateTime,
            $status,
            $publicCode,
            $finderName,
            $storageLoc,
        ]);
        $newId = (int) $pdo->lastInsertId();

        $photoStmt = $pdo->prepare('INSERT INTO report_photos (report_id, photo_url, uploaded_by_admin, angle) VALUES (?, ?, ?, ?)');
        foreach ($uploadedPaths as $angle => $path) {
            $photoStmt->execute([$newId, $path, $admin['admin_id'], $angle]);
        }
        $pdo->commit();

        setFlash('success', "Laporan penemuan $publicCode ($itemName) berhasil dicatat dan masuk ke Inventaris Barang (gudang).");
        logAdminActivity($pdo, (int) $admin['admin_id'], 'CREATE_FOUND_REPORT', "Mencatat barang temuan $publicCode ($itemName).", 'report', $newId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($uploadedPaths as $up) {
            @unlink(__DIR__ . '/../' . $up);
        }
        error_log('[Create Found Report Error] ' . $e->getMessage());
        setFlash('danger', 'Gagal menyimpan laporan penemuan ke database.');
    }
    redirect('admin/laporan-temuan.php');
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY category_name ASC')->fetchAll();
$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$allowedStatuses = ['pending', 'verified', 'published', 'claim', 'returned', 'closed', 'rejected'];

$sql = "
    SELECT r.*, c.category_name, a.name AS admin_name,
           (SELECT rp.photo_url FROM report_photos rp WHERE rp.report_id = r.report_id ORDER BY rp.photo_id ASC LIMIT 1) AS thumb_url,
           (SELECT COUNT(*) FROM handover_records hr WHERE hr.item_id = r.report_id AND hr.status IN ('returned', 'closed')) AS handover_cnt
    FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    LEFT JOIN admins a ON a.admin_id = r.admin_id
    WHERE r.report_type = 'found'
";
$params = [];
if ($q !== '') {
    $sql .= " AND (r.public_code LIKE ? OR r.item_name LIKE ? OR COALESCE(r.finder_name, '') LIKE ? OR COALESCE(a.name, '') LIKE ?)";
    $likeQ = "%$q%";
    $params[] = $likeQ;
    $params[] = $likeQ;
    $params[] = $likeQ;
    $params[] = $likeQ;
}
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Ambil seluruh foto sudut untuk modal pratinjau
$photosByReport = [];
$photoRows = $pdo->query("SELECT report_id, photo_url, angle FROM report_photos ORDER BY FIELD(angle, 'front', 'back', 'side', 'detail'), photo_id ASC")->fetchAll();
foreach ($photoRows as $pr) {
    $photosByReport[(int) $pr['report_id']][] = $pr;
}

$pageTitle = 'Laporan Penemuan';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Laporan Penemuan</h1>
    <div class="small text-muted">Catat barang temuan yang diserahkan ke pos beserta 3 foto sudut.</div>
  </div>
  <button type="button" class="btn btn-campus-primary" data-bs-toggle="modal" data-bs-target="#addFoundModal">
    <i class="bi bi-plus-lg me-1"></i> Catat Penemuan Baru
  </button>
</div>

<form method="get" class="campus-card p-3 mb-4 animate-fade-up">
  <div class="row g-2 align-items-center">
    <div class="col-md-5">
      <input type="text" name="q" class="form-control" placeholder="Cari kode, nama barang, atau penemu/pelapor..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-4">
      <select name="status" class="form-select">
        <option value="">Semua status</option>
        <?php foreach ($allowedStatuses as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(statusMeta($st)['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-campus-primary flex-grow-1">Filter</button>
      <a href="<?= e(url('admin/laporan-temuan.php')) ?>" class="btn btn-campus-secondary">Reset</a>
    </div>
  </div>
</form>

<div class="campus-card p-4 animate-fade-up">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light small text-muted">
        <tr>
          <th>Kode</th>
          <th>Barang</th>
          <th>Penemu</th>
          <th>Lokasi &amp; Simpan</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Foto</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($reports)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4 small">Tidak ada laporan penemuan yang sesuai dengan filter.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td class="fw-semibold"><?= e($r['public_code']) ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></div>
                <div class="small text-muted"><?= e($r['category_name']) ?></div>
              </td>
              <td><?= e($r['finder_name'] ?: '-') ?></td>
              <td>
                <?= renderLocationChips($r['location']) ?>
                <div class="small text-muted mt-1"><?= e($r['storage_location'] ?: 'Pos Induk') ?></div>
              </td>
              <td><?= e(formatTanggal($r['report_date'])) ?></td>
              <td><?= renderStatusBadge($r['status']) ?></td>
              <td>
                <div class="d-flex gap-1">
                  <button type="button" class="btn btn-campus-mist btn-sm" data-bs-toggle="modal" data-bs-target="#previewFoundPhoto<?= (int) $r['report_id'] ?>">
                    <i class="bi bi-images me-1"></i> Pratinjau
                  </button>
                  <?php if (in_array($r['status'], ['returned', 'closed'], true) || (int) ($r['handover_cnt'] ?? 0) > 0): ?>
                    <button type="button" class="btn btn-campus-secondary btn-sm" disabled title="Arsip barang yang sudah dikembalikan/ditutup tidak dapat dihapus">
                      <i class="bi bi-lock"></i>
                    </button>
                  <?php else: ?>
                    <form method="post" onsubmit="return confirm('Hapus laporan penemuan ini secara permanen?');">
                      <?= csrfField() ?>
                      <input type="hidden" name="delete_found" value="1">
                      <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                      <button type="submit" class="btn btn-campus-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$angleLabels = ['front' => 'Depan', 'back' => 'Belakang', 'side' => 'Samping', 'detail' => 'Detail'];
foreach ($reports as $r):
  $rPhotos = $photosByReport[(int) $r['report_id']] ?? [['photo_url' => $r['thumb_url'] ?: 'assets/images/imgFotoBotolMinum.png', 'angle' => 'front']];
  $rid = (int) $r['report_id'];
?>
  <!-- Modal Pratinjau Foto (di luar tabel agar tidak ngebug) -->
  <div class="modal fade" id="previewFoundPhoto<?= $rid ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-1">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <span class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">LAMPIRAN &middot; <?= e($r['public_code']) ?></span>
              <?= renderStatusBadge($r['status']) ?>
            </div>
            <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body pt-2 pb-4">
          <div class="row g-3 align-items-center">
            <div class="col-md-7">
              <div class="rounded-4 overflow-hidden text-center p-2 border" style="background: var(--warna-mist); height: 300px; display: flex; align-items: center; justify-content: center;">
                <img id="previewMainImg<?= $rid ?>" src="<?= e(url($rPhotos[0]['photo_url'])) ?>" alt="<?= e($r['item_name']) ?>" class="img-fluid rounded-3" style="max-height: 280px; object-fit: contain;">
              </div>
              <div class="d-flex justify-content-center gap-2 mt-2">
                <?php foreach ($rPhotos as $idx => $p): ?>
                  <button type="button" class="btn btn-campus-mist btn-sm" onclick="document.getElementById('previewMainImg<?= $rid ?>').src='<?= e(url($p['photo_url'])) ?>'">
                    <?= e($angleLabels[$p['angle']] ?? ucfirst($p['angle'])) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="col-md-5 small">
              <div class="p-3 rounded-3 bg-light border mb-2">
                <div class="text-muted">Penemu</div>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['finder_name'] ?: 'Petugas') ?></div>
              </div>
              <div class="p-3 rounded-3 bg-light border mb-2">
                <div class="text-muted">Lokasi Temuan</div>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['location']) ?></div>
              </div>
              <div class="p-3 rounded-3 bg-light border mb-2">
                <div class="text-muted">Penyimpanan</div>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['storage_location'] ?: 'Pos Induk') ?></div>
              </div>
              <div class="p-3 rounded-3 bg-light border">
                <div class="text-muted">Deskripsi</div>
                <div><?= nl2br(e($r['description'])) ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<!-- Modal Catat Penemuan Baru -->
<div class="modal fade" id="addFoundModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden">
      <div class="modal-accent-bar mt-2"></div>
      <div class="modal-header border-0 pb-0">
        <div>
          <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">PENCATATAN PETUGAS</div>
          <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">Catat Laporan Penemuan</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="create_found" value="1">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Nama barang *</label>
              <input type="text" name="item_name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Kategori *</label>
              <select name="category_id" class="form-select" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['category_id'] ?>"><?= e($cat['category_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php
            $locCampus = '';
            $locBuilding = '';
            $locDetail = '';
            $locColClass = 'col-md-6';
            $locCompact = false;
            require __DIR__ . '/../includes/location_fields.php';
            ?>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Waktu ditemukan *</label>
              <input type="datetime-local" name="report_date" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Nama penemu *</label>
              <input type="text" name="finder_name" class="form-control" placeholder="Nama mahasiswa / petugas" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Lokasi penyimpanan *</label>
              <input type="text" name="storage_location" class="form-control" placeholder="Contoh: Pos Induk · Loker A2" required>
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Deskripsi barang *</label>
              <textarea name="description" rows="2" class="form-control" required></textarea>
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Ciri khusus (privat petugas) *</label>
              <textarea name="private_details" rows="2" class="form-control" required></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Foto Depan *</label>
              <input type="file" name="photo_front" id="foundPhotoFront" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" required>
              <div class="upload-dropzone text-center p-2 d-flex align-items-center justify-content-center" style="height: 96px;" role="button" tabindex="0" data-dropzone="foundPhotoFront">
                <img data-dropzone-img src="" alt="Preview depan" class="img-fluid rounded-2 d-none" style="max-height: 80px; object-fit: contain;">
                <span data-dropzone-placeholder class="small text-muted"><i class="bi bi-camera fs-5 d-block"></i>Klik / tarik foto</span>
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Foto Belakang *</label>
              <input type="file" name="photo_back" id="foundPhotoBack" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" required>
              <div class="upload-dropzone text-center p-2 d-flex align-items-center justify-content-center" style="height: 96px;" role="button" tabindex="0" data-dropzone="foundPhotoBack">
                <img data-dropzone-img src="" alt="Preview belakang" class="img-fluid rounded-2 d-none" style="max-height: 80px; object-fit: contain;">
                <span data-dropzone-placeholder class="small text-muted"><i class="bi bi-camera fs-5 d-block"></i>Klik / tarik foto</span>
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Foto Samping *</label>
              <input type="file" name="photo_side" id="foundPhotoSide" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" required>
              <div class="upload-dropzone text-center p-2 d-flex align-items-center justify-content-center" style="height: 96px;" role="button" tabindex="0" data-dropzone="foundPhotoSide">
                <img data-dropzone-img src="" alt="Preview samping" class="img-fluid rounded-2 d-none" style="max-height: 80px; object-fit: contain;">
                <span data-dropzone-placeholder class="small text-muted"><i class="bi bi-camera fs-5 d-block"></i>Klik / tarik foto</span>
              </div>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="publish_now" id="publishNowCheck" checked>
                <label class="form-check-label small" for="publishNowCheck">Langsung publikasikan ke katalog mahasiswa</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-campus-primary btn-sm">Simpan Penemuan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
