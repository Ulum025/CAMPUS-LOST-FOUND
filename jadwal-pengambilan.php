<?php
require_once __DIR__ . '/config/app.php';
$user = requireStudent('admin/pengembalian.php', 'Jadwal pengambilan mahasiswa ada di portal Mahasiswa. Anda sedang masuk sebagai Admin.');
$pdo = getDbConnection();

$stmt = $pdo->prepare("
    SELECT cl.*, r.item_name, r.public_code, r.storage_location,
           hr.id AS handover_id, hr.handover_date, hr.identity_type,
           hr.handover_photo, hr.admin_notes AS handover_notes,
           a.name AS handover_admin_name
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    LEFT JOIN handover_records hr ON hr.claim_id = cl.claim_id
    LEFT JOIN admins a ON a.admin_id = hr.admin_id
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
      <div class="row g-4 align-items-start">
        <?php foreach ($schedules as $s): ?>
          <div class="col-lg-6">
            <div class="schedule-card">
              <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                <span class="badge text-bg-light border fw-semibold px-2 py-1" style="color: var(--warna-ink);"><?= e($s['public_code']) ?></span>
                <?= renderStatusBadge($s['claim_status']) ?>
              </div>
              <h3 class="font-serif-display h4 mb-3" style="color: var(--warna-ink);"><?= e($s['item_name']) ?></h3>
              <?php
              $isDone = $s['claim_status'] === 'returned';
              $steps = [
                ['label' => 'Klaim Dikirim', 'state' => 'is-done'],
                ['label' => 'Disetujui', 'state' => 'is-done'],
                ['label' => 'Ambil di Pos', 'state' => $isDone ? 'is-done' : 'is-current'],
                ['label' => 'Dikembalikan', 'state' => $isDone ? 'is-done' : ''],
              ];
              ?>
              <div class="schedule-stepper-box mb-3">
                <ol class="clf-stepper">
                  <?php foreach ($steps as $i => $st): ?>
                    <li class="clf-step <?= e($st['state']) ?>">
                      <div class="clf-step-circle">
                        <?= $st['state'] === 'is-done' ? '<i class="bi bi-check-lg"></i>' : ($i + 1) ?>
                      </div>
                      <div class="clf-step-label"><?= e($st['label']) ?></div>
                    </li>
                  <?php endforeach; ?>
                </ol>
              </div>
              <div class="schedule-meta-box small text-muted d-flex flex-column gap-1">
                <div class="d-flex align-items-start gap-2">
                  <i class="bi bi-calendar-event text-primary mt-1"></i>
                  <div><strong style="color: var(--warna-ink);">Jadwal:</strong> <?= e($s['pickup_at'] ? date('d M Y, H:i', strtotime($s['pickup_at'])) . ' WIB' : 'Segera konfirmasi di pos') ?></div>
                </div>
                <div class="d-flex align-items-start gap-2">
                  <i class="bi bi-geo-alt text-primary mt-1"></i>
                  <div><strong style="color: var(--warna-ink);">Lokasi:</strong> <?= e($s['pickup_location'] ?: ($s['storage_location'] ?: 'Pos Induk Lost & Found')) ?></div>
                </div>
              </div>
              <?php if ($s['returned_at'] || !empty($s['handover_date'])): ?>
                <div class="mt-2 px-3 py-2 rounded-3 small fw-semibold d-flex align-items-center gap-2" style="background: #CCF0ED; color: #126B65;">
                  <i class="bi bi-check-circle-fill"></i>
                  <span>Barang telah dikembalikan pada <?= e(formatTanggal($s['handover_date'] ?: $s['returned_at'])) ?><?= !empty($s['identity_type']) ? ' &middot; Verifikasi ' . e($s['identity_type']) : '' ?></span>
                </div>
              <?php endif; ?>

              <?php if (!empty($s['handover_id'])):
                $sHid = (int) $s['handover_id'];
                $sPhotos = parseHandoverPhotos($s['handover_photo']);
                $sIdExt = $sPhotos['identity_photo'] ? strtolower(pathinfo($sPhotos['identity_photo'], PATHINFO_EXTENSION)) : '';
              ?>
                <div class="mt-3 pt-3 border-top">
                  <div class="small fw-semibold mb-2 d-flex align-items-center gap-1" style="color: var(--warna-ink);">
                    <i class="bi bi-file-earmark-check text-primary"></i>
                    <span>Dokumentasi Serah Terima</span>
                  </div>
                  <div class="row g-2">
                    <?php if ($sPhotos['handover_photo']): ?>
                      <div class="col-6">
                        <a href="<?= e(handoverDocUrl($sHid, 'handover')) ?>" target="_blank" rel="noopener" class="schedule-doc-card">
                          <div class="schedule-doc-frame">
                            <img src="<?= e(handoverDocUrl($sHid, 'handover')) ?>" alt="Foto Serah Terima · <?= e($s['item_name']) ?>">
                            <span class="schedule-doc-zoom-hint"><i class="bi bi-zoom-in"></i></span>
                          </div>
                          <div class="small text-muted text-center mt-1" style="font-size: 11.5px;">Foto Serah Terima</div>
                        </a>
                      </div>
                    <?php endif; ?>
                    <?php if ($sPhotos['identity_photo']): ?>
                      <div class="col-6">
                        <a href="<?= e(handoverDocUrl($sHid, 'identity')) ?>" target="_blank" rel="noopener" class="schedule-doc-card">
                          <div class="schedule-doc-frame">
                            <?php if ($sIdExt === 'pdf'): ?>
                              <div class="text-center">
                                <i class="bi bi-file-earmark-pdf-fill text-danger fs-1 d-block"></i>
                                <span class="small text-muted">Buka PDF</span>
                              </div>
                            <?php else: ?>
                              <img src="<?= e(handoverDocUrl($sHid, 'identity')) ?>" alt="Identitas (<?= e($s['identity_type']) ?>) · <?= e($s['item_name']) ?>">
                              <span class="schedule-doc-zoom-hint"><i class="bi bi-zoom-in"></i></span>
                            <?php endif; ?>
                          </div>
                          <div class="small text-muted text-center mt-1" style="font-size: 11.5px;">Identitas (<?= e($s['identity_type']) ?>)</div>
                        </a>
                      </div>
                    <?php endif; ?>
                  </div>
                  <div class="small text-muted mt-2 pt-1 d-flex flex-column gap-1">
                    <?php if (!empty($s['handover_admin_name'])): ?>
                      <div><strong style="color: var(--warna-ink);">Diserahkan oleh:</strong> <?= e($s['handover_admin_name']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($s['handover_notes'])): ?>
                      <div><strong style="color: var(--warna-ink);">Catatan:</strong> <?= e($s['handover_notes']) ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
