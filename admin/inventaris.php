<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $act = $_POST['crud_action'] ?? '';
    if ($act === 'create') {
        $itemName = trim($_POST['item_name'] ?? '');
        $catId = (int) ($_POST['category_id'] ?? 1);
        $loc = trim($_POST['location'] ?? '');
        $storage = trim($_POST['storage_location'] ?? 'Pos Induk');
        $desc = trim($_POST['description'] ?? '');
        $code = generatePublicCode($pdo, 'found');

        $pdo->prepare("INSERT INTO reports (admin_id, category_id, report_type, item_name, description, location, report_date, status, public_code, storage_location) VALUES (?, ?, 'found', ?, ?, ?, NOW(), 'published', ?, ?)")
            ->execute([$admin['admin_id'], $catId, $itemName, $desc, $loc, $code, $storage]);
        $rid = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO report_photos (report_id, photo_url, uploaded_by_admin, angle) VALUES (?, 'assets/images/imgFotoDompetHitam.png', ?, 'front')")
            ->execute([$rid, $admin['admin_id']]);
        logAdminActivity($pdo, (int) $admin['admin_id'], 'CREATE_INVENTORY', "Menambah barang inventaris $code ($itemName).", 'report', $rid);
        setFlash('success', "Barang inventaris $code ($itemName) berhasil ditambahkan.");
    } elseif ($act === 'update') {
        $rid = (int) ($_POST['report_id'] ?? 0);
        $itemName = trim($_POST['item_name'] ?? '');
        $catId = (int) ($_POST['category_id'] ?? 1);
        $loc = trim($_POST['location'] ?? '');
        $storage = trim($_POST['storage_location'] ?? '');
        $status = $_POST['status'] ?? 'published';
        $desc = trim($_POST['description'] ?? '');

        $pdo->prepare("UPDATE reports SET item_name = ?, category_id = ?, location = ?, storage_location = ?, status = ?, description = ? WHERE report_id = ?")
            ->execute([$itemName, $catId, $loc, $storage, $status, $desc, $rid]);
        logAdminActivity($pdo, (int) $admin['admin_id'], 'UPDATE_INVENTORY', "Memperbarui data barang #$rid ($itemName, status=$status).", 'report', $rid);
        setFlash('success', "Data barang #$rid berhasil diperbarui.");
    } elseif ($act === 'delete') {
        $rid = (int) ($_POST['report_id'] ?? 0);
        $reauthPw = $_POST['confirm_admin_password'] ?? '';
        if (!verifyAdminReauth($pdo, (int) $admin['admin_id'], $reauthPw)) {
            setFlash('danger', 'Verifikasi ulang password admin gagal. Penghapusan dibatalkan.');
            logAdminActivity($pdo, (int) $admin['admin_id'], 'REAUTH_FAILED', "Gagal verifikasi ulang saat mencoba menghapus inventaris #$rid.", 'report', $rid);
            redirect('admin/inventaris.php');
        }
        $pdo->prepare('DELETE FROM reports WHERE report_id = ?')->execute([$rid]);
        logAdminActivity($pdo, (int) $admin['admin_id'], 'DELETE_INVENTORY', "Menghapus barang inventaris #$rid.", 'report', $rid);
        setFlash('success', "Barang inventaris #$rid berhasil dihapus.");
    }
    redirect('admin/inventaris.php');
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY category_name ASC')->fetchAll();
$items = $pdo->query("
    SELECT r.*, c.category_name,
           (SELECT rp.photo_url FROM report_photos rp WHERE rp.report_id = r.report_id ORDER BY rp.photo_id ASC LIMIT 1) AS thumb_url
    FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    ORDER BY r.report_id DESC
")->fetchAll();

$pageTitle = 'Inventaris Barang';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Inventaris Barang</h1>
    <div class="small text-muted">Tambah, ubah, dan kelola seluruh data barang di sistem Lost &amp; Found.</div>
  </div>
  <button type="button" class="btn btn-campus-primary" data-bs-toggle="modal" data-bs-target="#addInvModal">
    <i class="bi bi-plus-lg me-1"></i> Tambah barang
  </button>
</div>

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
              <div><?= e($it['location']) ?></div>
              <div class="text-muted"><?= e($it['storage_location'] ?: '-') ?></div>
            </td>
            <td><?= renderStatusBadge($it['status']) ?></td>
            <td>
              <div class="d-flex gap-1">
                <button type="button" class="btn btn-campus-mist btn-sm" data-bs-toggle="modal" data-bs-target="#editInvModal<?= (int) $it['report_id'] ?>">Edit</button>
                <button type="button" class="btn btn-campus-danger btn-sm" data-bs-toggle="modal" data-bs-target="#delInvModal<?= (int) $it['report_id'] ?>">Hapus</button>
              </div>
            </td>
          </tr>

          <!-- Modal Edit Barang -->
          <div class="modal fade" id="editInvModal<?= (int) $it['report_id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content border-0 rounded-4 overflow-hidden">
                <div class="modal-accent-bar mt-2"></div>
                <div class="modal-header border-0 pb-0">
                  <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">Edit barang · <?= e($it['public_code']) ?></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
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
                          <?php foreach (['pending', 'verified', 'published', 'claim', 'returned', 'closed', 'rejected'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $it['status'] === $st ? 'selected' : '' ?>><?= e(statusMeta($st)['label']) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                    <div class="row g-2 mb-2">
                      <div class="col-6">
                        <label class="form-label small fw-semibold">Lokasi</label>
                        <input type="text" name="location" class="form-control" value="<?= e($it['location']) ?>" required>
                      </div>
                      <div class="col-6">
                        <label class="form-label small fw-semibold">Penyimpanan</label>
                        <input type="text" name="storage_location" class="form-control" value="<?= e($it['storage_location']) ?>">
                      </div>
                    </div>
                    <div>
                      <label class="form-label small fw-semibold">Deskripsi</label>
                      <textarea name="description" rows="2" class="form-control"><?= e($it['description']) ?></textarea>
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

          <!-- Modal Konfirmasi Hapus -->
          <div class="modal fade" id="delInvModal<?= (int) $it['report_id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
              <div class="modal-content border-0 rounded-4 overflow-hidden">
                <div class="modal-accent-bar mt-2" style="background: #dc3545;"></div>
                <div class="modal-body text-center p-4">
                  <h5 class="font-serif-display mb-2" style="color: var(--warna-ink);">Hapus barang?</h5>
                  <p class="small text-muted mb-3">Data <strong><?= e($it['item_name']) ?></strong> (<?= e($it['public_code']) ?>) akan dihapus permanen.</p>
                  <form method="post" class="text-start">
                    <?= csrfField() ?>
                    <input type="hidden" name="crud_action" value="delete">
                    <input type="hidden" name="report_id" value="<?= (int) $it['report_id'] ?>">
                    <div class="mb-3">
                      <label class="form-label small fw-bold text-danger">Konfirmasi Password Admin *</label>
                      <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Password Anda" required>
                    </div>
                    <div class="d-flex justify-content-center gap-2">
                      <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                      <button type="submit" class="btn btn-campus-danger btn-sm">Ya, Hapus</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah Barang -->
<div class="modal fade" id="addInvModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden">
      <div class="modal-accent-bar mt-2"></div>
      <div class="modal-header border-0 pb-0">
        <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">Tambah barang inventaris</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="crud_action" value="create">
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label small fw-semibold">Nama barang *</label>
            <input type="text" name="item_name" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Kategori *</label>
            <select name="category_id" class="form-select">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['category_id'] ?>"><?= e($cat['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small fw-semibold">Lokasi ditemukan *</label>
              <input type="text" name="location" class="form-control" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Lokasi penyimpanan</label>
              <input type="text" name="storage_location" class="form-control" value="Pos Induk">
            </div>
          </div>
          <div>
            <label class="form-label small fw-semibold">Deskripsi *</label>
            <textarea name="description" rows="2" class="form-control" required></textarea>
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
