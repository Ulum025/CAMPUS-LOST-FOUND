<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

$q = trim($_GET['q'] ?? '');
$dateFilter = trim($_GET['tanggal'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT hr.*,
           r.item_name, r.public_code, r.location, r.storage_location, r.description,
           c.category_name,
           u.name AS owner_name, u.nim AS owner_nim, u.email AS owner_email,
           a.name AS admin_name, a.jabatan AS admin_jabatan,
           cl.claim_description, cl.pickup_location
    FROM handover_records hr
    JOIN reports r ON r.report_id = hr.item_id
    JOIN categories c ON c.category_id = r.category_id
    JOIN users u ON u.user_id = hr.recipient_id
    JOIN admins a ON a.admin_id = hr.admin_id
    JOIN claims cl ON cl.claim_id = hr.claim_id
    WHERE 1=1
";
$params = [];

if ($q !== '') {
    $sql .= " AND (r.item_name LIKE ? OR u.name LIKE ? OR COALESCE(u.nim, '') LIKE ? OR r.public_code LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($dateFilter !== '') {
    $sql .= ' AND DATE(hr.handover_date) = ?';
    $params[] = $dateFilter;
}
if ($statusFilter !== '' && in_array($statusFilter, ['returned', 'closed'], true)) {
    $sql .= ' AND hr.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY hr.handover_date DESC, hr.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Ekspor CSV laporan pengembalian
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="riwayat-pengembalian-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Kode Barang', 'Nama Barang', 'Kategori', 'Nama Pemilik', 'NIM', 'Tanggal Pengembalian', 'Identitas', 'Admin Penyerah', 'Status', 'Catatan']);
    foreach ($records as $idx => $rec) {
        fputcsv($out, [
            $idx + 1,
            $rec['public_code'],
            $rec['item_name'],
            $rec['category_name'],
            $rec['owner_name'],
            $rec['owner_nim'],
            $rec['handover_date'],
            $rec['identity_type'],
            $rec['admin_name'],
            statusMeta($rec['status'])['label'],
            $rec['admin_notes'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

$exportUrl = 'riwayat-pengembalian.php?' . http_build_query(array_filter([
    'q' => $q,
    'tanggal' => $dateFilter,
    'status' => $statusFilter,
    'export' => 'csv',
]));

$pageTitle = 'Riwayat Pengembalian';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: #2F3185;">Riwayat Pengembalian Barang</h1>
    <div class="small text-muted">Arsip bukti serah terima, identitas penerima, dan petugas yang menyerahkan barang.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('admin/pengembalian.php')) ?>" class="btn btn-campus-secondary btn-sm">&larr; Antrean Pengembalian</a>
    <a href="<?= e(url('admin/' . $exportUrl)) ?>" class="btn btn-campus-primary btn-sm" style="background:#1CBDB3; border-color:#1CBDB3; color:#0d4a46;">
      <i class="bi bi-download me-1"></i> Ekspor CSV
    </a>
  </div>
</div>

<!-- Filter & Pencarian -->
<form method="get" class="campus-card p-3 mb-4 animate-fade-up">
  <div class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label small fw-semibold mb-1">Cari barang / nama / NIM</label>
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Contoh: Dompet / Raka / L300..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold mb-1">Tanggal pengembalian</label>
      <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($dateFilter) ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold mb-1">Status</label>
      <select name="status" class="form-select form-select-sm">
        <option value="">Semua status</option>
        <option value="returned" <?= $statusFilter === 'returned' ? 'selected' : '' ?>>Dikembalikan</option>
        <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Ditutup</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-campus-primary btn-sm flex-grow-1" style="background:#2F3185; border-color:#2F3185;">Filter</button>
      <a href="<?= e(url('admin/riwayat-pengembalian.php')) ?>" class="btn btn-campus-secondary btn-sm">Reset</a>
    </div>
  </div>
</form>

<div class="campus-card p-4 animate-fade-up">
  <?php if (empty($records)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-archive fs-1"></i>
      <p class="mt-2 mb-0 small"><?= ($q !== '' || $dateFilter !== '' || $statusFilter !== '') ? 'Tidak ada riwayat serah terima yang sesuai dengan filter pencarian.' : 'Belum ada riwayat serah terima yang tersimpan.' ?></p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0 small">
        <thead class="table-light text-muted">
          <tr>
            <th>No</th>
            <th>Nama Barang</th>
            <th>Nama Pemilik</th>
            <th>NIM</th>
            <th>Tanggal Pengembalian</th>
            <th>Admin Penyerah</th>
            <th>Foto Bukti</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $idx => $rec): ?>
            <tr>
              <td class="fw-semibold"><?= $idx + 1 ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($rec['item_name']) ?></div>
                <div class="text-muted"><?= e($rec['public_code']) ?> &middot; <?= e($rec['category_name']) ?></div>
              </td>
              <td><?= e($rec['owner_name']) ?></td>
              <td><?= e($rec['owner_nim'] ?: '-') ?></td>
              <td><?= e(date('d M Y, H:i', strtotime($rec['handover_date']))) ?></td>
              <td><?= e($rec['admin_name']) ?></td>
              <td>
                <img src="<?= e(handoverDocUrl((int) $rec['id'], 'handover')) ?>" alt="Bukti" class="rounded-2 border" style="width: 48px; height: 48px; object-fit: cover;">
              </td>
              <td><?= renderStatusBadge($rec['status']) ?></td>
              <td>
                <button type="button" class="btn btn-campus-mist btn-sm" data-bs-toggle="modal" data-bs-target="#handoverDetailModal<?= (int) $rec['id'] ?>">
                  Detail
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php foreach ($records as $rec):
  $recId = (int) $rec['id'];
  $recPhotos = parseHandoverPhotos($rec['handover_photo']);
  $recIdExt = $recPhotos['identity_photo'] ? strtolower(pathinfo($recPhotos['identity_photo'], PATHINFO_EXTENSION)) : '';
?>
  <!-- Modal Detail Laporan Serah Terima -->
  <div class="modal fade" id="handoverDetailModal<?= $recId ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2" style="background: #1CBDB3;"></div>
        <div class="modal-header border-0 pb-1">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <span class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">ARSIP SERAH TERIMA &middot; <?= e($rec['public_code']) ?></span>
              <?= renderStatusBadge($rec['status']) ?>
            </div>
            <h5 class="font-serif-display modal-title mb-0" style="color: #2F3185;"><?= e($rec['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body pt-2 pb-4">
          <div class="row g-3">
            <div class="col-md-6">
              <div class="small fw-semibold mb-1" style="color: var(--warna-ink);">Foto Pemilik Memegang Barang</div>
              <div class="rounded-4 border overflow-hidden text-center p-2 mb-3" style="background: var(--warna-mist);">
                <a href="<?= e(handoverDocUrl($recId, 'handover')) ?>" target="_blank" rel="noopener">
                  <img src="<?= e(handoverDocUrl($recId, 'handover')) ?>" alt="Foto dokumentasi serah terima" class="img-fluid rounded-3" style="max-height: 220px; object-fit: contain;">
                </a>
              </div>
              <div class="small fw-semibold mb-1" style="color: var(--warna-ink);">Dokumen Identitas (<?= e($rec['identity_type']) ?>)</div>
              <div class="rounded-4 border overflow-hidden text-center p-2" style="background: var(--warna-mist); min-height: 110px; display:flex; align-items:center; justify-content:center;">
                <?php if ($recPhotos['identity_photo']): ?>
                  <?php if ($recIdExt === 'pdf'): ?>
                    <a href="<?= e(handoverDocUrl($recId, 'identity')) ?>" target="_blank" rel="noopener" class="btn btn-campus-secondary btn-sm">
                      <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Buka <?= e($rec['identity_type']) ?> (PDF)
                    </a>
                  <?php else: ?>
                    <a href="<?= e(handoverDocUrl($recId, 'identity')) ?>" target="_blank" rel="noopener">
                      <img src="<?= e(handoverDocUrl($recId, 'identity')) ?>" alt="Dokumen identitas" class="img-fluid rounded-3" style="max-height: 180px; object-fit: contain;">
                    </a>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="small text-muted">Dokumen identitas belum dilampirkan</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-md-6 small d-flex flex-column gap-2">
              <div class="p-2 px-3 rounded-3 bg-light border">
                <div class="text-muted">Penerima (Mahasiswa)</div>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($rec['owner_name']) ?> (NIM: <?= e($rec['owner_nim'] ?: '-') ?>)</div>
                <div class="text-muted"><?= e($rec['owner_email']) ?></div>
              </div>
              <div class="p-2 px-3 rounded-3 bg-light border">
                <div class="text-muted">Identitas yang Diperiksa</div>
                <div class="fw-semibold" style="color: #126B65;"><i class="bi bi-patch-check-fill me-1"></i><?= e($rec['identity_type']) ?> Asli (Terverifikasi)</div>
              </div>
              <div class="p-2 px-3 rounded-3 bg-light border">
                <div class="text-muted">Waktu &amp; Lokasi Serah Terima</div>
                <div class="fw-semibold"><?= e(date('d M Y, H:i', strtotime($rec['handover_date']))) ?> WIB</div>
                <div class="text-muted"><?= e($rec['pickup_location'] ?: ($rec['storage_location'] ?: 'Pos Induk Kampus 1')) ?></div>
              </div>
              <div class="p-2 px-3 rounded-3 bg-light border">
                <div class="text-muted">Admin Bertugas</div>
                <div class="fw-semibold"><?= e($rec['admin_name']) ?> (<?= e($rec['admin_jabatan']) ?>)</div>
              </div>
              <?php if (!empty($rec['admin_notes'])): ?>
                <div class="p-2 px-3 rounded-3 bg-light border">
                  <div class="text-muted">Catatan Tambahan</div>
                  <div><?= nl2br(e($rec['admin_notes'])) ?></div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
