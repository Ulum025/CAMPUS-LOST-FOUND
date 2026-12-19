<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Panduan & Pengambilan';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="hero-banner-compact p-4 p-md-5 mb-4 animate-fade-up">
    <div class="small fw-semibold opacity-75 mb-1">INFORMASI LAYANAN</div>
    <h1 class="font-serif-display h2 mb-1">Panduan &amp; Pengambilan Barang</h1>
    <p class="mb-0 opacity-90 small">Ketentuan pelaporan, penyerahan barang temuan, dan verifikasi kepemilikan di Pos Lost &amp; Found.</p>
  </div>

  <div class="row g-4 animate-fade-up">
    <div class="col-md-6">
      <div class="campus-card p-4 h-100">
        <div class="d-flex align-items-center gap-2 mb-3">
          <div class="step-badge-num">1</div>
          <h2 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Jika Anda Kehilangan Barang</h2>
        </div>
        <ol class="small text-muted d-flex flex-column gap-2 ps-3 mb-3">
          <li>Periksa menu <a href="<?= e(url('katalog.php')) ?>">Temukan Barang</a> terlebih dahulu untuk melihat apakah barang sudah ditemukan.</li>
          <li>Jika belum ada, buat laporan melalui <a href="<?= e(url('lapor-hilang.php')) ?>">Laporkan Kehilangan</a> dengan deskripsi dan ciri khusus lengkap.</li>
          <li>Petugas akan memverifikasi laporan sebelum dipublikasikan ke sistem.</li>
        </ol>
      </div>
    </div>

    <div class="col-md-6">
      <div class="campus-card p-4 h-100">
        <div class="d-flex align-items-center gap-2 mb-3">
          <div class="step-badge-num">2</div>
          <h2 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Jika Anda Menemukan Barang</h2>
        </div>
        <ol class="small text-muted d-flex flex-column gap-2 ps-3 mb-3">
          <li>Serahkan barang langsung ke <strong>Pos Lost &amp; Found (Gedung Rektorat)</strong> atau pos keamanan gedung terdekat.</li>
          <li>Petugas akan mencatat identitas penemu, lokasi, waktu, serta mengambil <strong>3 foto sudut</strong> (Depan, Belakang, Samping).</li>
          <li>Barang disimpan aman dan dipublikasikan ke katalog setelah diverifikasi.</li>
        </ol>
      </div>
    </div>

    <div class="col-12">
      <div class="campus-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h2 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Prosedur Pengambilan Barang di Pos</h2>
          <a href="<?= e(url('jadwal-pengambilan.php')) ?>" class="btn btn-campus-primary btn-sm">Cek Jadwal Pengambilan Saya</a>
        </div>
        <div class="row g-3 small text-muted">
          <div class="col-md-4">
            <div class="p-3 rounded-3 bg-light border h-100">
              <strong class="d-block mb-1" style="color: var(--warna-ink);">1. Persetujuan Klaim</strong>
              Pengambilan hanya dapat dilakukan setelah klaim Anda berstatus <strong>Disetujui</strong> oleh petugas.
            </div>
          </div>
          <div class="col-md-4">
            <div class="p-3 rounded-3 bg-light border h-100">
              <strong class="d-block mb-1" style="color: var(--warna-ink);">2. Bawa Identitas Resmi</strong>
              Wajib membawa KTM / KTP asli yang sesuai dengan akun pelapor saat datang ke pos.
            </div>
          </div>
          <div class="col-md-4">
            <div class="p-3 rounded-3 bg-light border h-100">
              <strong class="d-block mb-1" style="color: var(--warna-ink);">3. Jam Layanan Pos</strong>
              Senin &ndash; Jumat: 08.00 &ndash; 16.00 WIB &middot; Sabtu: 08.00 &ndash; 12.00 WIB.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
