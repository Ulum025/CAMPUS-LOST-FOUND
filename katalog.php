<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

$q = trim($_GET['q'] ?? '');
$jenis = trim($_GET['jenis'] ?? '');
if (!in_array($jenis, ['found', 'lost'], true)) {
    $jenis = '';
}
$catId = (int) ($_GET['kategori'] ?? 0);
$lokasi = trim($_GET['lokasi'] ?? '');
$tanggal = trim($_GET['tanggal'] ?? '');

$categories = $pdo->query('SELECT * FROM categories ORDER BY category_name ASC')->fetchAll();
$locations = $pdo->query("SELECT DISTINCT location FROM reports WHERE report_type IN ('found','lost') AND status IN ('published','claim') ORDER BY location ASC")->fetchAll(PDO::FETCH_COLUMN);

$sql = "
    SELECT r.*, c.category_name,
           (SELECT rp.photo_url FROM report_photos rp WHERE rp.report_id = r.report_id ORDER BY rp.photo_id ASC LIMIT 1) AS thumb_url,
           COALESCE(
               (SELECT MAX(v.verified_at)
                FROM verifications v
                WHERE v.report_id = r.report_id
                  AND v.verification_type = 'report'
                  AND v.verification_status = 'approved'),
               r.created_at
           ) AS published_at
    FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    WHERE r.report_type IN ('found', 'lost') AND r.status IN ('published', 'claim')
";
$params = [];

if ($jenis !== '') {
    $sql .= ' AND r.report_type = ?';
    $params[] = $jenis;
}
if ($q !== '') {
    $sql .= ' AND (r.item_name LIKE ? OR r.description LIKE ? OR r.public_code LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($catId > 0) {
    $sql .= ' AND r.category_id = ?';
    $params[] = $catId;
}
if ($lokasi !== '') {
    $sql .= ' AND r.location = ?';
    $params[] = $lokasi;
}
if ($tanggal !== '') {
    $sql .= ' AND DATE(r.report_date) = ?';
    $params[] = $tanggal;
}
$sql .= ' ORDER BY published_at DESC, r.report_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$pageTitle = 'Temukan Barang';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="hero-banner-compact p-4 p-md-5 mb-4 d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 animate-fade-up">
    <div>
      <div class="small fw-semibold opacity-75 mb-1">KATALOG KAMPUS</div>
      <h1 class="font-serif-display h2 mb-1">Temukan barang</h1>
      <p class="mb-0 opacity-90 small">Telusuri barang temuan dan laporan kehilangan yang telah diverifikasi serta dipublikasikan petugas.</p>
    </div>
    <img src="<?= e(url('assets/images/imgIlustrasiTasUmsDanKotakLostFound.png')) ?>" alt="Katalog" style="max-height: 100px;">
  </div>

  <!-- Filter Bar -->
  <form method="get" action="<?= e(url('katalog.php')) ?>" class="campus-card p-3 p-md-4 mb-4 animate-fade-up">
    <div class="row g-3 align-items-end">
      <div class="col-md-6 col-lg-3">
        <label class="form-label small fw-semibold">Nama barang</label>
        <input type="text" name="q" class="form-control" placeholder="Contoh: dompet hitam" value="<?= e($q) ?>">
      </div>
      <div class="col-md-6 col-lg-2">
        <label class="form-label small fw-semibold">Jenis</label>
        <select name="jenis" class="form-select">
          <option value="">Semua jenis</option>
          <option value="found" <?= $jenis === 'found' ? 'selected' : '' ?>>Barang Ditemukan</option>
          <option value="lost" <?= $jenis === 'lost' ? 'selected' : '' ?>>Barang Hilang</option>
        </select>
      </div>
      <div class="col-md-4 col-lg-2">
        <label class="form-label small fw-semibold">Kategori</label>
        <select name="kategori" class="form-select">
          <option value="0">Semua kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>" <?= $catId === (int) $cat['category_id'] ? 'selected' : '' ?>>
              <?= e($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 col-lg-3">
        <label class="form-label small fw-semibold">Lokasi</label>
        <select name="lokasi" class="form-select">
          <option value="">Semua lokasi</option>
          <?php foreach ($locations as $loc): ?>
            <option value="<?= e($loc) ?>" <?= $lokasi === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 col-lg-2">
        <label class="form-label small fw-semibold">Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="<?= e($tanggal) ?>">
      </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
      <div class="small text-muted">
        <strong><?= count($items) ?></strong> laporan &amp; barang ditemukan &middot; diurutkan dari yang terbaru dipublikasikan
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(url('katalog.php')) ?>" class="btn btn-campus-secondary btn-sm">Reset filter</a>
        <button type="submit" class="btn btn-campus-primary btn-sm px-3">
          <i class="bi bi-funnel me-1"></i> Terapkan Filter
        </button>
      </div>
    </div>
  </form>

  <!-- Grid Hasil -->
  <?php if (empty($items)): ?>
    <div class="campus-card p-5 text-center mb-4">
      <i class="bi bi-inbox fs-1 text-muted"></i>
      <h4 class="font-serif-display mt-2">Tidak ada barang atau laporan yang cocok</h4>
      <p class="text-muted small mb-3">Coba ubah kata kunci atau reset filter, atau buat laporan kehilangan agar petugas dapat membantu melacak.</p>
      <a href="<?= e(url('lapor-hilang.php')) ?>" class="btn btn-campus-primary btn-sm">Laporkan Kehilangan</a>
    </div>
  <?php else: ?>
    <div class="row g-4 mb-4">
      <?php foreach ($items as $cardIndex => $item):
        $cardIcon = ($item['report_type'] ?? 'found') === 'lost' ? 'bi-search' : 'bi-tag';
        $showPublicCode = true;
        require __DIR__ . '/includes/item_card.php';
      endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="campus-card p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span class="fw-semibold" style="color: var(--warna-ink);">Belum menemukan barang Anda?</span>
    <a href="<?= e(url('lapor-hilang.php')) ?>" class="btn btn-campus-secondary btn-sm">Laporkan kehilangan</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
