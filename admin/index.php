<?php
require_once __DIR__ . '/../config/app.php';
requireAdmin();
$pdo = getDbConnection();

// Hitung ringkasan statistik langsung dari database
$kpiLost = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE report_type = 'lost'")->fetchColumn();
$kpiFound = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE report_type = 'found'")->fetchColumn();
$kpiPending = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn();
$kpiPublished = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE report_type = 'found' AND status = 'published'")->fetchColumn();
$kpiClaims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'pending'")->fetchColumn();
$kpiReturned = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status IN ('returned','closed')")->fetchColumn();
$kpiReadyPickup = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'approved'")->fetchColumn();

$totalReports = max(1, $kpiLost + $kpiFound);

// Top 5 kategori / barang
$catRows = $pdo->query("
    SELECT c.category_name, COUNT(r.report_id) AS total
    FROM categories c
    LEFT JOIN reports r ON r.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY total DESC, c.category_id ASC
")->fetchAll();

// Lima barang yang paling sering dilaporkan
$topItems = $pdo->query("
    SELECT item_name, COUNT(*) AS cnt
    FROM reports
    GROUP BY item_name
    ORDER BY cnt DESC, MAX(created_at) DESC
    LIMIT 5
")->fetchAll();

// Tren bulanan 6 bulan terakhir
$trendRows = $pdo->query("
    SELECT DATE_FORMAT(report_date, '%Y-%m') AS ym,
           SUM(CASE WHEN report_type = 'lost' THEN 1 ELSE 0 END) AS lost_cnt,
           SUM(CASE WHEN report_type = 'found' THEN 1 ELSE 0 END) AS found_cnt
    FROM reports
    GROUP BY ym
    ORDER BY ym ASC
    LIMIT 6
")->fetchAll();

// Aktivitas laporan terbaru
$recentReports = $pdo->query("
    SELECT r.*, COALESCE(u.name, a.name, 'Petugas Pos') AS reporter_name, c.category_name
    FROM reports r
    LEFT JOIN users u ON u.user_id = r.user_id
    LEFT JOIN admins a ON a.admin_id = r.admin_id
    JOIN categories c ON c.category_id = r.category_id
    ORDER BY r.report_date DESC, r.report_id DESC
    LIMIT 6
")->fetchAll();

$pageTitle = 'Dasbor';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="admin-hero-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3 animate-fade-up">
  <div>
    <div class="small fw-semibold opacity-75 text-uppercase" style="font-size: 11px;">OPERASIONAL KAMPUS</div>
    <h1 class="font-serif-display h2 mb-1">Dasbor</h1>
    <p class="mb-0 small opacity-90">Pantau laporan, klaim, dan pengembalian barang di lingkungan kampus.</p>
  </div>
  <div class="bg-white text-dark fw-semibold px-3 py-2 rounded-3 small shadow-sm" style="color: var(--warna-ink) !important;">
    <i class="bi bi-calendar3 me-1"></i> <?= e(formatTanggal(date('Y-m-d'))) ?>
  </div>
</div>

<!-- 6 KPI Cards -->
<div class="row g-3 mb-4">
  <?php
  $kpis = [
    ['Laporan kehilangan', $kpiLost, 'Laporan tercatat', 'bi-journal-text', '#4071bd', 'admin/laporan-hilang.php'],
    ['Barang ditemukan', $kpiFound, 'Laporan penemuan', 'bi-box-seam', '#388a8f', 'admin/laporan-temuan.php'],
    ['Verifikasi tertunda', $kpiPending, 'Menunggu peninjauan', 'bi-hourglass-split', '#d97706', 'admin/verifikasi-laporan.php'],
    ['Barang dipublikasikan', $kpiPublished, 'Siap dilihat mahasiswa', 'bi-eye', '#31598f', 'admin/inventaris.php'],
    ['Klaim masuk', $kpiClaims, 'Menunggu pemeriksaan', 'bi-chat-square-text', '#7366a1', 'admin/verifikasi-klaim.php'],
    ['Barang dikembalikan', $kpiReturned, 'Diserahkan ke pemilik', 'bi-check2-circle', '#1e7e34', 'admin/pengembalian.php'],
  ];
  foreach ($kpis as $idx => $k): ?>
    <div class="col-6 col-md-4 col-xl-2 animate-fade-up" style="animation-delay: <?= number_format($idx * 0.06, 2) ?>s;">
      <a href="<?= e(url($k[5])) ?>" class="stat-kpi-card h-100">
        <div class="stat-kpi-bar" style="background-color: <?= e($k[4]) ?>;"></div>
        <div class="d-flex justify-content-between align-items-start">
          <div class="fs-3 fw-bold" style="color: var(--warna-ink);" data-count-up="<?= (int) $k[1] ?>"><?= (int) $k[1] ?></div>
          <span class="stat-kpi-icon rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; background: var(--warna-mist); color: <?= e($k[4]) ?>;">
            <i class="bi <?= e($k[3]) ?>"></i>
          </span>
        </div>
        <div class="fw-semibold small mt-1" style="color: var(--warna-ink);"><?= e($k[0]) ?></div>
        <div class="text-muted" style="font-size: 11.5px;"><?= e($k[2]) ?></div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<!-- Analytics Row -->
<div class="campus-card p-4 mb-4 animate-fade-up" style="animation-delay: .18s;">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <div class="small fw-semibold text-uppercase text-muted" style="font-size: 11px;">ANALITIK KEHILANGAN</div>
      <h2 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Lost Item Analytics</h2>
    </div>
    <div class="px-3 py-2 rounded-3" style="background: var(--warna-cream); border: 1px solid #f0e6c2;">
      <strong class="fs-5" style="color: var(--warna-ink);" data-count-up="<?= $kpiLost + $kpiFound ?>"><?= $kpiLost + $kpiFound ?></strong>
      <span class="small text-muted ms-1">total laporan tercatat</span>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="p-3 rounded-4 border h-100">
        <h3 class="font-serif-display h5 mb-1" style="color: var(--warna-ink);">Barang Terbanyak Dilaporkan</h3>
        <p class="small text-muted mb-3">Distribusi berdasarkan data laporan di database.</p>
        <?php foreach ($topItems as $idx => $ti):
          $pct = round(((int) $ti['cnt'] / $totalReports) * 100, 1);
          $barWidth = min(100, max(8, $pct));
        ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between small mb-1">
              <span class="fw-semibold"><?= ($idx + 1) . '. ' . e($ti['item_name']) ?></span>
              <span class="text-muted"><?= (int) $ti['cnt'] ?> laporan &middot; <?= $pct ?>%</span>
            </div>
            <div class="progress" style="height: 8px; background: var(--warna-mist);">
              <div class="progress-bar progress-bar-animated-fill" data-progress-target="<?= e((string) $barWidth) ?>" style="background-color: var(--warna-blue);"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="p-3 rounded-4 border h-100">
        <h3 class="font-serif-display h5 mb-1" style="color: var(--warna-ink);">Statistik Kategori Barang</h3>
        <p class="small text-muted mb-3">Jumlah laporan menurut kategori barang.</p>
        <div class="row align-items-center">
          <div class="col-sm-6">
            <canvas id="adminCategoryChart" height="190"></canvas>
          </div>
          <div class="col-sm-6">
            <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
              <?php foreach ($catRows as $cr): ?>
                <li class="d-flex justify-content-between">
                  <span class="text-muted"><?= e($cr['category_name']) ?></span>
                  <strong style="color: var(--warna-ink);"><?= (int) $cr['total'] ?></strong>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Tren & Antrean Tindakan -->
<div class="row g-4 mb-4 animate-fade-up">
  <div class="col-lg-8">
    <div class="campus-card p-4 h-100">
      <h3 class="font-serif-display h5 mb-1" style="color: var(--warna-ink);">Tren laporan</h3>
      <p class="small text-muted mb-3">Perbandingan laporan hilang dan barang ditemukan per bulan.</p>
      <canvas id="adminTrendChart" height="120"></canvas>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="campus-card p-4 h-100">
      <h3 class="font-serif-display h5 mb-1" style="color: var(--warna-ink);">Antrean tindakan</h3>
      <p class="small text-muted mb-3">Prioritas untuk tim keamanan</p>

      <div class="d-flex flex-column gap-2">
        <a href="<?= e(url('admin/verifikasi-laporan.php')) ?>" class="p-3 rounded-3 border text-decoration-none d-flex justify-content-between align-items-center bg-light">
          <div>
            <div class="fw-semibold small" style="color: var(--warna-ink);">Verifikasi laporan</div>
            <div class="text-muted" style="font-size: 11.5px;">Tinjau laporan masuk</div>
          </div>
          <span class="badge rounded-pill text-bg-danger"><?= $kpiPending ?></span>
        </a>

        <a href="<?= e(url('admin/verifikasi-klaim.php')) ?>" class="p-3 rounded-3 border text-decoration-none d-flex justify-content-between align-items-center bg-light">
          <div>
            <div class="fw-semibold small" style="color: var(--warna-ink);">Verifikasi klaim</div>
            <div class="text-muted" style="font-size: 11.5px;">Periksa bukti kepemilikan</div>
          </div>
          <span class="badge rounded-pill text-bg-warning"><?= $kpiClaims ?></span>
        </a>

        <a href="<?= e(url('admin/pengembalian.php')) ?>" class="p-3 rounded-3 border text-decoration-none d-flex justify-content-between align-items-center bg-light">
          <div>
            <div class="fw-semibold small" style="color: var(--warna-ink);">Pengambilan barang</div>
            <div class="text-muted" style="font-size: 11.5px;">Menunggu serah terima</div>
          </div>
          <span class="badge rounded-pill text-bg-primary"><?= $kpiReadyPickup ?></span>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Aktivitas Laporan Terbaru -->
<div class="campus-card p-4 animate-fade-up">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h3 class="font-serif-display h5 mb-0" style="color: var(--warna-ink);">Aktivitas laporan terbaru</h3>
      <div class="small text-muted">Laporan terbaru yang masuk ke sistem.</div>
    </div>
    <a href="<?= e(url('admin/verifikasi-laporan.php')) ?>" class="btn btn-campus-secondary btn-sm">Lihat semua laporan</a>
  </div>

  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light small text-muted">
        <tr>
          <th>ID laporan</th>
          <th>Nama barang</th>
          <th>Jenis</th>
          <th>Lokasi</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentReports as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['public_code'] ?? '#' . $r['report_id']) ?></td>
            <td>
              <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></div>
              <div class="small text-muted"><?= e($r['reporter_name']) ?></div>
            </td>
            <td><?= $r['report_type'] === 'lost' ? 'Hilang' : 'Ditemukan' ?></td>
            <td><?= renderLocationChips($r['location']) ?></td>
            <td><?= e(formatTanggal($r['report_date'])) ?></td>
            <td><?= renderStatusBadge($r['status']) ?></td>
            <td>
              <a href="<?= e(url($r['report_type'] === 'lost' ? 'admin/laporan-hilang.php' : 'admin/laporan-temuan.php')) ?>" class="btn btn-campus-mist btn-sm">Detail</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const catCtx = document.getElementById('adminCategoryChart');
  if (catCtx) {
    new Chart(catCtx, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($catRows, 'category_name')) ?>,
        datasets: [{
          data: <?= json_encode(array_map('intval', array_column($catRows, 'total'))) ?>,
          backgroundColor: ['#4071bd', '#388a8f', '#7366a1', '#8cadd9', '#ffd166', '#c5d4e7'],
          borderWidth: 2
        }]
      },
      options: { plugins: { legend: { display: false } }, cutout: '65%', animation: { duration: 900, easing: 'easeOutQuart' } }
    });
  }

  const trendCtx = document.getElementById('adminTrendChart');
  if (trendCtx) {
    new Chart(trendCtx, {
      type: 'line',
      data: {
        labels: <?= json_encode(array_column($trendRows, 'ym')) ?>,
        datasets: [
          {
            label: 'Hilang',
            data: <?= json_encode(array_map('intval', array_column($trendRows, 'lost_cnt'))) ?>,
            borderColor: '#388a8f',
            backgroundColor: 'rgba(56,138,143,0.12)',
            fill: true,
            tension: 0.35
          },
          {
            label: 'Ditemukan',
            data: <?= json_encode(array_map('intval', array_column($trendRows, 'found_cnt'))) ?>,
            borderColor: '#b7791f',
            backgroundColor: 'rgba(183,121,31,0.08)',
            fill: true,
            tension: 0.35
          }
        ]
      },
      options: { scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }, animation: { duration: 900, easing: 'easeOutQuart' } }
    });
  }
});
</script>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
