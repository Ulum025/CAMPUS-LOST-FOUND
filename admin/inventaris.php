<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $act = $_POST['crud_action'] ?? '';
    if ($act === 'create') {
        $itemName = trim($_POST['item_name'] ?? '');
        $catId = (int) ($_POST['category_id'] ?? 0);
        $campus = trim($_POST['campus'] ?? '');
        $building = trim($_POST['building'] ?? '');
        $locationDetail = trim($_POST['location_detail'] ?? '');
        $loc = $campus !== '' ? buildLocationString($campus, $building, $locationDetail) : trim($_POST['location'] ?? '');
        $storage = trim($_POST['storage_location'] ?? '');
        $desc = trim($_POST['description'] ?? '');

        $errs = [];
        if ($itemName === '') $errs[] = 'Nama barang wajib diisi.';
        if ($catId <= 0) $errs[] = 'Kategori wajib dipilih.';
        if ($campus === '' || $building === '' || $locationDetail === '') $errs[] = 'Kampus, gedung, dan detail lokasi wajib diisi.';
        if ($storage === '') $errs[] = 'Lokasi penyimpanan wajib diisi.';
        if ($desc === '') $errs[] = 'Deskripsi wajib diisi.';

        $fileErr = $_FILES['item_photo']['error'] ?? UPLOAD_ERR_NO_FILE;
        if (empty($_FILES['item_photo']['name']) || $fileErr === UPLOAD_ERR_NO_FILE) {
            $errs[] = 'Foto barang wajib diunggah (JPG/PNG/WEBP maks. 5 MB).';
        } elseif ($fileErr !== UPLOAD_ERR_OK) {
            $errs[] = 'Foto barang gagal diunggah (maks. 5 MB).';
        } else {
            $ext = strtolower(pathinfo($_FILES['item_photo']['name'], PATHINFO_EXTENSION));
            $fSize = (int) ($_FILES['item_photo']['size'] ?? 0);
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $errs[] = 'Format foto barang wajib JPG, JPEG, PNG, atau WEBP.';
            } elseif ($fSize <= 0 || $fSize > 5 * 1024 * 1024) {
                $errs[] = 'Ukuran foto barang maksimal 5 MB.';
            }
        }

        if (!empty($errs)) {
            setFlash('danger', 'Gagal menambah barang inventaris: ' . implode(' ', $errs));
            redirect('admin/inventaris.php');
        }

        $photoUrl = handlePhotoUpload($_FILES['item_photo'], 'reports');
        if (!$photoUrl) {
            setFlash('danger', 'Foto barang gagal disimpan di server. Penambahan dibatalkan.');
            redirect('admin/inventaris.php');
        }

        $code = generatePublicCode($pdo, 'found');
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO reports (admin_id, category_id, report_type, item_name, description, location, report_date, status, public_code, storage_location) VALUES (?, ?, 'found', ?, ?, ?, NOW(), 'published', ?, ?)")
                ->execute([$admin['admin_id'], $catId, $itemName, $desc, $loc, $code, $storage]);
            $rid = (int) $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO report_photos (report_id, photo_url, uploaded_by_admin, angle) VALUES (?, ?, ?, 'front')")
                ->execute([$rid, $photoUrl, $admin['admin_id']]);
            $pdo->commit();

            logAdminActivity($pdo, (int) $admin['admin_id'], 'CREATE_INVENTORY', "Menambah barang inventaris $code ($itemName).", 'report', $rid);
            setFlash('success', "Barang inventaris $code ($itemName) berhasil ditambahkan.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            @unlink(__DIR__ . '/../' . $photoUrl);
            error_log('[Create Inventory Error] ' . $e->getMessage());
            setFlash('danger', 'Gagal menyimpan barang inventaris ke database.');
        }
    } elseif ($act === 'update') {
        $rid = (int) ($_POST['report_id'] ?? 0);
        $itemName = trim($_POST['item_name'] ?? '');
        $catId = (int) ($_POST['category_id'] ?? 0);
        $loc = trim($_POST['location'] ?? '');
        $storage = trim($_POST['storage_location'] ?? '');
        $status = $_POST['status'] ?? 'published';
        $desc = trim($_POST['description'] ?? '');
        $editableStatuses = ['pending', 'verified', 'published', 'claim', 'closed', 'rejected'];

        $checkStmt = $pdo->prepare("
            SELECT r.report_id, r.status,
                   (SELECT COUNT(*) FROM handover_records hr WHERE hr.item_id = r.report_id AND hr.status IN ('returned', 'closed')) AS handover_cnt
            FROM reports r
            WHERE r.report_id = ? AND r.report_type = 'found'
            LIMIT 1
        ");
        $checkStmt->execute([$rid]);
        $existing = $checkStmt->fetch();

        if (!$existing || (int) $existing['handover_cnt'] > 0 || in_array($existing['status'], ['returned', 'closed', 'rejected'], true)) {
            setFlash('warning', 'Barang ini sudah keluar dari inventaris aktif dan tidak dapat diubah dari halaman ini.');
            redirect('admin/inventaris.php');
        }
        if ($status === 'returned') {
            setFlash('warning', 'Status Dikembalikan hanya dapat dicatat melalui menu Pengembalian & Serah Terima agar disertai dokumentasi.');
            redirect('admin/inventaris.php');
        }
        if (!in_array($status, $editableStatuses, true)) {
            $status = $existing['status'];
        }

        $errs = [];
        if ($itemName === '') $errs[] = 'Nama barang wajib diisi.';
        if ($catId <= 0) $errs[] = 'Kategori wajib dipilih.';
        if ($loc === '') $errs[] = 'Lokasi wajib diisi.';
        if ($storage === '') $errs[] = 'Lokasi penyimpanan wajib diisi.';
        if ($desc === '') $errs[] = 'Deskripsi wajib diisi.';

        $existStmt = $pdo->prepare("SELECT photo_id FROM report_photos WHERE report_id = ? ORDER BY FIELD(angle, 'front', 'back', 'side', 'detail'), photo_id ASC LIMIT 1");
        $existStmt->execute([$rid]);
        $pid = $existStmt->fetchColumn();

        $fileErr = $_FILES['item_photo']['error'] ?? UPLOAD_ERR_NO_FILE;
        $hasNewUpload = !empty($_FILES['item_photo']['name']) && $fileErr !== UPLOAD_ERR_NO_FILE;
        if (!$pid && !$hasNewUpload) {
            $errs[] = 'Foto barang wajib diunggah (JPG/PNG/WEBP maks. 5 MB).';
        } elseif ($hasNewUpload) {
            $ext = strtolower(pathinfo($_FILES['item_photo']['name'], PATHINFO_EXTENSION));
            $fSize = (int) ($_FILES['item_photo']['size'] ?? 0);
            if ($fileErr !== UPLOAD_ERR_OK) {
                $errs[] = 'Foto baru gagal diunggah (maks. 5 MB).';
            } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $errs[] = 'Format foto baru wajib JPG, JPEG, PNG, atau WEBP.';
            } elseif ($fSize <= 0 || $fSize > 5 * 1024 * 1024) {
                $errs[] = 'Ukuran foto baru maksimal 5 MB.';
            }
        }

        if (!empty($errs)) {
            setFlash('danger', "Gagal memperbarui barang #$rid: " . implode(' ', $errs));
            redirect('admin/inventaris.php');
        }

        $uploaded = null;
        if ($hasNewUpload) {
            $uploaded = handlePhotoUpload($_FILES['item_photo'], 'reports');
            if (!$uploaded) {
                setFlash('danger', 'Foto baru gagal disimpan di server. Perubahan dibatalkan.');
                redirect('admin/inventaris.php');
            }
        }

        $pdo->prepare("UPDATE reports SET item_name = ?, category_id = ?, location = ?, storage_location = ?, status = ?, description = ? WHERE report_id = ? AND report_type = 'found'")
            ->execute([$itemName, $catId, $loc, $storage, $status, $desc, $rid]);

        if ($uploaded) {
            if ($pid) {
                $pdo->prepare('UPDATE report_photos SET photo_url = ?, uploaded_by_admin = ? WHERE photo_id = ?')
                    ->execute([$uploaded, $admin['admin_id'], $pid]);
            } else {
                $pdo->prepare("INSERT INTO report_photos (report_id, photo_url, uploaded_by_admin, angle) VALUES (?, ?, ?, 'front')")
                    ->execute([$rid, $uploaded, $admin['admin_id']]);
            }
        }
        logAdminActivity($pdo, (int) $admin['admin_id'], 'UPDATE_INVENTORY', "Memperbarui data barang #$rid ($itemName, status=$status).", 'report', $rid);
        setFlash('success', "Data barang #$rid berhasil diperbarui.");
    } elseif ($act === 'delete') {
        $rid = (int) ($_POST['report_id'] ?? 0);
        if ($rid > 0) {
            $delStmt = $pdo->prepare("
                DELETE FROM reports
                WHERE report_id = ?
                  AND report_type = 'found'
                  AND status IN ('pending', 'verified', 'published', 'claim')
                  AND NOT EXISTS (
                      SELECT 1 FROM handover_records hr
                      WHERE hr.item_id = reports.report_id AND hr.status IN ('returned', 'closed')
                  )
            ");
            $delStmt->execute([$rid]);
            if ($delStmt->rowCount() > 0) {
                logAdminActivity($pdo, (int) $admin['admin_id'], 'DELETE_INVENTORY', "Menghapus barang inventaris #$rid.", 'report', $rid);
                setFlash('success', "Barang inventaris #$rid berhasil dihapus.");
            } else {
                setFlash('warning', 'Barang sudah keluar dari inventaris aktif (dikembalikan/arsip) dan tidak dapat dihapus dari sini.');
            }
        }
    }
    redirect('admin/inventaris.php');
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY category_name ASC')->fetchAll();
$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$allowedStatuses = ['pending', 'verified', 'published', 'claim'];
$editableStatuses = ['pending', 'verified', 'published', 'claim', 'closed', 'rejected'];

// Ringkasan stok aktif di gudang / pos satpam (inventori masuk)
$invBaseWhere = "
    r.report_type = 'found'
    AND r.status IN ('pending', 'verified', 'published', 'claim')
    AND NOT EXISTS (
        SELECT 1 FROM handover_records hr
        WHERE hr.item_id = r.report_id AND hr.status IN ('returned', 'closed')
    )
";
$invSummary = $pdo->query("
    SELECT
        COUNT(*) AS total_stock,
        SUM(CASE WHEN r.status IN ('pending', 'verified') THEN 1 ELSE 0 END) AS awaiting_cnt,
        SUM(CASE WHEN r.status = 'published' THEN 1 ELSE 0 END) AS published_cnt,
        SUM(CASE WHEN r.status = 'claim' THEN 1 ELSE 0 END) AS claim_cnt
    FROM reports r
    WHERE $invBaseWhere
")->fetch() ?: ['total_stock' => 0, 'awaiting_cnt' => 0, 'published_cnt' => 0, 'claim_cnt' => 0];
$invOutCount = (int) $pdo->query("SELECT COUNT(*) FROM handover_records WHERE status IN ('returned', 'closed')")->fetchColumn();

$sql = "
    SELECT r.*, c.category_name,
           (SELECT rp.photo_url FROM report_photos rp WHERE rp.report_id = r.report_id ORDER BY rp.photo_id ASC LIMIT 1) AS thumb_url
    FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    WHERE $invBaseWhere
";
$params = [];
if ($q !== '') {
    $sql .= " AND (r.public_code LIKE ? OR r.item_name LIKE ? OR c.category_name LIKE ? OR COALESCE(r.storage_location, '') LIKE ? OR (CASE WHEN r.report_type = 'found' THEN 'Ditemukan' ELSE 'Hilang' END) LIKE ? OR (r.report_type = 'found' AND 'temuan' LIKE ?) OR r.report_type LIKE ?)";
    $likeQ = "%$q%";
    $params = array_fill(0, 7, $likeQ);
}
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.report_id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$pageTitle = 'Inventaris Barang';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Inventaris Barang (Gudang Satpam)</h1>
    <div class="small text-muted">Menampilkan fisik barang temuan yang masih tersimpan di pos/gudang. Barang masuk dari <strong>Laporan Penemuan</strong> dan otomatis keluar ke <strong>Riwayat Pengembalian</strong> setelah serah terima terdokumentasi.</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(url('admin/riwayat-pengembalian.php')) ?>" class="btn btn-campus-secondary btn-sm d-inline-flex align-items-center gap-1">
      <i class="bi bi-box-arrow-right"></i> Barang Keluar (<?= $invOutCount ?>)
    </a>
    <button type="button" class="btn btn-campus-primary" data-bs-toggle="modal" data-bs-target="#addInvModal">
      <i class="bi bi-plus-lg me-1"></i> Tambah barang
    </button>
  </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3 animate-fade-up small">
  <span class="badge rounded-pill px-3 py-2" style="background:#e8f1ff; color:#2455A0;">Stok di Gudang: <?= (int) $invSummary['total_stock'] ?></span>
  <span class="badge rounded-pill px-3 py-2" style="background:#FFF1C2; color:#805B00;">Menunggu / Terverifikasi: <?= (int) $invSummary['awaiting_cnt'] ?></span>
  <span class="badge rounded-pill px-3 py-2" style="background:#D9F2E3; color:#176B40;">Dipublikasikan: <?= (int) $invSummary['published_cnt'] ?></span>
  <span class="badge rounded-pill px-3 py-2" style="background:#E9E2FF; color:#5136A5;">Dalam Proses Klaim: <?= (int) $invSummary['claim_cnt'] ?></span>
</div>

<form method="get" class="campus-card p-3 mb-4 animate-fade-up">
  <div class="row g-2 align-items-center">
    <div class="col-md-5">
      <input type="text" name="q" class="form-control" placeholder="Cari kode, nama barang, kategori, atau lokasi rak..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-4">
      <select name="status" class="form-select">
        <option value="">Semua status di gudang</option>
        <?php foreach ($allowedStatuses as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(statusMeta($st)['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-campus-primary flex-grow-1">Filter</button>
      <a href="<?= e(url('admin/inventaris.php')) ?>" class="btn btn-campus-secondary">Reset</a>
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
          <th>Jenis</th>
          <th>Lokasi &amp; Rak</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4 small">Tidak ada barang inventaris yang sesuai dengan filter.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($items as $it): ?>
            <tr>
              <td class="fw-semibold"><?= e($it['public_code']) ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <img src="<?= e(url($it['thumb_url'] ?: 'assets/images/imgFotoDompetHitam.png')) ?>" alt="" class="rounded-2 border" style="width: 40px; height: 40px; object-fit: cover;">
                  <div>
                    <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($it['item_name']) ?></div>
                    <div class="small text-muted"><?= e($it['category_name']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= $it['report_type'] === 'lost' ? 'Hilang' : 'Ditemukan' ?></td>
              <td class="small">
                <?= renderLocationChips($it['location']) ?>
                <div class="text-muted mt-1"><?= e($it['storage_location'] ?: '-') ?></div>
              </td>
              <td><?= renderStatusBadge($it['status']) ?></td>
              <td>
                <div class="d-flex gap-1">
                  <button type="button" class="btn btn-campus-mist btn-sm" data-bs-toggle="modal" data-bs-target="#editInvModal<?= (int) $it['report_id'] ?>">Edit</button>
                  <button type="button" class="btn btn-campus-danger btn-sm" data-bs-toggle="modal" data-bs-target="#delInvModal<?= (int) $it['report_id'] ?>">Hapus</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php foreach ($items as $it): ?>
  <!-- Modal Edit Barang (di luar tabel) -->
  <div class="modal fade" id="editInvModal<?= (int) $it['report_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-0">
          <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">Edit barang &middot; <?= e($it['public_code']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="post" enctype="multipart/form-data">
          <?= csrfField() ?>
          <input type="hidden" name="crud_action" value="update">
          <input type="hidden" name="report_id" value="<?= (int) $it['report_id'] ?>">
          <div class="modal-body">
            <div class="mb-2">
              <label class="form-label small fw-semibold">Nama barang</label>
              <input type="text" name="item_name" class="form-control" value="<?= e($it['item_name']) ?>" required>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label small fw-semibold">Kategori</label>
                <select name="category_id" class="form-select">
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['category_id'] ?>" <?= (int) $it['category_id'] === (int) $cat['category_id'] ? 'selected' : '' ?>><?= e($cat['category_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                  <?php foreach ($editableStatuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $it['status'] === $st ? 'selected' : '' ?>><?= e(statusMeta($st)['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <div class="text-muted" style="font-size: 11px;">Untuk status <strong>Dikembalikan</strong>, proses lewat menu <em>Pengembalian &amp; Serah Terima</em> agar terdokumentasi dan otomatis keluar dari inventaris.</div>
              </div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label small fw-semibold">Lokasi *</label>
                <input type="text" name="location" class="form-control" value="<?= e($it['location']) ?>" required>
              </div>
              <div class="col-6">
                <label class="form-label small fw-semibold">Penyimpanan *</label>
                <input type="text" name="storage_location" class="form-control" value="<?= e($it['storage_location']) ?>" required>
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold">Deskripsi *</label>
              <textarea name="description" rows="2" class="form-control" required><?= e($it['description']) ?></textarea>
            </div>
            <div>
              <label class="form-label small fw-semibold"><?= !empty($it['thumb_url']) ? 'Ganti foto barang (opsional, sudah ada foto)' : 'Foto barang * (wajib)' ?></label>
              <input type="file" name="item_photo" id="editInvPhoto<?= (int) $it['report_id'] ?>" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" <?= !empty($it['thumb_url']) ? '' : 'required' ?>>
              <div class="upload-dropzone text-center p-2 d-flex align-items-center justify-content-center" style="height: 100px;" role="button" tabindex="0" data-dropzone="editInvPhoto<?= (int) $it['report_id'] ?>">
                <img data-dropzone-img src="<?= e(url($it['thumb_url'] ?: 'assets/images/imgFotoDompetHitam.png')) ?>" alt="" class="img-fluid rounded-2" style="max-height: 84px; object-fit: contain;">
                <span data-dropzone-placeholder class="small text-muted d-none"><i class="bi bi-image fs-5 d-block"></i>Klik / tarik foto</span>
              </div>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-campus-primary btn-sm">Simpan perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Konfirmasi Hapus Langsung (di luar tabel) -->
  <div class="modal fade" id="delInvModal<?= (int) $it['report_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content border-0 rounded-4 overflow-hidden">
        <div class="modal-accent-bar mt-2" style="background: #dc3545;"></div>
        <div class="modal-body text-center p-4">
          <h5 class="font-serif-display mb-2" style="color: var(--warna-ink);">Hapus barang?</h5>
          <p class="small text-muted mb-3">Data <strong><?= e($it['item_name']) ?></strong> (<?= e($it['public_code']) ?>) akan dihapus permanen, termasuk dari riwayat <em>Aktivitas Saya</em> mahasiswa.</p>
          <form method="post" class="d-flex justify-content-center gap-2">
            <?= csrfField() ?>
            <input type="hidden" name="crud_action" value="delete">
            <input type="hidden" name="report_id" value="<?= (int) $it['report_id'] ?>">
            <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-campus-danger btn-sm">Ya, Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<!-- Modal Tambah Barang -->
<div class="modal fade" id="addInvModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden">
      <div class="modal-accent-bar mt-2"></div>
      <div class="modal-header border-0 pb-0">
        <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">Tambah barang inventaris</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="crud_action" value="create">
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label small fw-semibold">Nama barang *</label>
            <input type="text" name="item_name" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Kategori *</label>
            <select name="category_id" class="form-select" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['category_id'] ?>"><?= e($cat['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-2">
            <?php
            $locCampus = '';
            $locBuilding = '';
            $locDetail = '';
            $locColClass = 'col-6';
            $locCompact = true;
            require __DIR__ . '/../includes/location_fields.php';
            ?>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Lokasi penyimpanan *</label>
            <input type="text" name="storage_location" class="form-control form-control-sm" value="Pos Induk Kampus 1" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Deskripsi *</label>
            <textarea name="description" rows="2" class="form-control" required></textarea>
          </div>
          <div>
            <label class="form-label small fw-semibold">Foto barang * (wajib)</label>
            <input type="file" name="item_photo" id="addInvPhoto" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" required>
            <div class="upload-dropzone text-center p-2 d-flex align-items-center justify-content-center" style="height: 100px;" role="button" tabindex="0" data-dropzone="addInvPhoto">
              <img data-dropzone-img src="" alt="Preview foto barang" class="img-fluid rounded-2 d-none" style="max-height: 84px; object-fit: contain;">
              <span data-dropzone-placeholder class="small text-muted"><i class="bi bi-image fs-4 d-block mb-1"></i>Klik / tarik foto barang</span>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-campus-primary btn-sm">Tambah barang</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
