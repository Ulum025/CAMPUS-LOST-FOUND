<?php
require_once __DIR__ . '/config/app.php';
$user = requireLogin();
$pdo = getDbConnection();

$myReportsStmt = $pdo->prepare("
    SELECT r.*, c.category_name,
           (SELECT v.notes FROM verifications v WHERE v.report_id = r.report_id AND v.verification_type = 'report' ORDER BY v.verified_at DESC LIMIT 1) AS verification_notes
    FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$myReportsStmt->execute([$user['user_id']]);
$myReports = $myReportsStmt->fetchAll();

$myClaimsStmt = $pdo->prepare("
    SELECT cl.*, r.item_name, r.public_code, r.location, r.status AS report_status,
           hr.handover_date, hr.status AS handover_status,
           (SELECT v.notes FROM verifications v WHERE v.claim_id = cl.claim_id AND v.verification_type = 'claim' ORDER BY v.verified_at DESC LIMIT 1) AS verification_notes
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    LEFT JOIN handover_records hr ON hr.claim_id = cl.claim_id
    WHERE cl.user_id = ?
    ORDER BY cl.created_at DESC
");
$myClaimsStmt->execute([$user['user_id']]);
$myClaims = $myClaimsStmt->fetchAll();

$pageTitle = 'Aktivitas Saya';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="hero-banner-compact p-4 p-md-5 mb-4 animate-fade-up">
    <div class="small fw-semibold opacity-75 mb-1">RIWAYAT PENGGUNA</div>
    <h1 class="font-serif-display h2 mb-1">Aktivitas saya</h1>
    <p class="mb-0 opacity-90 small">Pantau status laporan kehilangan dan pengajuan klaim Anda secara langsung.</p>
  </div>

  <!-- Laporan Kehilangan Saya -->
  <div class="campus-card p-4 mb-4 animate-fade-up">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Laporan Saya</h2>
      <a href="<?= e(url('lapor-hilang.php')) ?>" class="btn btn-campus-primary btn-sm">+ Lapor Kehilangan</a>
    </div>

    <?php if (empty($myReports)): ?>
      <p class="text-muted small mb-0">Anda belum memiliki laporan kehilangan atau penemuan.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light small text-muted">
            <tr>
              <th>Kode</th>
              <th>Nama Barang</th>
              <th>Jenis</th>
              <th>Lokasi</th>
              <th>Tanggal</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($myReports as $r): ?>
              <tr>
                <td class="fw-semibold"><?= e($r['public_code'] ?? '-') ?></td>
                <td>
                  <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></div>
                  <div class="small text-muted"><?= e($r['category_name']) ?></div>
                </td>
                <td><?= $r['report_type'] === 'lost' ? 'Hilang' : 'Ditemukan' ?></td>
                <td><?= renderLocationChips($r['location']) ?></td>
                <td><?= e(formatTanggal($r['report_date'])) ?></td>
                <td>
                  <?= renderStatusBadge($r['status']) ?>
                  <?php if (!empty($r['verification_notes'])): ?>
                    <div class="small text-muted mt-1" style="font-size: 11.5px;">Catatan petugas: <?= e($r['verification_notes']) ?></div>
                  <?php endif; ?>
                  <?php if ($r['status'] === 'rejected'): ?>
                    <div class="mt-1">
                      <a href="<?= e(url('lapor-hilang.php')) ?>" class="btn btn-campus-danger btn-sm py-0 px-2" style="font-size: 11.5px;">
                        Ajukan Ulang &rarr;
                      </a>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Pengajuan Klaim Saya -->
  <div class="campus-card p-4 animate-fade-up">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Pengajuan Klaim Saya</h2>
      <a href="<?= e(url('jadwal-pengambilan.php')) ?>" class="btn btn-campus-secondary btn-sm">Lihat Jadwal Pengambilan</a>
    </div>

    <?php if (empty($myClaims)): ?>
      <p class="text-muted small mb-0">Belum ada pengajuan klaim.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light small text-muted">
            <tr>
              <th>Barang</th>
              <th>Lokasi Temuan</th>
              <th>Tanggal Klaim</th>
              <th>Jadwal &amp; Lokasi Ambil</th>
              <th>Tanggal Diterima</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($myClaims as $cl): ?>
              <tr>
                <td>
                  <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?></div>
                  <div class="small text-muted"><?= e($cl['public_code']) ?></div>
                </td>
                <td><?= renderLocationChips($cl['location']) ?></td>
                <td><?= e(formatTanggal($cl['created_at'])) ?></td>
                <td>
                  <?php if ($cl['pickup_at']): ?>
                    <div class="small fw-semibold"><?= e(formatTanggal($cl['pickup_at'])) ?></div>
                    <div class="small text-muted"><?= e($cl['pickup_location'] ?? 'Pos Induk') ?></div>
                  <?php else: ?>
                    <span class="small text-muted">Menunggu persetujuan</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($cl['handover_date']) || !empty($cl['returned_at'])): ?>
                    <div class="small fw-semibold text-success"><?= e(formatTanggal($cl['handover_date'] ?: $cl['returned_at'])) ?></div>
                    <div class="small text-muted">Tercatat oleh admin</div>
                  <?php else: ?>
                    <span class="small text-muted">-</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?= renderStatusBadge($cl['claim_status']) ?>
                  <?php
                  $stageText = match ($cl['claim_status']) {
                      'pending'  => 'Menunggu pemeriksaan petugas',
                      'approved' => 'Siap diambil di pos sesuai jadwal',
                      'returned' => 'Selesai dikembalikan ke pemilik',
                      'rejected' => 'Ditolak — ajukan klaim ulang',
                      default    => '',
                  };
                  if ($stageText !== ''): ?>
                    <div class="small text-muted mt-1" style="font-size: 11px;"><?= e($stageText) ?></div>
                  <?php endif; ?>
                  <?php if (!empty($cl['verification_notes'])): ?>
                    <div class="small text-muted mt-1" style="font-size: 11.5px;">Catatan petugas: <?= e($cl['verification_notes']) ?></div>
                  <?php endif; ?>
                  <?php if (in_array($cl['claim_status'], ['approved', 'returned'], true)): ?>
                    <div class="mt-1">
                      <a href="<?= e(url('jadwal-pengambilan.php')) ?>" class="btn btn-campus-mist btn-sm py-0 px-2" style="font-size: 11.5px;">
                        <?= $cl['claim_status'] === 'returned' ? 'Lihat Dokumentasi' : 'Lihat Jadwal' ?> &rarr;
                      </a>
                    </div>
                  <?php elseif ($cl['claim_status'] === 'rejected' && !in_array($cl['report_status'], ['returned', 'closed'], true)): ?>
                    <div class="mt-1">
                      <a href="<?= e(url('detail-barang.php?id=' . (int) $cl['report_id'])) ?>" class="btn btn-campus-danger btn-sm py-0 px-2" style="font-size: 11.5px;">
                        Ajukan Klaim Ulang &rarr;
                      </a>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
