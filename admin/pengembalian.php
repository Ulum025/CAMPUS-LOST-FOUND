<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

// Ubah jadwal pengambilan barang untuk klaim yang sudah disetujui
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_schedule'], $_POST['claim_id'])) {
    verifyCsrfOrFail();
    $cid = (int) $_POST['claim_id'];
    $newPickupAtRaw = trim($_POST['pickup_at'] ?? '');
    $newPickupLoc = trim($_POST['pickup_location'] ?? '');
    $scheduleNote = trim($_POST['schedule_note'] ?? '');

    $clStmt = $pdo->prepare("
        SELECT cl.*, r.item_name, r.public_code
        FROM claims cl
        JOIN reports r ON r.report_id = cl.report_id
        WHERE cl.claim_id = ?
        LIMIT 1
    ");
    $clStmt->execute([$cid]);
    $cl = $clStmt->fetch();

    if (!$cl) {
        setFlash('danger', 'Data klaim tidak ditemukan.');
    } elseif ($cl['claim_status'] !== 'approved') {
        setFlash('warning', 'Jadwal hanya dapat diubah untuk klaim yang sedang menunggu pengambilan.');
    } elseif ($newPickupAtRaw === '' || $newPickupLoc === '') {
        setFlash('danger', 'Tanggal/jam dan lokasi pengambilan wajib diisi.');
    } else {
        $newDt = date('Y-m-d H:i:s', strtotime($newPickupAtRaw));
        $pdo->prepare('UPDATE claims SET pickup_at = ?, pickup_location = ? WHERE claim_id = ?')
            ->execute([$newDt, $newPickupLoc, $cid]);

        $jadwalLabel = formatTanggal($newDt) . ', ' . date('H:i', strtotime($newDt)) . ' WIB';
        logAdminActivity(
            $pdo,
            (int) $admin['admin_id'],
            'RESCHEDULE_PICKUP',
            "Mengubah jadwal pengambilan klaim #$cid ({$cl['public_code']}) menjadi $jadwalLabel di $newPickupLoc" . ($scheduleNote !== '' ? " | Catatan: $scheduleNote" : ''),
            'claim',
            $cid
        );

        $noteSuffix = $scheduleNote !== '' ? " Catatan: $scheduleNote" : '';
        addNotification(
            $pdo,
            (int) $cl['user_id'],
            (int) $cl['report_id'],
            "Jadwal pengambilan {$cl['item_name']} ({$cl['public_code']}) diubah menjadi $jadwalLabel di $newPickupLoc.$noteSuffix"
        );
        setFlash('success', "Jadwal pengambilan {$cl['public_code']} berhasil diperbarui dan dikirim ke mahasiswa.");
    }
    redirect('admin/pengembalian.php');
}

// Proses penyimpanan dokumentasi serah terima barang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_handover'], $_POST['claim_id'])) {
    verifyCsrfOrFail();
    $cid = (int) $_POST['claim_id'];

    // Wajib verifikasi ulang password admin sebelum menyimpan serah terima
    requireAdminReauthOrRedirect(
        $pdo,
        $admin,
        'admin/pengembalian.php',
        "Gagal verifikasi ulang password admin saat memproses serah terima klaim #$cid.",
        'claim',
        $cid
    );

    $identityType = ($_POST['identity_type'] ?? '') === 'KTP' ? 'KTP' : 'KTM';
    $identityVerified = isset($_POST['identity_verified']) ? 1 : 0;
    $handoverDateRaw = trim($_POST['handover_date'] ?? '');
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    if ($handoverDateRaw === '' || strtotime($handoverDateRaw) === false) {
        setFlash('danger', 'Tanggal & waktu serah terima wajib diisi.');
        redirect('admin/pengembalian.php');
    }
    $handoverDate = date('Y-m-d H:i:s', strtotime($handoverDateRaw));

    $clStmt = $pdo->prepare("
        SELECT cl.*, r.item_name, r.public_code, r.status AS report_status, u.name AS owner_name, u.nim
        FROM claims cl
        JOIN reports r ON r.report_id = cl.report_id
        JOIN users u ON u.user_id = cl.user_id
        WHERE cl.claim_id = ?
        LIMIT 1
    ");
    $clStmt->execute([$cid]);
    $cl = $clStmt->fetch();

    if (!$cl) {
        setFlash('danger', 'Data klaim tidak ditemukan.');
        redirect('admin/pengembalian.php');
    }

    if (!in_array($cl['claim_status'], ['approved', 'returned'], true)) {
        setFlash('warning', 'Klaim ini belum disetujui untuk serah terima.');
        redirect('admin/pengembalian.php');
    }

    // Cegah duplikasi jika dokumentasi serah terima sudah tercatat sebelumnya
    $dupHr = $pdo->prepare('SELECT id FROM handover_records WHERE claim_id = ? LIMIT 1');
    $dupHr->execute([$cid]);
    if ($dupHr->fetchColumn()) {
        setFlash('warning', 'Dokumentasi serah terima untuk klaim ini sudah pernah disimpan.');
        redirect('admin/pengembalian.php');
    }

    if ($identityVerified !== 1) {
        setFlash('danger', 'Pemeriksaan identitas asli (KTM/KTP) wajib dicentang sebelum serah terima.');
        redirect('admin/pengembalian.php');
    }

    $maxBytes = 5 * 1024 * 1024;

    // Validasi wajib upload dokumen KTM/KTP (gambar atau PDF, maks. 5 MB)
    $identityPath = null;
    $idErr = $_FILES['identity_photo']['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!empty($_FILES['identity_photo']['name']) && $idErr === UPLOAD_ERR_OK) {
        $idExt = strtolower(pathinfo($_FILES['identity_photo']['name'], PATHINFO_EXTENSION));
        $idSize = (int) ($_FILES['identity_photo']['size'] ?? 0);
        if (!in_array($idExt, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            setFlash('danger', 'Format file KTM/KTP tidak didukung. Gunakan JPG, JPEG, PNG, WEBP, atau PDF.');
            redirect('admin/pengembalian.php');
        }
        if ($idSize > $maxBytes) {
            setFlash('danger', 'Ukuran file KTM/KTP maksimal 5 MB.');
            redirect('admin/pengembalian.php');
        }
        $identityPath = handlePhotoUpload($_FILES['identity_photo'], 'handovers');
    }

    if (!$identityPath) {
        setFlash('danger', 'Dokumen KTM/KTP wajib diunggah.');
        redirect('admin/pengembalian.php');
    }

    // Validasi wajib upload foto pemilik sedang memegang barang (gambar, maks. 5 MB)
    $photoPath = null;
    $phErr = $_FILES['handover_photo']['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!empty($_FILES['handover_photo']['name']) && $phErr === UPLOAD_ERR_OK) {
        $phExt = strtolower(pathinfo($_FILES['handover_photo']['name'], PATHINFO_EXTENSION));
        $phSize = (int) ($_FILES['handover_photo']['size'] ?? 0);
        if (!in_array($phExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            @unlink(__DIR__ . '/../' . $identityPath);
            setFlash('danger', 'Format foto serah terima tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.');
            redirect('admin/pengembalian.php');
        }
        if ($phSize > $maxBytes) {
            @unlink(__DIR__ . '/../' . $identityPath);
            setFlash('danger', 'Ukuran foto serah terima maksimal 5 MB.');
            redirect('admin/pengembalian.php');
        }
        $photoPath = handlePhotoUpload($_FILES['handover_photo'], 'handovers');
    }

    if (!$photoPath) {
        @unlink(__DIR__ . '/../' . $identityPath);
        setFlash('danger', 'Foto pemilik sedang memegang barang wajib diunggah.');
        redirect('admin/pengembalian.php');
    }

    // Simpan kedua path ke kolom handover_photo yang sudah ada dalam format JSON
    $storedPhotoValue = json_encode([
        'handover_photo' => $photoPath,
        'identity_photo' => $identityPath,
    ], JSON_UNESCAPED_UNICODE);

    try {
        $pdo->beginTransaction();

        $ins = $pdo->prepare("
            INSERT INTO handover_records
                (item_id, claim_id, recipient_id, admin_id, identity_type, identity_verified, handover_date, handover_photo, admin_notes, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'returned')
        ");
        $ins->execute([
            (int) $cl['report_id'],
            $cid,
            (int) $cl['user_id'],
            (int) $admin['admin_id'],
            $identityType,
            $identityVerified,
            $handoverDate,
            $storedPhotoValue,
            $adminNotes !== '' ? $adminNotes : null,
        ]);
        $handoverId = (int) $pdo->lastInsertId();

        $pdo->prepare("UPDATE claims SET claim_status = 'returned', returned_at = COALESCE(returned_at, ?) WHERE claim_id = ?")
            ->execute([$handoverDate, $cid]);
        $pdo->prepare("UPDATE reports SET status = 'returned' WHERE report_id = ?")
            ->execute([(int) $cl['report_id']]);

        // Tutup otomatis klaim pending lain pada barang yang sama setelah serah terima selesai
        $compStmt = $pdo->prepare("SELECT claim_id, user_id FROM claims WHERE report_id = ? AND claim_id <> ? AND claim_status = 'pending'");
        $compStmt->execute([(int) $cl['report_id'], $cid]);
        $otherPendingClaims = $compStmt->fetchAll();
        $autoCloseNote = "Ditutup otomatis karena barang {$cl['public_code']} telah resmi diserahkan kepada pemilik terverifikasi.";
        foreach ($otherPendingClaims as $opc) {
            $pdo->prepare("UPDATE claims SET claim_status = 'rejected' WHERE claim_id = ?")->execute([(int) $opc['claim_id']]);
            $pdo->prepare("INSERT INTO verifications (admin_id, report_id, claim_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, ?, 'claim', 'rejected', ?, 'document')")
                ->execute([(int) $admin['admin_id'], (int) $cl['report_id'], (int) $opc['claim_id'], $autoCloseNote]);
        }

        $pdo->commit();

        logAdminActivity(
            $pdo,
            (int) $admin['admin_id'],
            'HANDOVER_ITEM',
            "Menyerahkan barang {$cl['public_code']} ({$cl['item_name']}) kepada {$cl['owner_name']} (NIM: {$cl['nim']}) dengan bukti KTM/KTP & foto serah terima #$handoverId.",
            'handover',
            $handoverId
        );

        foreach ($otherPendingClaims as $opc) {
            logAdminActivity(
                $pdo,
                (int) $admin['admin_id'],
                'AUTO_REJECT_CLAIM',
                "Menutup otomatis klaim #{$opc['claim_id']} pada {$cl['public_code']} karena barang sudah diserahkan ke pemilik lain.",
                'claim',
                (int) $opc['claim_id']
            );
            addNotification(
                $pdo,
                (int) $opc['user_id'],
                (int) $cl['report_id'],
                "Pengajuan klaim Anda untuk {$cl['item_name']} ({$cl['public_code']}) ditutup otomatis karena barang telah resmi diserahkan kepada pemilik terverifikasi."
            );
        }

        $wasAlreadyReturned = $cl['claim_status'] === 'returned';
        if (!$wasAlreadyReturned) {
            $noteSuffix = $adminNotes !== '' ? " Catatan: $adminNotes" : '';
            addNotification(
                $pdo,
                (int) $cl['user_id'],
                (int) $cl['report_id'],
                "Barang {$cl['item_name']} ({$cl['public_code']}) telah resmi diserahkan kepada Anda pada " . formatTanggal($handoverDate) . ".$noteSuffix"
            );
        }

        setFlash(
            'success',
            $wasAlreadyReturned
                ? "Dokumentasi serah terima {$cl['public_code']} berhasil ditambahkan dan dipindahkan ke Riwayat Pengembalian (inventori out)."
                : "Serah terima barang {$cl['public_code']} berhasil didokumentasikan. Barang otomatis keluar dari Inventaris (inventori out) dan masuk ke Riwayat Pengembalian."
        );
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        @unlink(__DIR__ . '/../' . $identityPath);
        @unlink(__DIR__ . '/../' . $photoPath);
        error_log('[Handover Error] ' . $e->getMessage());
        setFlash('danger', 'Gagal menyimpan laporan serah terima. Pastikan klaim belum pernah diproses.');
    }

    redirect('admin/pengembalian.php');
}

// Daftar antrean pengembalian aktif (menunggu pengambilan atau data lama yang belum ada dokumentasi)
// Barang yang sudah dikembalikan beserta dokumentasi otomatis keluar dari sini & Inventaris ke Riwayat Pengembalian
$q = trim($_GET['q'] ?? '');
$retSql = "
    SELECT cl.*, r.item_name, r.public_code, r.storage_location, c.category_name,
           u.name AS owner_name, u.nim AS owner_nim, u.email AS owner_email,
           hr.id AS handover_id, hr.handover_photo, hr.handover_date, hr.identity_type,
           hr.admin_notes, hr.status AS handover_status,
           a.name AS handover_admin_name, a.jabatan AS handover_admin_jabatan
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    JOIN categories c ON c.category_id = r.category_id
    JOIN users u ON u.user_id = cl.user_id
    LEFT JOIN handover_records hr ON hr.claim_id = cl.claim_id
    LEFT JOIN admins a ON a.admin_id = hr.admin_id
    WHERE (cl.claim_status = 'approved' OR (cl.claim_status = 'returned' AND hr.id IS NULL))
";
$retParams = [];
if ($q !== '') {
    $retSql .= " AND (r.public_code LIKE ? OR r.item_name LIKE ? OR u.name LIKE ? OR COALESCE(u.nim, '') LIKE ?)";
    $likeQ = "%$q%";
    $retParams[] = $likeQ;
    $retParams[] = $likeQ;
    $retParams[] = $likeQ;
    $retParams[] = $likeQ;
}
$retSql .= " ORDER BY FIELD(cl.claim_status, 'approved', 'returned'), cl.pickup_at DESC";
$retStmt = $pdo->prepare($retSql);
$retStmt->execute($retParams);
$returns = $retStmt->fetchAll();

$pageTitle = 'Pengembalian';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: #2F3185;">Pengembalian &amp; Serah Terima</h1>
    <div class="small text-muted">Unggah dokumen KTM/KTP, foto pemilik memegang barang, dan verifikasi ulang password admin sebelum menyelesaikan serah terima.</div>
  </div>
  <a href="<?= e(url('admin/riwayat-pengembalian.php')) ?>" class="btn btn-campus-secondary btn-sm">
    <i class="bi bi-clock-history me-1"></i> Riwayat Pengembalian
  </a>
</div>

<form method="get" class="campus-card p-3 mb-4 animate-fade-up">
  <div class="row g-2 align-items-center">
    <div class="col-md-9">
      <input type="text" name="q" class="form-control" placeholder="Cari kode barang, nama barang, nama pemilik, atau NIM..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-campus-primary flex-grow-1" style="background:#2F3185; border-color:#2F3185;">Filter</button>
      <a href="<?= e(url('admin/pengembalian.php')) ?>" class="btn btn-campus-secondary">Reset</a>
    </div>
  </div>
</form>

<div class="campus-card p-4 animate-fade-up">
  <?php if (empty($returns)): ?>
    <p class="text-muted small mb-0"><?= $q !== '' ? 'Tidak ada data pengembalian yang sesuai dengan pencarian.' : 'Belum ada barang yang menunggu pengambilan atau dikembalikan.' ?></p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light small text-muted">
          <tr>
            <th>Kode</th>
            <th>Barang</th>
            <th>Pemilik &amp; NIM</th>
            <th>Jadwal &amp; Lokasi</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($returns as $ret): ?>
            <tr>
              <td class="fw-semibold"><?= e($ret['public_code']) ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($ret['item_name']) ?></div>
                <div class="small text-muted"><?= e($ret['category_name']) ?></div>
              </td>
              <td>
                <div class="fw-semibold"><?= e($ret['owner_name']) ?></div>
                <div class="small text-muted"><?= e($ret['owner_nim'] ?: '-') ?></div>
              </td>
              <td class="small">
                <div><?= e(formatTanggal($ret['pickup_at'])) ?></div>
                <div class="text-muted"><?= e($ret['pickup_location'] ?: $ret['storage_location']) ?></div>
              </td>
              <td>
                <?php if ($ret['claim_status'] === 'approved'): ?>
                  <span class="badge-status" style="background:#FFBB0026; color:#805B00;">Menunggu Pengambilan</span>
                <?php else: ?>
                  <?= renderStatusBadge('returned') ?>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($ret['claim_status'] === 'approved'): ?>
                  <div class="d-flex flex-wrap gap-1">
                    <button type="button" class="btn btn-campus-secondary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#rescheduleModal<?= (int) $ret['claim_id'] ?>">
                      <i class="bi bi-calendar2-event me-1"></i> Ubah Jadwal
                    </button>
                    <button type="button" class="btn btn-campus-primary btn-sm text-nowrap" style="background:#2F3185; border-color:#2F3185;" data-bs-toggle="modal" data-bs-target="#handoverModal<?= (int) $ret['claim_id'] ?>">
                      <i class="bi bi-camera me-1"></i> Proses Serah Terima
                    </button>
                  </div>
                <?php elseif (empty($ret['handover_id'])): ?>
                  <button type="button" class="btn btn-sm" style="background:#FFBB002E; color:#805B00; border:1px solid #FFBB0088; font-weight:600; border-radius:9px;" data-bs-toggle="modal" data-bs-target="#handoverModal<?= (int) $ret['claim_id'] ?>">
                    <i class="bi bi-camera me-1"></i> Upload Foto Bukti
                  </button>
                <?php else: ?>
                  <button type="button" class="btn btn-sm" style="background:#1CBDB322; color:#126B65; font-weight:600; border-radius:9px;" data-bs-toggle="modal" data-bs-target="#handoverViewModal<?= (int) $ret['handover_id'] ?>">
                    <i class="bi bi-check-circle me-1"></i> Lihat Dokumentasi
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php foreach ($returns as $ret):
  $cid = (int) $ret['claim_id'];
  if ($ret['claim_status'] === 'approved'):
?>
  <!-- Modal Ubah Jadwal Pengambilan -->
  <div class="modal fade" id="rescheduleModal<?= $cid ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2" style="background: #FFBB00;"></div>
        <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">PERUBAHAN JADWAL &middot; <?= e($ret['public_code']) ?></div>
            <h5 class="font-serif-display modal-title mb-0" style="color: #2F3185;">Ubah Jadwal Pengambilan</h5>
          </div>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="update_schedule" value="1">
          <input type="hidden" name="claim_id" value="<?= $cid ?>">
          <div class="modal-body pt-2 small">
            <p class="text-muted mb-3">Perubahan jadwal akan langsung dikirim ke notifikasi <strong><?= e($ret['owner_name']) ?></strong>.</p>
            <div class="mb-2">
              <label class="form-label fw-semibold">Jadwal pengambilan baru *</label>
              <input type="datetime-local" name="pickup_at" class="form-control form-control-sm" value="<?= e($ret['pickup_at'] ? date('Y-m-d\TH:i', strtotime($ret['pickup_at'])) : date('Y-m-d\T10:00', strtotime('+1 day'))) ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label fw-semibold">Lokasi pengambilan *</label>
              <input type="text" name="pickup_location" class="form-control form-control-sm" value="<?= e($ret['pickup_location'] ?: ($ret['storage_location'] ?: 'Pos Induk Lost & Found (Gedung Rektorat)')) ?>" required>
            </div>
            <div>
              <label class="form-label fw-semibold">Catatan perubahan jadwal (opsional)</label>
              <textarea name="schedule_note" rows="2" class="form-control form-control-sm" placeholder="Contoh: Pos pindah sementara ke Pos Keamanan Gedung Siti Walidah."></textarea>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-campus-primary btn-sm px-3" style="background:#2F3185; border-color:#2F3185;">Simpan &amp; Kirim Notifikasi</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php
  endif;
  if (empty($ret['handover_id'])):
?>
  <!-- Modal Formulir Dokumentasi Serah Terima -->
  <div class="modal fade" id="handoverModal<?= $cid ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2" style="background: #2F3185;"></div>
        <div class="modal-header border-0 pb-1">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">DOKUMENTASI SERAH TERIMA &middot; <?= e($ret['public_code']) ?></div>
            <h5 class="font-serif-display modal-title mb-0" style="color: #2F3185;">Formulir Penyerahan Barang</h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form id="handoverForm<?= $cid ?>" method="post" enctype="multipart/form-data" onsubmit="return confirm('Konfirmasi serah terima barang <?= e(addslashes($ret['item_name'])) ?> kepada <?= e(addslashes($ret['owner_name'])) ?>? Status barang akan berubah menjadi Dikembalikan.');">
          <?= csrfField() ?>
          <input type="hidden" name="confirm_handover" value="1">
          <input type="hidden" name="claim_id" value="<?= $cid ?>">
          <div class="modal-body pt-2">
            <!-- Data otomatis dari klaim -->
            <div class="row g-2 mb-3">
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Nama penerima barang</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($ret['owner_name']) ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">NIM mahasiswa</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($ret['owner_nim'] ?: '-') ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Admin bertugas</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($admin['name']) ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Nama barang</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($ret['item_name']) ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Kategori barang</label>
                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($ret['category_name']) ?>" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Tanggal &amp; waktu serah terima</label>
                <input type="datetime-local" name="handover_date" class="form-control form-control-sm" value="<?= date('Y-m-d\TH:i') ?>" required>
              </div>
            </div>

            <!-- Upload KTM/KTP & foto pemilik memegang barang -->
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Jenis identitas yang diperiksa *</label>
                <select name="identity_type" class="form-select form-select-sm mb-2" required>
                  <option value="KTM">KTM (Kartu Tanda Mahasiswa)</option>
                  <option value="KTP">KTP (Kartu Tanda Penduduk)</option>
                </select>
                <label class="form-label small fw-semibold">Upload foto / scan KTM atau KTP *</label>
                <input type="file" name="identity_photo" id="identityInput<?= $cid ?>" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                <div class="upload-dropzone text-center p-2 d-flex align-items-center justify-content-center" style="height: 120px;" role="button" tabindex="0" data-dropzone="identityInput<?= $cid ?>" title="Klik atau tarik file KTM/KTP ke sini">
                  <img data-dropzone-img src="" alt="Preview KTM/KTP" class="img-fluid rounded-2 d-none" style="max-height: 104px; object-fit: contain;">
                  <span data-dropzone-placeholder class="small text-muted"><i class="bi bi-card-heading fs-4 d-block mb-1"></i>Klik / tarik file KTM atau KTP</span>
                </div>
                <div class="form-check mt-2 p-2 ps-4 rounded-3 border" style="background: #FFBB001F; border-color: #FFBB00AA !important;">
                  <input class="form-check-input checkbox-high-contrast" type="checkbox" name="identity_verified" id="idVerified<?= $cid ?>" value="1" required>
                  <label class="form-check-label small fw-semibold" for="idVerified<?= $cid ?>" style="color: #6b4c00;">
                    Identitas asli sesuai dengan data pengaju klaim
                  </label>
                </div>
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold">Upload foto pemilik memegang barang *</label>
                <input type="file" name="handover_photo" id="handoverInput<?= $cid ?>" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" required>
                <div class="upload-dropzone text-center p-2 d-flex align-items-center justify-content-center" style="height: 120px;" role="button" tabindex="0" data-dropzone="handoverInput<?= $cid ?>" title="Klik atau tarik foto serah terima ke sini">
                  <img data-dropzone-img src="" alt="Preview foto serah terima" class="img-fluid rounded-2 d-none" style="max-height: 104px; object-fit: contain;">
                  <span data-dropzone-placeholder class="small text-muted"><i class="bi bi-image fs-4 d-block mb-1"></i>Klik / tarik foto serah terima</span>
                </div>
                <div class="text-muted mt-1 mb-2" style="font-size: 11px;">Foto wajib memperlihatkan pemilik memegang barang (JPG/PNG/WEBP, maks. 5 MB).</div>
                <label class="form-label small fw-semibold">Catatan serah terima (opsional)</label>
                <textarea name="admin_notes" rows="2" class="form-control form-control-sm" placeholder="Contoh: Barang diterima dalam kondisi lengkap dan baik."></textarea>
              </div>
            </div>

            <!-- Verifikasi ulang password admin -->
            <div class="p-3 rounded-3 bg-light border">
              <label class="form-label small fw-bold text-danger mb-1">
                <i class="bi bi-shield-lock me-1"></i>Verifikasi Ulang Password Admin *
              </label>
              <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Masukkan password akun admin Anda untuk mengonfirmasi" required>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-campus-primary btn-sm px-3" style="background:#1CBDB3; border-color:#1CBDB3; color:#0d4a46;">
              <i class="bi bi-check2-circle me-1"></i> Konfirmasi Serah Terima
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php else:
  $hid = (int) $ret['handover_id'];
  $hPhotos = parseHandoverPhotos($ret['handover_photo']);
  $idExt = $hPhotos['identity_photo'] ? strtolower(pathinfo($hPhotos['identity_photo'], PATHINFO_EXTENSION)) : '';
?>
  <!-- Modal Dokumentasi Serah Terima Tersimpan -->
  <div class="modal fade" id="handoverViewModal<?= $hid ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2" style="background: #1CBDB3;"></div>
        <div class="modal-header border-0 pb-1">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <span class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">DOKUMENTASI SERAH TERIMA &middot; <?= e($ret['public_code']) ?></span>
              <?= renderStatusBadge('returned') ?>
            </div>
            <h5 class="font-serif-display modal-title mb-0" style="color: #2F3185;"><?= e($ret['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body pt-2 pb-4">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <div class="small fw-semibold mb-1" style="color: var(--warna-ink);">Foto Pemilik Memegang Barang</div>
              <div class="rounded-4 border overflow-hidden text-center p-2" style="background: var(--warna-mist); min-height: 200px; display:flex; align-items:center; justify-content:center;">
                <?php if ($hPhotos['handover_photo']): ?>
                  <a href="<?= e(handoverDocUrl($hid, 'handover')) ?>" target="_blank" rel="noopener">
                    <img src="<?= e(handoverDocUrl($hid, 'handover')) ?>" alt="Foto serah terima" class="img-fluid rounded-3" style="max-height: 220px; object-fit: contain;">
                  </a>
                <?php else: ?>
                  <span class="small text-muted">Tidak tersedia</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="small fw-semibold mb-1" style="color: var(--warna-ink);">Dokumen Identitas (<?= e($ret['identity_type']) ?>)</div>
              <div class="rounded-4 border overflow-hidden text-center p-2" style="background: var(--warna-mist); min-height: 200px; display:flex; align-items:center; justify-content:center;">
                <?php if ($hPhotos['identity_photo']): ?>
                  <?php if ($idExt === 'pdf'): ?>
                    <a href="<?= e(handoverDocUrl($hid, 'identity')) ?>" target="_blank" rel="noopener" class="btn btn-campus-secondary btn-sm">
                      <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Buka File <?= e($ret['identity_type']) ?> (PDF)
                    </a>
                  <?php else: ?>
                    <a href="<?= e(handoverDocUrl($hid, 'identity')) ?>" target="_blank" rel="noopener">
                      <img src="<?= e(handoverDocUrl($hid, 'identity')) ?>" alt="Dokumen identitas" class="img-fluid rounded-3" style="max-height: 220px; object-fit: contain;">
                    </a>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="small text-muted">Dokumen identitas belum dilampirkan</span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="row g-2 small">
            <div class="col-md-4">
              <div class="p-2 px-3 rounded-3 bg-light border h-100">
                <div class="text-muted">Penerima</div>
                <div class="fw-semibold"><?= e($ret['owner_name']) ?> (<?= e($ret['owner_nim'] ?: '-') ?>)</div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-2 px-3 rounded-3 bg-light border h-100">
                <div class="text-muted">Waktu Serah Terima</div>
                <div class="fw-semibold"><?= e(date('d M Y, H:i', strtotime($ret['handover_date']))) ?> WIB</div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-2 px-3 rounded-3 bg-light border h-100">
                <div class="text-muted">Admin Bertugas</div>
                <div class="fw-semibold"><?= e($ret['handover_admin_name'] ?: '-') ?></div>
              </div>
            </div>
            <?php if (!empty($ret['admin_notes'])): ?>
              <div class="col-12">
                <div class="p-2 px-3 rounded-3 bg-light border">
                  <div class="text-muted">Catatan Serah Terima</div>
                  <div><?= nl2br(e($ret['admin_notes'])) ?></div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endif; endforeach; ?>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
