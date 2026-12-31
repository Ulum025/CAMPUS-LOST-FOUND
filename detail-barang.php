<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT r.*, c.category_name
    FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    WHERE r.report_id = ? AND r.report_type IN ('found', 'lost')
    LIMIT 1
");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    setFlash('warning', 'Barang atau laporan tidak ditemukan.');
    redirect('katalog.php');
}

$isLost = $item['report_type'] === 'lost';
$isPublicStatus = in_array($item['status'], ['published', 'claim', 'returned', 'closed'], true);
$curStudent = currentStudent();
$isOwner = $curStudent && !empty($item['user_id']) && (int) $curStudent['user_id'] === (int) $item['user_id'];
if (!$isPublicStatus && !isAdmin() && !$isOwner) {
    setFlash('warning', 'Postingan ini belum dipublikasikan.');
    redirect('katalog.php');
}

$photosStmt = $pdo->prepare('SELECT * FROM report_photos WHERE report_id = ? ORDER BY FIELD(angle, "front", "back", "side", "detail"), photo_id ASC');
$photosStmt->execute([$id]);
$photos = $photosStmt->fetchAll();

if (empty($photos)) {
    $photos = [
        ['photo_url' => 'assets/images/imgFotoDompetHitam.png', 'angle' => 'front'],
    ];
}

$angleLabels = [
    'front' => 'Depan',
    'back' => 'Belakang',
    'side' => 'Samping',
    'detail' => 'Detail',
];

$pageTitle = $item['item_name'] . ' · Detail Barang';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="mb-3 animate-fade-up">
    <a href="<?= e(url('katalog.php')) ?>" class="btn btn-campus-secondary btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog
    </a>
  </div>

  <div class="campus-card p-4 p-md-5 animate-fade-up">
    <div class="row g-4 align-items-start">
      <!-- Galeri Foto -->
      <div class="col-lg-6">
        <div class="position-relative rounded-4 overflow-hidden mb-3" style="background: var(--warna-mist); height: 360px;">
          <img id="galleryMainImg"
               src="<?= e(url($photos[0]['photo_url'])) ?>"
               alt="<?= e($item['item_name']) ?>"
               class="w-100 h-100 object-fit-contain gallery-stage-img p-2">
          <button type="button" class="btn btn-light btn-sm position-absolute top-0 end-0 m-3 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#zoomGalleryModal">
            <i class="bi bi-arrows-fullscreen me-1"></i> Perbesar
          </button>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex gap-2">
            <?php foreach ($photos as $idx => $p): ?>
              <button type="button"
                      class="btn btn-sm <?= $idx === 0 ? 'bg-warning-subtle fw-bold' : 'btn-campus-mist' ?>"
                      data-gallery-angle="<?= e($p['angle']) ?>"
                      data-photo-src="<?= e(url($p['photo_url'])) ?>"
                      data-photo-index="<?= $idx + 1 ?>"
                      data-photo-total="<?= count($photos) ?>">
                <?= e($angleLabels[$p['angle']] ?? ucfirst($p['angle'])) ?>
              </button>
            <?php endforeach; ?>
          </div>
          <span id="galleryCounter" class="small fw-semibold text-muted">
            1 dari <?= count($photos) ?> &middot; Foto referensi
          </span>
        </div>
      </div>

      <!-- Informasi Barang -->
      <div class="col-lg-6">
        <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
          <span class="badge rounded-pill d-inline-flex align-items-center gap-1" style="<?= $isLost ? 'background:#FCE0E0; color:#A52828;' : 'background:#DCEAFF; color:#2455A0;' ?>">
            <i class="bi <?= $isLost ? 'bi-exclamation-circle' : 'bi-box-seam' ?>"></i>
            <?= $isLost ? 'Laporan Kehilangan' : 'Barang Temuan' ?>
          </span>
          <span class="badge rounded-pill text-bg-light border"><?= e($item['public_code'] ?? (($isLost ? 'LST-' : 'FND-') . $item['report_id'])) ?></span>
          <?= renderStatusBadge($item['status']) ?>
        </div>

        <h1 class="font-serif-display h2 mb-2" style="color: var(--warna-ink);"><?= e($item['item_name']) ?></h1>
        <p class="text-muted mb-4"><?= nl2br(e($item['description'])) ?></p>

        <div class="row g-3 mb-4">
          <div class="col-sm-6">
            <div class="p-3 rounded-3 bg-light border h-100">
              <div class="small text-muted">Kategori</div>
              <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($item['category_name']) ?></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="p-3 rounded-3 bg-light border h-100">
              <div class="small text-muted mb-1"><?= $isLost ? 'Lokasi terakhir terlihat' : 'Lokasi ditemukan' ?></div>
              <?= renderLocationChips($item['location']) ?>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="p-3 rounded-3 bg-light border h-100">
              <div class="small text-muted"><?= $isLost ? 'Tanggal hilang' : 'Tanggal ditemukan' ?></div>
              <div class="fw-semibold" style="color: var(--warna-ink);"><?= e(formatTanggal($item['report_date'])) ?></div>
            </div>
          </div>
          <?php if (!$isLost): ?>
            <div class="col-sm-6">
              <div class="p-3 rounded-3 bg-light border h-100">
                <div class="small text-muted">Lokasi penyimpanan</div>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($item['storage_location'] ?: 'Pos Induk Kampus 1') ?></div>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($isLost): ?>
          <div class="p-3 rounded-3 mb-4" style="background: var(--warna-cream); border: 1px solid #f0e6c2;">
            <div class="small fw-semibold mb-1" style="color: var(--warna-ink);">
              <i class="bi bi-info-circle me-1"></i> Menemukan Barang Ini?
            </div>
            <div class="small text-muted">
              Jika Anda menemukan barang dengan ciri di atas, silakan serahkan ke Pos Induk Kampus 1 agar petugas dapat memverifikasi dan mengembalikannya kepada pemilik.
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('panduan.php')) ?>" class="btn btn-campus-primary px-4">
              <i class="bi bi-geo-alt me-1"></i> Panduan Menyerahkan Barang
            </a>
            <a href="<?= e(url('katalog.php')) ?>" class="btn btn-campus-secondary">Lihat Semua di Katalog</a>
          </div>
        <?php else: ?>
          <div class="p-3 rounded-3 mb-4" style="background: var(--warna-cream); border: 1px solid #f0e6c2;">
            <div class="small fw-semibold mb-1" style="color: var(--warna-ink);">
              <i class="bi bi-shield-lock me-1"></i> Catatan Verifikasi Kepemilikan
            </div>
            <div class="small text-muted">
              Ciri-ciri khusus barang disimpan secara privat oleh petugas untuk mencocokkan bukti kepemilikan saat Anda mengajukan klaim.
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <?php
            $myActiveClaimStatus = null;
            $curUser = currentUser();
            if ($curUser && ($curUser['role'] ?? '') === 'student') {
                $acStmt = $pdo->prepare("SELECT claim_status FROM claims WHERE report_id = ? AND user_id = ? AND claim_status IN ('pending','approved') LIMIT 1");
                $acStmt->execute([$item['report_id'], $curUser['user_id']]);
                $myActiveClaimStatus = $acStmt->fetchColumn() ?: null;
            }
            ?>
            <?php if ($item['status'] === 'returned' || $item['status'] === 'closed'): ?>
              <button class="btn btn-secondary" disabled>Barang Sudah Dikembalikan</button>
            <?php elseif ($myActiveClaimStatus === 'approved'): ?>
              <a href="<?= e(url('jadwal-pengambilan.php')) ?>" class="btn btn-campus-primary px-4">
                <i class="bi bi-calendar-check me-1"></i> Klaim Disetujui &middot; Lihat Jadwal
              </a>
            <?php elseif ($myActiveClaimStatus === 'pending'): ?>
              <a href="<?= e(url('aktivitas.php')) ?>" class="btn btn-campus-secondary px-4">
                <i class="bi bi-hourglass-split me-1"></i> Klaim Sedang Diverifikasi
              </a>
            <?php else: ?>
              <a href="<?= e(url('ajukan-klaim.php?id=' . $item['report_id'])) ?>" class="btn btn-campus-primary px-4">
                <i class="bi bi-patch-check me-1"></i> Ajukan Klaim Barang Ini
              </a>
            <?php endif; ?>
            <a href="<?= e(url('panduan.php')) ?>" class="btn btn-campus-secondary">Lihat Panduan Pengambilan</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Modal Zoom Galeri (sesuai Galeri mahasiswa · Tampilan per sudut) -->
<div class="modal fade" id="zoomGalleryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden">
      <div class="modal-accent-bar mt-2"></div>
      <div class="modal-header border-0 pb-0 justify-content-between align-items-start gap-2">
        <div>
          <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;"><?= $isLost ? 'GALERI LAPORAN KEHILANGAN' : 'GALERI BARANG TEMUAN' ?></div>
          <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($item['item_name']) ?></h5>
        </div>
        <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="rounded-4 overflow-hidden text-center p-2" style="background: var(--warna-mist);">
          <img id="modalZoomImg" src="<?= e(url($photos[0]['photo_url'])) ?>" alt="<?= e($item['item_name']) ?>" class="img-fluid rounded-3" style="max-height: 440px; object-fit: contain;">
        </div>
        <div class="d-flex justify-content-center gap-2 mt-3">
          <?php foreach ($photos as $p): ?>
            <button type="button" class="btn btn-campus-mist btn-sm" onclick="document.getElementById('modalZoomImg').src='<?= e(url($p['photo_url'])) ?>'">
              <?= e($angleLabels[$p['angle']] ?? ucfirst($p['angle'])) ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
