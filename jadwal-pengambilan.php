<?php
require_once __DIR__ . '/config/app.php';
$user = requireLogin();
$pdo = getDbConnection();

$stmt = $pdo->prepare("
    SELECT cl.*, r.item_name, r.public_code, r.storage_location,
           hr.handover_date, hr.identity_type
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    LEFT JOIN handover_records hr ON hr.claim_id = cl.claim_id
    WHERE cl.user_id = ? AND cl.claim_status IN ('approved', 'returned')
    ORDER BY cl.pickup_at DESC, cl.created_at DESC
");
$stmt->execute([$user['user_id']]);
$schedules = $stmt->fetchAll();

$pageTitle = 'Jadwal Pengambilan';
require __DIR__ . '/includes/header_student.php';
?>

<section class="container mt-4">
  <div class="hero-banner-compact p-4 p-md-5 mb-4 animate-fade-up">
    <div class="small fw-semibold opacity-75 mb-1">SERAH TERIMA BARANG</div>
    <h1 class="font-serif-display h2 mb-1">Jadwal Pengambilan Barang</h1>
    <p class="mb-0 opacity-90 small">Daftar klaim yang telah disetujui beserta lokasi dan waktu pengambilan di pos.</p>
  </div>

  <div class="campus-card p-4 animate-fade-up">
    <?php if (empty($schedules)): ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-calendar-x fs-1"></i>
        <h4 class="font-serif-display mt-2">Belum Ada Jadwal Pengambilan</h4>
        <p class="small mb-3">Jadwal akan muncul setelah pengajuan klaim Anda disetujui oleh petugas.</p>
        <a href="<?= e(url('aktivitas.php')) ?>" class="btn btn-campus-secondary btn-sm">Cek Aktivitas Saya</a>
      </div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($schedules as $s): ?>
          <div class="col-md-6">
            <div class="p-4 rounded-4 border bg-light h-100">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="badge text-bg-light border"><?= e($s['public_code']) ?></span>
                <?= renderStatusBadge($s['claim_status']) ?>
              </div>
              <h3 class="font-serif-display h4 mb-2" style="color: var(--warna-ink);"><?= e($s['item_name']) ?></h3>
              <div class="small text-muted d-flex flex-column gap-1">
                <div><i class="bi bi-calendar-event me-2 text-primary"></i><strong>Jadwal:</strong> <?= e($s['pickup_at'] ? date('d M Y, H:i', strtotime($s['pickup_at'])) . ' WIB' : 'Segera konfirmasi di pos') ?></div>
                <div><i class="bi bi-geo-alt me-2 text-primary"></i><strong>Lokasi:</strong> <?= e($s['pickup_location'] ?: ($s['storage_location'] ?: 'Pos Induk Lost & Found')) ?></div>
                <?php if ($s['returned_at'] || !empty($s['handover_date'])): ?>
                  <div class="text-success fw-semibold mt-1"><i class="bi bi-check-circle me-1"></i>Barang telah dikembalikan pada <?= e(formatTanggal($s['handover_date'] ?: $s['returned_at'])) ?><?= !empty($s['identity_type']) ? ' (Verifikasi ' . e($s['identity_type']) . ')' : '' ?></div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
