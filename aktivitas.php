<?php
require_once __DIR__ . '/config/app.php';
$user = requireStudent('admin/index.php', 'Halaman Aktivitas Saya khusus akun Mahasiswa. Anda sedang masuk sebagai Admin.');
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
           hr.id AS handover_id, hr.handover_date, hr.identity_type, hr.admin_notes AS handover_notes,
           ha.name AS handover_admin_name,
           (SELECT v.notes FROM verifications v WHERE v.claim_id = cl.claim_id AND v.verification_type = 'claim' ORDER BY v.verified_at DESC LIMIT 1) AS verification_notes
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    LEFT JOIN handover_records hr ON hr.claim_id = cl.claim_id
    LEFT JOIN admins ha ON ha.admin_id = hr.admin_id
    WHERE cl.user_id = ?
    ORDER BY cl.created_at DESC
");
$myClaimsStmt->execute([$user['user_id']]);
$myClaims = $myClaimsStmt->fetchAll();

// Ambil seluruh riwayat verifikasi dan notifikasi milik user ini untuk timeline nyata dari DB
$verByReport = [];
$verByClaim = [];
$vStmt = $pdo->prepare("
    SELECT v.*, a.name AS admin_name
    FROM verifications v
    JOIN admins a ON a.admin_id = v.admin_id
    WHERE v.report_id IN (SELECT report_id FROM reports WHERE user_id = ?)
       OR v.claim_id IN (SELECT claim_id FROM claims WHERE user_id = ?)
    ORDER BY v.verified_at ASC, v.verification_id ASC
");
$vStmt->execute([$user['user_id'], $user['user_id']]);
foreach ($vStmt->fetchAll() as $vr) {
    if ($vr['verification_type'] === 'claim' && !empty($vr['claim_id'])) {
        $verByClaim[(int) $vr['claim_id']][] = $vr;
    } else {
        $verByReport[(int) $vr['report_id']][] = $vr;
    }
}

$notifByReport = [];
$nStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? AND report_id IS NOT NULL ORDER BY created_at ASC, notification_id ASC');
$nStmt->execute([$user['user_id']]);
foreach ($nStmt->fetchAll() as $nr) {
    $notifByReport[(int) $nr['report_id']][] = $nr;
}

$pageTitle = 'Aktivitas Saya';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="hero-banner-compact p-4 p-md-5 mb-4 animate-fade-up">
    <div class="small fw-semibold opacity-75 mb-1">RIWAYAT PENGGUNA</div>
    <h1 class="font-serif-display h2 mb-1">Aktivitas saya</h1>
    <p class="mb-0 opacity-90 small">Pantau timeline perkembangan laporan kehilangan, pengajuan klaim, jadwal pengambilan, dan pengembalian barang.</p>
  </div>

  <!-- Laporan Kehilangan Saya -->
  <div class="campus-card p-4 mb-4 animate-fade-up">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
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
              <th>Status &amp; Tindak Lanjut</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($myReports as $r):
              $isPublishedRep = in_array($r['status'], ['published', 'claim', 'returned', 'closed'], true);
            ?>
              <tr>
                <td class="fw-semibold text-nowrap"><?= e($r['public_code'] ?? '-') ?></td>
                <td>
                  <?php if ($isPublishedRep): ?>
                    <a href="<?= e(url('detail-barang.php?id=' . (int) $r['report_id'])) ?>" class="fw-semibold text-decoration-none d-inline-flex align-items-center gap-1" style="color: var(--warna-ink);" title="Buka postingan di katalog">
                      <span><?= e($r['item_name']) ?></span>
                      <i class="bi bi-box-arrow-up-right text-primary" style="font-size: 11.5px;"></i>
                    </a>
                  <?php else: ?>
                    <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></div>
                  <?php endif; ?>
                  <div class="small text-muted"><?= e($r['category_name']) ?></div>
                </td>
                <td><?= $r['report_type'] === 'lost' ? 'Hilang' : 'Ditemukan' ?></td>
                <td><?= renderLocationChips($r['location']) ?></td>
                <td class="small text-nowrap"><?= e(formatTanggal($r['report_date'])) ?></td>
                <td>
                  <?= renderStatusBadge($r['status']) ?>
                  <?php if (!empty($r['verification_notes'])): ?>
                    <div class="small text-muted mt-1" style="font-size: 11.5px;">Catatan petugas: <?= e($r['verification_notes']) ?></div>
                  <?php endif; ?>
                  <div class="d-flex flex-wrap gap-1 mt-1">
                    <?php if ($isPublishedRep): ?>
                      <a href="<?= e(url('detail-barang.php?id=' . (int) $r['report_id'])) ?>" class="btn btn-campus-primary btn-sm py-0 px-2" style="font-size: 11.5px;">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Lihat Postingan
                      </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-campus-mist btn-sm py-0 px-2" style="font-size: 11.5px;" data-bs-toggle="modal" data-bs-target="#repTimelineModal<?= (int) $r['report_id'] ?>">
                      <i class="bi bi-clock-history me-1"></i>Timeline
                    </button>
                    <?php if ($r['status'] === 'rejected'): ?>
                      <a href="<?= e(url('lapor-hilang.php')) ?>" class="btn btn-campus-danger btn-sm py-0 px-2" style="font-size: 11.5px;">
                        Ajukan Ulang &rarr;
                      </a>
                    <?php endif; ?>
                  </div>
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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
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
              <th>Status &amp; Tindak Lanjut</th>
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
                <td class="small text-nowrap"><?= e(formatTanggal($cl['created_at'])) ?></td>
                <td>
                  <?php if ($cl['pickup_at'] && $cl['claim_status'] !== 'rejected'): ?>
                    <div class="small fw-semibold"><?= e(formatTanggal($cl['pickup_at'])) ?>, <?= e(date('H:i', strtotime($cl['pickup_at']))) ?> WIB</div>
                    <div class="small text-muted"><?= e($cl['pickup_location'] ?? 'Pos Induk Kampus 1') ?></div>
                  <?php elseif ($cl['claim_status'] === 'rejected'): ?>
                    <span class="small text-muted">-</span>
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
                  <div class="d-flex flex-wrap gap-1 mt-1">
                    <button type="button" class="btn btn-campus-mist btn-sm py-0 px-2" style="font-size: 11.5px;" data-bs-toggle="modal" data-bs-target="#clmTimelineModal<?= (int) $cl['claim_id'] ?>">
                      <i class="bi bi-clock-history me-1"></i>Timeline
                    </button>
                    <?php if (in_array($cl['claim_status'], ['approved', 'returned'], true)): ?>
                      <a href="<?= e(url('jadwal-pengambilan.php')) ?>" class="btn btn-campus-secondary btn-sm py-0 px-2" style="font-size: 11.5px;">
                        <?= $cl['claim_status'] === 'returned' ? 'Lihat Dokumentasi' : 'Lihat Jadwal' ?> &rarr;
                      </a>
                    <?php elseif ($cl['claim_status'] === 'rejected' && !in_array($cl['report_status'], ['returned', 'closed'], true)): ?>
                      <a href="<?= e(url('detail-barang.php?id=' . (int) $cl['report_id'])) ?>" class="btn btn-campus-danger btn-sm py-0 px-2" style="font-size: 11.5px;">
                        Ajukan Klaim Ulang &rarr;
                      </a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Modal Timeline Laporan Saya -->
<?php foreach ($myReports as $r):
  $events = [];
  $events[] = [
      'time' => $r['created_at'] ?: $r['report_date'],
      'title' => 'Laporan dikirim',
      'desc' => 'Kode ' . ($r['public_code'] ?? '-') . ' · Menunggu pemeriksaan petugas.',
      'bg' => '#2455A0',
      'icon' => 'bi-send',
  ];
  foreach ($verByReport[(int) $r['report_id']] ?? [] as $vr) {
      $isAppr = $vr['verification_status'] === 'approved';
      $events[] = [
          'time' => $vr['verified_at'],
          'title' => $isAppr ? 'Laporan disetujui & dipublikasikan' : 'Laporan ditolak',
          'desc' => 'Pemeriksa: ' . $vr['admin_name'] . (!empty($vr['notes']) ? ' · Alasan/Catatan: ' . $vr['notes'] : ''),
          'bg' => $isAppr ? '#176B40' : '#dc3545',
          'icon' => $isAppr ? 'bi-check-lg' : 'bi-x-lg',
      ];
  }
?>
  <div class="modal fade" id="repTimelineModal<?= (int) $r['report_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">TIMELINE LAPORAN &middot; <?= e($r['public_code']) ?></div>
            <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body pt-2 pb-4">
          <ul class="timeline-list">
            <?php foreach ($events as $ev): ?>
              <li class="timeline-item">
                <span class="timeline-dot" style="background: <?= e($ev['bg']) ?>;"><i class="bi <?= e($ev['icon']) ?>"></i></span>
                <div class="fw-semibold small" style="color: var(--warna-ink);"><?= e($ev['title']) ?></div>
                <div class="text-muted" style="font-size: 11.5px;"><?= e(formatTanggal($ev['time'])) ?>, <?= e(date('H:i', strtotime((string) $ev['time']))) ?> WIB</div>
                <div class="small text-secondary mt-1"><?= e($ev['desc']) ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
          <?php if (in_array($r['status'], ['published', 'claim', 'returned', 'closed'], true)): ?>
            <div class="mt-3 pt-3 border-top">
              <a href="<?= e(url('detail-barang.php?id=' . (int) $r['report_id'])) ?>" class="btn btn-campus-primary btn-sm w-100">
                <i class="bi bi-box-arrow-up-right me-1"></i> Lihat Postingan di Katalog &rarr;
              </a>
            </div>
          <?php elseif ($r['status'] === 'rejected'): ?>
            <div class="mt-3 pt-3 border-top">
              <a href="<?= e(url('lapor-hilang.php')) ?>" class="btn btn-campus-danger btn-sm w-100">Perbaiki &amp; Ajukan Laporan Ulang &rarr;</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<!-- Modal Timeline Klaim Saya -->
<?php foreach ($myClaims as $cl):
  $events = [];
  $events[] = [
      'time' => $cl['created_at'],
      'title' => 'Pengajuan klaim dikirim',
      'desc' => 'Bukti kepemilikan dikirim untuk barang ' . $cl['item_name'] . ' (' . $cl['public_code'] . ').',
      'bg' => '#5136A5',
      'icon' => 'bi-send',
  ];
  foreach ($verByClaim[(int) $cl['claim_id']] ?? [] as $vc) {
      $isAppr = $vc['verification_status'] === 'approved';
      $events[] = [
          'time' => $vc['verified_at'],
          'title' => $isAppr ? 'Klaim disetujui & dijadwalkan' : 'Klaim ditolak',
          'desc' => 'Pemeriksa: ' . $vc['admin_name'] . (!empty($vc['notes']) ? ' · Catatan/Alasan: ' . $vc['notes'] : ''),
          'bg' => $isAppr ? '#126B65' : '#dc3545',
          'icon' => $isAppr ? 'bi-check-lg' : 'bi-x-lg',
      ];
  }
  if ($cl['claim_status'] === 'approved' || $cl['claim_status'] === 'returned') {
      if (!empty($cl['pickup_at'])) {
          $events[] = [
              'time' => $cl['pickup_at'],
              'title' => 'Jadwal pengambilan di pos',
              'desc' => 'Lokasi: ' . ($cl['pickup_location'] ?: 'Pos Induk Kampus 1'),
              'bg' => '#2F3185',
              'icon' => 'bi-calendar-event',
          ];
      }
  }
  if (!empty($cl['handover_date'])) {
      $events[] = [
          'time' => $cl['handover_date'],
          'title' => 'Barang resmi diserahkan (Selesai)',
          'desc' => 'Verifikasi ' . ($cl['identity_type'] ?: 'KTM/KTP') . ' oleh ' . ($cl['handover_admin_name'] ?: 'Admin') . (!empty($cl['handover_notes']) ? ' · Catatan: ' . $cl['handover_notes'] : ''),
          'bg' => '#1CBDB3',
          'icon' => 'bi-patch-check',
      ];
  }
  // Sertakan notifikasi perubahan jadwal bila ada
  foreach ($notifByReport[(int) $cl['report_id']] ?? [] as $nr) {
      if (str_contains(strtolower($nr['message']), 'diubah menjadi')) {
          $events[] = [
              'time' => $nr['created_at'],
              'title' => 'Perubahan jadwal pengambilan',
              'desc' => $nr['message'],
              'bg' => '#d97706',
              'icon' => 'bi-arrow-repeat',
          ];
      }
  }
  usort($events, static fn (array $a, array $b): int => strcmp((string) $a['time'], (string) $b['time']));
?>
  <div class="modal fade" id="clmTimelineModal<?= (int) $cl['claim_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2" style="background: #2F3185;"></div>
        <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">TIMELINE KLAIM &middot; CLM-<?= str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT) ?></div>
            <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($cl['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body pt-2 pb-4">
          <ul class="timeline-list">
            <?php foreach ($events as $ev): ?>
              <li class="timeline-item">
                <span class="timeline-dot" style="background: <?= e($ev['bg']) ?>;"><i class="bi <?= e($ev['icon']) ?>"></i></span>
                <div class="fw-semibold small" style="color: var(--warna-ink);"><?= e($ev['title']) ?></div>
                <div class="text-muted" style="font-size: 11.5px;"><?= e(formatTanggal($ev['time'])) ?>, <?= e(date('H:i', strtotime((string) $ev['time']))) ?> WIB</div>
                <div class="small text-secondary mt-1"><?= e($ev['desc']) ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
          <?php if (in_array($cl['claim_status'], ['approved', 'returned'], true)): ?>
            <div class="mt-3 pt-3 border-top">
              <a href="<?= e(url('jadwal-pengambilan.php')) ?>" class="btn btn-campus-primary btn-sm w-100">
                <?= $cl['claim_status'] === 'returned' ? 'Buka Dokumentasi Serah Terima' : 'Buka Jadwal Pengambilan' ?> &rarr;
              </a>
            </div>
          <?php elseif ($cl['claim_status'] === 'rejected' && !in_array($cl['report_status'], ['returned', 'closed'], true)): ?>
            <div class="mt-3 pt-3 border-top">
              <a href="<?= e(url('detail-barang.php?id=' . (int) $cl['report_id'])) ?>" class="btn btn-campus-danger btn-sm w-100">Ajukan Klaim Ulang &rarr;</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
