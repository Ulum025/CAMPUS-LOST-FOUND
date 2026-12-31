<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

// Ambil 6 barang temuan & laporan kehilangan terbaru yang sudah dipublikasikan
$stmt = $pdo->query("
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
    ORDER BY published_at DESC, r.report_id DESC
    LIMIT 6
");
$foundItems = $stmt->fetchAll();

// Top 3 kategori/barang paling sering hilang (dari DB + fallback data analisis)
$topCategories = $pdo->query("
    SELECT c.category_name, COUNT(r.report_id) AS total
    FROM categories c
    LEFT JOIN reports r ON r.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY total DESC, c.category_id ASC
    LIMIT 3
")->fetchAll();

$pageTitle = 'Beranda Mahasiswa';
require __DIR__ . '/includes/header_student.php';
?>

<section class="hero-banner py-5">
  <div class="hero-wave-accent"></div>
  <div class="container py-2 position-relative">
    <div class="row align-items-center g-4">
      <div class="col-lg-7 animate-fade-up">
        <div class="small fw-semibold opacity-75 mb-2">Portal Mahasiswa</div>
        <h1 class="font-serif-display display-4 mb-3">Cari Barang Temuan</h1>
        <p class="fs-6 opacity-90 mb-4" style="max-width: 540px;">
          Portal resmi untuk melaporkan kehilangan, mencari barang temuan, dan mengajukan klaim barang di lingkungan kampus secara mudah dan terpercaya.
        </p>
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= e(url('lapor-hilang.php')) ?>" class="btn btn-light fw-semibold px-3 py-2 rounded-3" style="color: var(--warna-ink);">
            <i class="bi bi-plus-circle me-1"></i> Laporkan Kehilangan
          </a>
          <a href="<?= e(url('katalog.php')) ?>" class="btn btn-outline-light fw-semibold px-3 py-2 rounded-3">
            <i class="bi bi-search me-1"></i> Cari Barang
          </a>
        </div>
      </div>
      <div class="col-lg-5 text-center animate-fade-up" style="animation-delay: .1s;">
        <img src="<?= e(url('assets/images/imgIlustrasiTasUmsDanKotakLostFound.png')) ?>" alt="Ilustrasi Lost & Found UMS" class="img-fluid" style="max-height: 230px;">
      </div>
    </div>
  </div>
</section>

<section class="container mt-4">
  <!-- 3 Kartu Layanan Cepat -->
  <div class="row g-3 mb-5 animate-fade-up">
    <div class="col-md-4">
      <a href="<?= e(url('katalog.php')) ?>" class="text-decoration-none">
        <div class="campus-card campus-card-interactive p-3 d-flex align-items-center gap-3 h-100">
          <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background: var(--warna-cream); color: var(--warna-ink);">
            <i class="bi bi-search fs-5"></i>
          </div>
          <div>
            <div class="fw-bold" style="color: var(--warna-ink);">Cari Barang</div>
            <div class="small text-muted">Telusuri daftar barang temuan yang sudah diverifikasi petugas.</div>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-4">
      <a href="<?= e(url('lapor-hilang.php')) ?>" class="text-decoration-none">
        <div class="campus-card campus-card-interactive p-3 d-flex align-items-center gap-3 h-100">
          <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background: var(--warna-mist); color: var(--warna-ink);">
            <i class="bi bi-journal-plus fs-5"></i>
          </div>
          <div>
            <div class="fw-bold" style="color: var(--warna-ink);">Laporkan Kehilangan</div>
            <div class="small text-muted">Buat laporan barang hilang dengan data yang lengkap.</div>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-4">
      <a href="<?= e(url('katalog.php')) ?>" class="text-decoration-none">
        <div class="campus-card campus-card-interactive p-3 d-flex align-items-center gap-3 h-100">
          <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background: var(--warna-cream); color: var(--warna-ink);">
            <i class="bi bi-patch-check fs-5"></i>
          </div>
          <div>
            <div class="fw-bold" style="color: var(--warna-ink);">Ajukan Klaim</div>
            <div class="small text-muted">Ajukan pengambilan barang setelah diverifikasi petugas.</div>
          </div>
        </div>
      </a>
    </div>
  </div>

  <!-- Laporan & Barang Terbaru -->
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">
      <i class="bi bi-stars text-warning me-1"></i> Laporan &amp; Barang Terbaru
    </h2>
    <a href="<?= e(url('katalog.php')) ?>" class="text-decoration-none fw-semibold small" style="color: var(--warna-ink);">
      Lihat Semua &rarr;
    </a>
  </div>

  <div class="row g-4 mb-5">
    <?php foreach ($foundItems as $cardIndex => $item):
      $cardIcon = ($item['report_type'] ?? 'found') === 'lost' ? 'bi-search' : 'bi-box-seam';
      $showPublicCode = false;
      require __DIR__ . '/includes/item_card.php';
    endforeach; ?>
  </div>

  <!-- Barang yang Sering Hilang -->
  <div class="campus-card p-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h3 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Barang yang Sering Hilang</h3>
        <div class="small text-muted">Ringkasan kategori teratas di kampus</div>
      </div>
      <a href="<?= e(url('tentang.php')) ?>" class="btn btn-campus-secondary btn-sm">Lihat Statistik Lengkap &rarr;</a>
    </div>
    <div class="row g-3">
      <div class="col-lg-4">
        <div class="p-3 rounded-4 h-100" style="background: var(--warna-cream); border: 1px solid #f0e6c2;">
          <div class="fw-bold mb-1" style="color: var(--warna-ink);"><i class="bi bi-shield-exclamation me-1"></i> Yuk, lebih waspada!</div>
          <p class="small text-muted mb-0">Cek meja dan kursi sebelum pergi. Simpan dompet dan HP di saku tertutup, lalu pastikan tas sudah terkunci.</p>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="row g-3">
          <?php foreach ($topCategories as $i => $cat): ?>
            <div class="col-md-4">
              <div class="p-3 rounded-4 bg-light border h-100">
                <div class="small fw-bold text-primary">#<?= $i + 1 ?></div>
                <div class="fw-bold fs-6 mt-1" style="color: var(--warna-ink);"><?= e($cat['category_name']) ?></div>
                <div class="small text-muted"><?= (int) $cat['total'] ?> laporan tercatat</div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Alur Layanan -->
  <div class="flow-strip p-4 mb-4">
    <h3 class="font-serif-display h5 text-center mb-4" style="color: var(--warna-ink);">Alur Layanan Campus Lost &amp; Found</h3>
    <?php
    $steps = [
      ['1', 'Masuk Akun', 'Masuk menggunakan akun kampus Anda.'],
      ['2', 'Cari atau Laporkan', 'Cari barang temuan atau laporkan barang yang hilang.'],
      ['3', 'Verifikasi', 'Petugas memverifikasi data dan ciri barang.'],
      ['4', 'Disetujui', 'Jika data sesuai, status klaim disetujui.'],
      ['5', 'Ambil Barang', 'Ambil barang di Pos Lost & Found dengan identitas.'],
    ];
    ?>
    <ol class="clf-stepper clf-stepper-navy clf-stepper-wrap-sm">
      <?php foreach ($steps as $st): ?>
        <li class="clf-step is-done">
          <div class="clf-step-circle"><?= e($st[0]) ?></div>
          <div class="clf-step-label"><?= e($st[1]) ?></div>
          <div class="clf-step-desc"><?= e($st[2]) ?></div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>

  <!-- Banner CTA Menemukan Barang -->
  <div class="hero-banner-compact p-4 p-md-5 d-flex flex-column flex-md-row align-items-center justify-content-between gap-4">
    <div>
      <h3 class="font-serif-display h3 mb-2">Menemukan Barang?</h3>
      <p class="mb-3 opacity-90">Serahkan barang ke Pos Lost &amp; Found agar dapat dicatat oleh petugas dan dikembalikan kepada pemiliknya.</p>
      <a href="<?= e(url('panduan.php')) ?>" class="btn btn-light fw-semibold px-3 py-2 rounded-3" style="color: var(--warna-ink);">
        Serahkan Barang &rarr;
      </a>
    </div>
    <img src="<?= e(url('assets/images/imgIlustrasiTasUmsDanKotakLostFound.png')) ?>" alt="Serahkan Barang" style="max-height: 120px;">
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
