<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

$catStats = $pdo->query("
    SELECT c.category_name, COUNT(r.report_id) AS total
    FROM categories c
    LEFT JOIN reports r ON r.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY total DESC
")->fetchAll();

$totalReports = (int) $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn();
$returnedCount = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status IN ('returned','closed')")->fetchColumn();

$pageTitle = 'Tentang Kami & Statistik';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="hero-banner-compact p-4 p-md-5 mb-4 animate-fade-up">
    <div class="small fw-semibold opacity-75 mb-1">TENTANG SISTEM</div>
    <h1 class="font-serif-display h2 mb-1">Campus Lost &amp; Found System</h1>
    <p class="mb-0 opacity-90 small">Sistem informasi terpusat Universitas Muhammadiyah Surakarta untuk pelaporan, pencarian, verifikasi, dan pengembalian barang di lingkungan kampus.</p>
  </div>

  <div class="row g-4 mb-4 animate-fade-up">
    <div class="col-md-6">
      <div class="campus-card p-4 h-100">
        <h2 class="font-serif-display h4 mb-3" style="color: var(--warna-ink);">Statistik Kategori Barang</h2>
        <canvas id="publicCategoryChart" height="220"></canvas>
      </div>
    </div>
    <div class="col-md-6">
      <div class="campus-card p-4 h-100 d-flex flex-column justify-content-between">
        <div>
          <h2 class="font-serif-display h4 mb-3" style="color: var(--warna-ink);">Ringkasan Operasional</h2>
          <div class="row g-3 mb-3">
            <div class="col-6">
              <div class="p-3 rounded-3 bg-light border">
                <div class="small text-muted">Total Laporan</div>
                <div class="fs-3 fw-bold" style="color: var(--warna-ink);"><?= $totalReports ?></div>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-3 bg-light border">
                <div class="small text-muted">Dikembalikan</div>
                <div class="fs-3 fw-bold text-success"><?= $returnedCount ?></div>
              </div>
            </div>
          </div>
          <p class="small text-muted mb-0">
            Dikembangkan untuk menggantikan pencatatan manual dan penyebaran informasi yang terpisah-pisah menjadi satu layanan terstruktur dengan verifikasi petugas keamanan kampus.
          </p>
        </div>
        <div class="mt-3 pt-3 border-top small text-muted">
          <strong>Tim Pengembang:</strong> Puput Akwatimah, Dian Saras Ramhatia, Umi Sari Fatchul Ulum, Vania Harimurti.
        </div>
      </div>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('publicCategoryChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($catStats, 'category_name')) ?>,
      datasets: [{
        label: 'Jumlah Laporan',
        data: <?= json_encode(array_map('intval', array_column($catStats, 'total'))) ?>,
        backgroundColor: ['#4071bd', '#388a8f', '#7366a1', '#8cadd9', '#31598f', '#c5d4e7'],
        borderRadius: 8
      }]
    },
    options: {
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
  });
});
</script>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
