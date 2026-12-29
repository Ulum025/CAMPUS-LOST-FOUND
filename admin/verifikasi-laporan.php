<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

// Proses keputusan verifikasi laporan atau klaim (alasan wajib saat menolak)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['entity_type'], $_POST['decision'])) {
    verifyCsrfOrFail();
    $entityType = $_POST['entity_type'];
    $decision = $_POST['decision']; // approve | reject
    $notes = trim($_POST['notes'] ?? '');

    if (!in_array($decision, ['approve', 'reject'], true)) {
        redirect('admin/verifikasi-laporan.php');
    }

    if ($decision === 'reject' && $notes === '') {
        setFlash('danger', 'Alasan penolakan wajib diisi agar mahasiswa dapat memperbaiki pengajuannya.');
        redirect('admin/verifikasi-laporan.php');
    }

    if ($entityType === 'report') {
        $rid = (int) ($_POST['report_id'] ?? 0);
        $repStmt = $pdo->prepare('SELECT * FROM reports WHERE report_id = ? LIMIT 1');
        $repStmt->execute([$rid]);
        $rep = $repStmt->fetch();

        if (!$rep) {
            setFlash('danger', 'Laporan tidak ditemukan.');
        } elseif (!in_array($rep['status'], ['pending', 'verified'], true)) {
            setFlash('warning', "Laporan {$rep['public_code']} sudah diproses sebelumnya dan tidak dapat diubah ulang.");
        } else {
            $newStatus = $decision === 'approve' ? 'published' : 'rejected';
            $verStatus = $decision === 'approve' ? 'approved' : 'rejected';

            $pdo->prepare('UPDATE reports SET status = ? WHERE report_id = ?')->execute([$newStatus, $rid]);
            $pdo->prepare("INSERT INTO verifications (admin_id, report_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, 'report', ?, ?, 'physical')")
                ->execute([$admin['admin_id'], $rid, $verStatus, $notes !== '' ? $notes : null]);

            logAdminActivity($pdo, (int) $admin['admin_id'], 'VERIFY_REPORT', "Verifikasi laporan {$rep['public_code']} ({$rep['item_name']}) -> $newStatus" . ($notes !== '' ? " | Catatan: $notes" : ''), 'report', $rid);
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE admin_id = ? AND report_id = ?')->execute([(int) $admin['admin_id'], $rid]);

            if (!empty($rep['user_id'])) {
                $msg = $decision === 'approve'
                    ? "Laporan {$rep['item_name']} ({$rep['public_code']}) telah disetujui dan dipublikasikan."
                    : "Laporan {$rep['item_name']} ({$rep['public_code']}) ditolak. Alasan: $notes. Silakan ajukan laporan ulang dengan data yang lebih lengkap.";
                addNotification($pdo, (int) $rep['user_id'], $rid, $msg);
            }

            setFlash(
                'success',
                $decision === 'approve'
                    ? "Laporan {$rep['public_code']} berhasil disetujui dan dipublikasikan."
                    : "Laporan {$rep['public_code']} ditolak. Alasan telah dikirim ke mahasiswa."
            );
        }
    } elseif ($entityType === 'claim') {
        $cid = (int) ($_POST['claim_id'] ?? 0);
        $clStmt = $pdo->prepare('SELECT cl.*, r.item_name, r.public_code FROM claims cl JOIN reports r ON r.report_id = cl.report_id WHERE cl.claim_id = ? LIMIT 1');
        $clStmt->execute([$cid]);
        $cl = $clStmt->fetch();

        if (!$cl) {
            setFlash('danger', 'Data klaim tidak ditemukan.');
        } elseif ($cl['claim_status'] !== 'pending') {
            setFlash('warning', 'Klaim ini sudah diproses sebelumnya dan tidak dapat diubah ulang.');
        } else {
            if ($decision === 'approve') {
                $otherActiveStmt = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE report_id = ? AND claim_id <> ? AND claim_status IN ('approved', 'returned')");
                $otherActiveStmt->execute([(int) $cl['report_id'], $cid]);
                if ((int) $otherActiveStmt->fetchColumn() > 0) {
                    setFlash('warning', "Barang {$cl['public_code']} sudah memiliki klaim lain yang disetujui atau telah dikembalikan.");
                    redirect('admin/verifikasi-laporan.php');
                }
                $pickupAt = trim($_POST['pickup_at'] ?? '');
                $pickupLoc = trim($_POST['pickup_location'] ?? 'Pos Induk Lost & Found (Gedung Rektorat)');
                if ($pickupLoc === '') {
                    $pickupLoc = 'Pos Induk Lost & Found (Gedung Rektorat)';
                }
                $pickupDt = $pickupAt !== '' ? date('Y-m-d H:i:s', strtotime($pickupAt)) : date('Y-m-d 10:00:00', strtotime('+1 day'));

                $pdo->prepare("UPDATE claims SET claim_status = 'approved', pickup_at = ?, pickup_location = ? WHERE claim_id = ?")
                    ->execute([$pickupDt, $pickupLoc, $cid]);
                $pdo->prepare("UPDATE reports SET status = 'claim' WHERE report_id = ?")->execute([$cl['report_id']]);
                $pdo->prepare("INSERT INTO verifications (admin_id, report_id, claim_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, ?, 'claim', 'approved', ?, 'document')")
                    ->execute([$admin['admin_id'], $cl['report_id'], $cid, $notes !== '' ? $notes : 'Bukti kepemilikan cocok.']);

                logAdminActivity($pdo, (int) $admin['admin_id'], 'APPROVE_CLAIM', "Menyetujui klaim #$cid untuk {$cl['public_code']} ({$cl['item_name']}).", 'claim', $cid);
                $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE admin_id = ? AND report_id = ?')->execute([(int) $admin['admin_id'], (int) $cl['report_id']]);
                $jadwalLabel = formatTanggal($pickupDt) . ', ' . date('H:i', strtotime($pickupDt)) . ' WIB';
                $noteSuffix = $notes !== '' ? " Catatan: $notes" : '';
                addNotification($pdo, (int) $cl['user_id'], (int) $cl['report_id'], "Klaim Anda untuk {$cl['item_name']} ({$cl['public_code']}) DISETUJUI. Jadwal pengambilan: $jadwalLabel di $pickupLoc.$noteSuffix");
                setFlash('success', "Klaim {$cl['public_code']} disetujui dan masuk ke antrean Pengembalian.");
            } else {
                $pdo->prepare("UPDATE claims SET claim_status = 'rejected' WHERE claim_id = ?")->execute([$cid]);
                $remStmt = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE report_id = ? AND claim_id <> ? AND claim_status IN ('pending', 'approved')");
                $remStmt->execute([(int) $cl['report_id'], $cid]);
                if ((int) $remStmt->fetchColumn() === 0) {
                    $pdo->prepare("UPDATE reports SET status = 'published' WHERE report_id = ? AND status = 'claim'")->execute([$cl['report_id']]);
                }
                $pdo->prepare("INSERT INTO verifications (admin_id, report_id, claim_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, ?, 'claim', 'rejected', ?, 'document')")
                    ->execute([$admin['admin_id'], $cl['report_id'], $cid, $notes]);

                logAdminActivity($pdo, (int) $admin['admin_id'], 'REJECT_CLAIM', "Menolak klaim #$cid untuk {$cl['public_code']} ({$cl['item_name']}) | Alasan: $notes", 'claim', $cid);
                $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE admin_id = ? AND report_id = ?')->execute([(int) $admin['admin_id'], (int) $cl['report_id']]);
                addNotification($pdo, (int) $cl['user_id'], (int) $cl['report_id'], "Klaim Anda untuk {$cl['item_name']} ({$cl['public_code']}) ditolak. Alasan: $notes. Silakan ajukan klaim ulang jika memiliki bukti pendukung tambahan.");
                setFlash('success', "Klaim {$cl['public_code']} ditolak. Alasan telah dikirim ke mahasiswa.");
            }
        }
    }

    redirect('admin/verifikasi-laporan.php');
}

// Ambil seluruh foto barang agar bisa langsung dilihat admin di dalam modal verifikasi
$photosByReport = [];
$photoRows = $pdo->query("SELECT report_id, photo_url, angle FROM report_photos ORDER BY FIELD(angle, 'front', 'back', 'side', 'detail'), photo_id ASC")->fetchAll();
foreach ($photoRows as $pr) {
    $photosByReport[(int) $pr['report_id']][] = $pr;
}
$angleLabels = ['front' => 'Depan', 'back' => 'Belakang', 'side' => 'Samping', 'detail' => 'Detail'];

// Ambil antrean laporan menunggu verifikasi
$pendingReports = $pdo->query("
    SELECT r.*, COALESCE(u.name, a.name, 'Petugas Pos') AS reporter_name, c.category_name
    FROM reports r
    LEFT JOIN users u ON u.user_id = r.user_id
    LEFT JOIN admins a ON a.admin_id = r.admin_id
    JOIN categories c ON c.category_id = r.category_id
    WHERE r.status IN ('pending', 'verified')
    ORDER BY r.created_at DESC, r.report_id DESC
")->fetchAll();

// Ambil antrean klaim menunggu verifikasi
$pendingClaims = $pdo->query("
    SELECT cl.*, r.item_name, r.public_code, r.location, r.private_details, r.storage_location,
           c.category_name, u.name AS reporter_name, u.email AS reporter_email
    FROM claims cl
    JOIN reports r ON r.report_id = cl.report_id
    JOIN categories c ON c.category_id = r.category_id
    JOIN users u ON u.user_id = cl.user_id
    WHERE cl.claim_status = 'pending'
    ORDER BY cl.created_at DESC, cl.claim_id DESC
")->fetchAll();

$queueItems = [];
foreach ($pendingReports as $r) {
    $queueItems[] = [
        'entity' => 'report',
        'id' => (int) $r['report_id'],
        'code' => $r['public_code'],
        'kind' => $r['report_type'], // lost | found
        'item_name' => $r['item_name'],
        'category_name' => $r['category_name'],
        'reporter_name' => $r['reporter_name'],
        'submitted_at' => $r['created_at'] ?: $r['report_date'],
        'status' => $r['status'],
        'raw' => $r,
    ];
}
foreach ($pendingClaims as $cl) {
    $queueItems[] = [
        'entity' => 'claim',
        'id' => (int) $cl['claim_id'],
        'code' => 'CLM-' . str_pad((string) $cl['claim_id'], 4, '0', STR_PAD_LEFT),
        'kind' => 'claim',
        'item_name' => $cl['item_name'],
        'category_name' => $cl['category_name'],
        'reporter_name' => $cl['reporter_name'],
        'submitted_at' => $cl['created_at'],
        'status' => 'pending',
        'raw' => $cl,
    ];
}
usort($queueItems, static fn (array $a, array $b): int => strcmp((string) $b['submitted_at'], (string) $a['submitted_at']));

$countLaporan = count($pendingReports);
$countKlaim = count($pendingClaims);
$totalQueue = $countLaporan + $countKlaim;

// Filter riwayat verifikasi
$filterJenis = trim($_GET['jenis'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$filterDari = trim($_GET['dari'] ?? '');
$filterSampai = trim($_GET['sampai'] ?? '');
$hasHistoryFilter = $filterJenis !== '' || $filterStatus !== '' || $filterDari !== '' || $filterSampai !== '';

$histSql = "
    SELECT v.*,
           r.public_code, r.item_name, r.report_type, r.location, r.description, r.private_details, r.status AS current_report_status,
           c.category_name,
           va.name AS admin_name,
           COALESCE(ru.name, ra.name, 'Petugas Pos') AS report_reporter_name,
           cu.name AS claimant_name,
           cl.claim_description, cl.brand, cl.color, cl.serial_number, cl.proof_of_ownership,
           cl.pickup_at, cl.pickup_location, cl.claim_status
    FROM verifications v
    JOIN reports r ON r.report_id = v.report_id
    JOIN categories c ON c.category_id = r.category_id
    JOIN admins va ON va.admin_id = v.admin_id
    LEFT JOIN users ru ON ru.user_id = r.user_id
    LEFT JOIN admins ra ON ra.admin_id = r.admin_id
    LEFT JOIN claims cl ON cl.claim_id = v.claim_id
    LEFT JOIN users cu ON cu.user_id = cl.user_id
    WHERE 1=1
";
$histParams = [];
if ($filterJenis === 'lost' || $filterJenis === 'found') {
    $histSql .= " AND v.verification_type = 'report' AND r.report_type = ?";
    $histParams[] = $filterJenis;
} elseif ($filterJenis === 'claim') {
    $histSql .= " AND v.verification_type = 'claim'";
}
if ($filterStatus === 'approved' || $filterStatus === 'rejected') {
    $histSql .= ' AND v.verification_status = ?';
    $histParams[] = $filterStatus;
}
if ($filterDari !== '') {
    $histSql .= ' AND DATE(v.verified_at) >= ?';
    $histParams[] = $filterDari;
}
if ($filterSampai !== '') {
    $histSql .= ' AND DATE(v.verified_at) <= ?';
    $histParams[] = $filterSampai;
}
$histSql .= ' ORDER BY v.verified_at DESC, v.verification_id DESC LIMIT 100';

$histStmt = $pdo->prepare($histSql);
$histStmt->execute($histParams);
$historyVerifications = $histStmt->fetchAll();

function renderVerifyKindBadge(string $kind): string
{
    return match ($kind) {
        'lost'  => '<span class="d-inline-flex align-items-center gap-1 fw-semibold small" style="color:#1e40af;"><span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width:24px;height:24px;background:#e0ecff;color:#2455A0;"><i class="bi bi-file-earmark-text"></i></span>Laporan Kehilangan</span>',
        'found' => '<span class="d-inline-flex align-items-center gap-1 fw-semibold small" style="color:#176B40;"><span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width:24px;height:24px;background:#d9f2e3;color:#176B40;"><i class="bi bi-box-seam"></i></span>Laporan Penemuan</span>',
        default => '<span class="d-inline-flex align-items-center gap-1 fw-semibold small" style="color:#5136A5;"><span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width:24px;height:24px;background:#efe9ff;color:#5136A5;"><i class="bi bi-shield-check"></i></span>Pengajuan Klaim</span>',
    };
}

$pageTitle = 'Verifikasi';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<style>
  .verify-tabs { display: flex; flex-wrap: wrap; gap: 6px; border-bottom: 1px solid #dde6f2; margin-bottom: 20px; }
  .verify-tab-link {
    display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px;
    border-radius: 12px 12px 0 0; text-decoration: none; font-weight: 600; font-size: 14px;
    color: var(--warna-muted); background: #edf2f8; border: 1px solid transparent; border-bottom: 0;
    transition: all 0.2s ease;
  }
  .verify-tab-link:hover { color: var(--warna-ink); background: #e4ecf6; }
  .verify-tab-link.active {
    background: #fff; color: #203b60; border-color: #dde6f2;
    box-shadow: inset 0 3px 0 #203b60; margin-bottom: -1px; padding-bottom: 11px;
  }
  .verify-pill-count {
    font-size: 11.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px;
  }
</style>

<!-- Tab Navigasi Atas -->
<div class="verify-tabs animate-fade-up">
  <a href="<?= e(url('admin/verifikasi-laporan.php')) ?>" class="verify-tab-link active">
    <i class="bi bi-file-earmark-check"></i>
    <span>Verifikasi Baru</span>
    <span class="verify-pill-count bg-danger text-white"><?= $totalQueue ?></span>
  </a>
</div>

<!-- Bagian Atas: Antrean Verifikasi Baru -->
<div class="campus-card p-3 p-md-4 mb-4 animate-fade-up">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Verifikasi Baru</h1>
        <div class="small text-muted">Laporan dan klaim yang menunggu pemeriksaan dan keputusan admin.</div>
      </div>
      <div class="d-flex gap-2">
        <span class="verify-pill-count" style="background:#dceaff; color:#2455A0;">Laporan: <?= $countLaporan ?></span>
        <span class="verify-pill-count" style="background:#efe9ff; color:#5136A5;">Klaim: <?= $countKlaim ?></span>
      </div>
    </div>

    <?php if (empty($queueItems)): ?>
      <div class="text-center py-4 text-muted small">
        <i class="bi bi-check2-circle fs-2 text-success d-block mb-1"></i>
        Semua laporan dan klaim baru sudah diproses.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light small text-muted">
            <tr>
              <th>Kode</th>
              <th>Jenis</th>
              <th>Barang</th>
              <th>Pelapor</th>
              <th>Tanggal Diajukan</th>
              <th>Status</th>
              <th>Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($queueItems as $q):
              $modalId = $q['entity'] === 'claim' ? 'queueClaimModal' . $q['id'] : 'queueReportModal' . $q['id'];
            ?>
              <tr>
                <td class="fw-semibold text-nowrap"><?= e($q['code']) ?></td>
                <td class="text-nowrap"><?= renderVerifyKindBadge($q['kind']) ?></td>
                <td>
                  <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($q['item_name']) ?></div>
                  <div class="small text-muted"><?= e($q['category_name']) ?></div>
                </td>
                <td><?= e($q['reporter_name']) ?></td>
                <td class="small text-nowrap"><?= e(formatTanggal($q['submitted_at'])) ?>, <?= e(date('H:i', strtotime((string) $q['submitted_at']))) ?></td>
                <td><?= renderStatusBadge($q['status']) ?></td>
                <td>
                  <div class="d-flex flex-wrap gap-1 align-items-center">
                    <button type="button" class="btn btn-campus-mist btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#<?= e($modalId) ?>">
                      <i class="bi bi-eye me-1"></i>Lihat
                    </button>
                    <?php if ($q['entity'] === 'report'): ?>
                      <form method="post" class="m-0">
                        <?= csrfField() ?>
                        <input type="hidden" name="entity_type" value="report">
                        <input type="hidden" name="report_id" value="<?= $q['id'] ?>">
                        <input type="hidden" name="decision" value="approve">
                        <button type="submit" class="btn btn-campus-primary btn-sm text-nowrap">
                          <i class="bi bi-check-lg me-1"></i>Setujui
                        </button>
                      </form>
                    <?php else: ?>
                      <button type="button" class="btn btn-campus-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#approveClaimModal<?= $q['id'] ?>">
                        <i class="bi bi-check-lg me-1"></i>Setujui
                      </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm text-nowrap" style="background:#fff; color:#A52828; border:1px solid #f1b7b7; font-weight:600; border-radius:9px;" data-open-reject data-entity="<?= e($q['entity']) ?>" data-id="<?= $q['id'] ?>" data-label="<?= e($q['code'] . ' · ' . $q['item_name']) ?>">
                      <i class="bi bi-x-lg me-1"></i>Tolak
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
  <?php endif; ?>
</div>

<!-- Bagian Bawah: Riwayat Verifikasi (read-only) -->
<div class="campus-card p-3 p-md-4 animate-fade-up">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
      <h2 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);">Riwayat Verifikasi</h2>
      <div class="small text-muted">Seluruh laporan dan klaim yang sudah diproses (disetujui atau ditolak).</div>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
      <select name="jenis" class="form-select form-select-sm" style="width: auto; min-width: 145px;">
        <option value="">Semua Jenis</option>
        <option value="lost" <?= $filterJenis === 'lost' ? 'selected' : '' ?>>Laporan Kehilangan</option>
        <option value="found" <?= $filterJenis === 'found' ? 'selected' : '' ?>>Laporan Penemuan</option>
        <option value="claim" <?= $filterJenis === 'claim' ? 'selected' : '' ?>>Pengajuan Klaim</option>
      </select>
      <select name="status" class="form-select form-select-sm" style="width: auto; min-width: 130px;">
        <option value="">Semua Status</option>
        <option value="approved" <?= $filterStatus === 'approved' ? 'selected' : '' ?>>Disetujui</option>
        <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
      </select>
      <input type="date" name="dari" class="form-control form-control-sm" style="width: auto;" value="<?= e($filterDari) ?>" title="Dari tanggal">
      <input type="date" name="sampai" class="form-control form-control-sm" style="width: auto;" value="<?= e($filterSampai) ?>" title="Sampai tanggal">
      <button type="submit" class="btn btn-campus-primary btn-sm">Filter</button>
      <?php if ($hasHistoryFilter): ?>
        <a href="<?= e(url('admin/verifikasi-laporan.php')) ?>" class="btn btn-campus-secondary btn-sm">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <?php if (empty($historyVerifications)): ?>
    <p class="text-muted small mb-0">Belum ada riwayat verifikasi sesuai filter yang dipilih.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light small text-muted">
          <tr>
            <th>Kode</th>
            <th>Jenis</th>
            <th>Barang</th>
            <th>Pelapor</th>
            <th>Keputusan</th>
            <th>Catatan / Alasan</th>
            <th>Tanggal Diproses</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($historyVerifications as $v):
            $isClaim = $v['verification_type'] === 'claim' && !empty($v['claim_id']);
            $hCode = $isClaim ? 'CLM-' . str_pad((string) $v['claim_id'], 4, '0', STR_PAD_LEFT) : $v['public_code'];
            $hKind = $isClaim ? 'claim' : $v['report_type'];
            $hPerson = $isClaim ? ($v['claimant_name'] ?: '-') : $v['report_reporter_name'];
          ?>
            <tr>
              <td class="fw-semibold text-nowrap"><?= e($hCode) ?></td>
              <td class="text-nowrap"><?= renderVerifyKindBadge($hKind) ?></td>
              <td><?= e($v['item_name']) ?></td>
              <td><?= e($hPerson) ?></td>
              <td><?= renderStatusBadge($v['verification_status']) ?></td>
              <td class="small" style="max-width: 260px;">
                <?= !empty($v['notes']) ? e($v['notes']) : '<span class="text-muted">&ndash;</span>' ?>
              </td>
              <td class="small text-nowrap">
                <div><?= e(formatTanggal($v['verified_at'])) ?>, <?= e(date('H:i', strtotime((string) $v['verified_at']))) ?></div>
                <div class="text-muted" style="font-size: 11px;">Oleh: <?= e($v['admin_name']) ?></div>
              </td>
              <td>
                <button type="button" class="btn btn-campus-mist btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#histDetailModal<?= (int) $v['verification_id'] ?>">
                  <i class="bi bi-eye me-1"></i>Detail
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tolak Verifikasi (Wajib Alasan) -->
<div class="modal fade" id="rejectVerifyModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
      <div class="modal-accent-bar mt-2" style="background: #dc3545;"></div>
      <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
        <div>
          <h5 class="font-serif-display modal-title mb-1" style="color: var(--warna-ink);">Tolak Verifikasi</h5>
          <p class="small text-muted mb-0">Berikan alasan agar mahasiswa dapat memperbaiki pengajuannya.</p>
        </div>
        <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" id="rejectVerifyForm">
        <?= csrfField() ?>
        <input type="hidden" name="entity_type" id="rejectEntityType" value="report">
        <input type="hidden" name="report_id" id="rejectReportId" value="">
        <input type="hidden" name="claim_id" id="rejectClaimId" value="">
        <input type="hidden" name="decision" value="reject">
        <div class="modal-body pt-2">
          <div class="small fw-semibold px-3 py-2 rounded-3 bg-light border mb-3" id="rejectTargetLabel" style="color: var(--warna-ink);">-</div>
          <label for="rejectReasonInput" class="form-label small fw-semibold d-flex align-items-center gap-2">
            <span>Alasan penolakan</span>
            <span class="badge rounded-pill" style="background:#FCE0E0; color:#A52828; font-size: 10.5px;">Wajib</span>
          </label>
          <textarea name="notes" id="rejectReasonInput" rows="3" class="form-control" placeholder="Contoh: Informasi lokasi kehilangan belum lengkap. Mohon cantumkan gedung dan area kejadian." required></textarea>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-campus-danger btn-sm px-3">Konfirmasi Penolakan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Lihat & Setujui Antrean (di luar tabel) -->
<?php foreach ($queueItems as $q):
  $raw = $q['raw'];
  if ($q['entity'] === 'report'):
?>
  <div class="modal fade" id="queueReportModal<?= $q['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;"><?= e($q['code']) ?> &middot; <?= $raw['report_type'] === 'lost' ? 'LAPORAN KEHILANGAN' : 'LAPORAN PENEMUAN' ?></div>
            <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($raw['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body pt-2 pb-4 small">
          <div class="p-3 rounded-3 bg-light border mb-2">
            <div class="text-muted">Pelapor</div>
            <div class="fw-semibold"><?= e($raw['reporter_name']) ?></div>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-7">
              <div class="p-3 rounded-3 bg-light border h-100">
                <div class="text-muted mb-1">Lokasi</div>
                <?= renderLocationChips($raw['location']) ?>
              </div>
            </div>
            <div class="col-5">
              <div class="p-3 rounded-3 bg-light border h-100">
                <div class="text-muted">Tanggal Kejadian</div>
                <div class="fw-semibold"><?= e(formatTanggal($raw['report_date'])) ?></div>
              </div>
            </div>
          </div>
          <div class="p-3 rounded-3 bg-light border mb-2">
            <div class="text-muted">Deskripsi</div>
            <div><?= nl2br(e($raw['description'])) ?></div>
          </div>
          <?php if (!empty($raw['private_details'])): ?>
            <div class="p-3 rounded-3 mb-2" style="background: var(--warna-cream); border: 1px solid #f0e6c2;">
              <div class="fw-bold" style="color: var(--warna-ink);">Ciri Khusus Privat</div>
              <div><?= nl2br(e($raw['private_details'])) ?></div>
            </div>
          <?php endif; ?>
          <?php $repPhotos = $photosByReport[$q['id']] ?? []; ?>
          <div class="p-3 rounded-3 bg-light border">
            <div class="fw-bold mb-2" style="color: var(--warna-ink);"><i class="bi bi-images me-1 text-primary"></i>Foto Barang</div>
            <?php if (empty($repPhotos)): ?>
              <div class="text-muted">Tidak ada foto dilampirkan (laporan kehilangan tanpa upload foto).</div>
            <?php else: ?>
              <div class="row g-2">
                <?php foreach ($repPhotos as $rp): ?>
                  <div class="col-4">
                    <a href="<?= e(url($rp['photo_url'])) ?>" target="_blank" rel="noopener" class="d-block rounded-3 overflow-hidden border bg-white p-1 text-center text-decoration-none">
                      <img src="<?= e(url($rp['photo_url'])) ?>" alt="Foto <?= e($raw['item_name']) ?>" class="img-fluid rounded-2" style="height: 92px; width: 100%; object-fit: cover;">
                      <div class="text-muted mt-1" style="font-size: 11px;"><?= e($angleLabels[$rp['angle']] ?? ucfirst($rp['angle'])) ?></div>
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php else:
  $proof = json_decode($raw['proof_of_ownership'] ?? '{}', true) ?: [];
  $hasProofPath = !empty($proof['path']);
  $proofUrl = $hasProofPath ? url($proof['path']) : '';
  $proofDisplayName = $proof['file'] ?? ($hasProofPath ? basename($proof['path']) : '');
  $proofExt = $hasProofPath ? strtolower(pathinfo($proof['path'], PATHINFO_EXTENSION)) : '';
?>
  <div class="modal fade" id="queueClaimModal<?= $q['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;"><?= e($q['code']) ?> &middot; PENGAJUAN KLAIM</div>
            <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($raw['item_name']) ?> (<?= e($raw['public_code']) ?>)</h5>
          </div>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body pt-2 pb-4 small">
          <div class="row g-3">
            <div class="col-md-6">
              <div class="p-3 rounded-3 bg-light border h-100">
                <div class="fw-bold mb-1" style="color: var(--warna-ink);">Pengaju: <?= e($raw['reporter_name']) ?></div>
                <p class="mb-2"><?= nl2br(e($raw['claim_description'])) ?></p>
                <div><strong>Merek:</strong> <?= e($raw['brand'] ?: '-') ?> &middot; <strong>Warna:</strong> <?= e($raw['color'] ?: '-') ?></div>
                <div><strong>No. Seri:</strong> <?= e($raw['serial_number'] ?: '-') ?></div>
                <?php if ($proofDisplayName !== '' || !empty($proof['note'])): ?>
                  <div class="mt-2 p-2 px-3 rounded-3 bg-white border d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="flex-grow-1" style="min-width: 0;">
                      <div class="fw-bold"><i class="bi bi-paperclip text-primary me-1"></i>Bukti / Nota Pengaju</div>
                      <?php if ($proofDisplayName !== ''): ?><div class="text-truncate"><?= e($proofDisplayName) ?></div><?php endif; ?>
                      <?php if (!empty($proof['note'])): ?><div class="text-muted">Catatan: <?= e($proof['note']) ?></div><?php endif; ?>
                    </div>
                    <?php if ($hasProofPath): ?>
                      <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-open-submodal="#vProofModal<?= $q['id'] ?>" data-parent-modal="#queueClaimModal<?= $q['id'] ?>">Lihat Bukti</button>
                        <a href="<?= e($proofUrl) ?>" download="<?= e($proofDisplayName) ?>" class="btn btn-sm btn-light border"><i class="bi bi-download"></i></a>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="p-3 rounded-3 mb-3" style="background: var(--warna-cream); border: 1px solid #f0e6c2;">
                <div class="fw-bold mb-1" style="color: var(--warna-ink);">Ciri Khusus Privat (Data Petugas)</div>
                <p class="mb-0"><?= nl2br(e($raw['private_details'] ?: 'Tidak ada catatan privat tambahan.')) ?></p>
              </div>
              <?php
              $clItemPhotos = $photosByReport[(int) $raw['report_id']] ?? [];
              $clItemThumb = !empty($clItemPhotos[0]['photo_url']) ? $clItemPhotos[0]['photo_url'] : null;
              ?>
              <div class="row g-2">
                <div class="col-6">
                  <div class="p-2 rounded-3 bg-light border text-center h-100">
                    <div class="fw-semibold mb-1" style="font-size: 11px; color: var(--warna-ink);">Foto Barang Temuan</div>
                    <?php if ($clItemThumb): ?>
                      <img src="<?= e(url($clItemThumb)) ?>" alt="Foto barang" class="img-fluid rounded-2" style="max-height: 120px; object-fit: contain;">
                    <?php else: ?>
                      <div class="text-muted py-4" style="font-size: 11px;">Tidak ada foto</div>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="col-6">
                  <div class="p-2 rounded-3 bg-light border text-center h-100">
                    <div class="fw-semibold mb-1" style="font-size: 11px; color: var(--warna-ink);">Foto Bukti Mahasiswa</div>
                    <?php if ($hasProofPath): ?>
                      <?php if ($proofExt === 'pdf'): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary my-3" data-open-submodal="#vProofModal<?= $q['id'] ?>" data-parent-modal="#queueClaimModal<?= $q['id'] ?>"><i class="bi bi-file-earmark-pdf me-1"></i>Buka PDF</button>
                      <?php else: ?>
                        <img src="<?= e($proofUrl) ?>" alt="Bukti mahasiswa" class="img-fluid rounded-2" style="max-height: 120px; object-fit: contain; cursor: pointer;" data-open-submodal="#vProofModal<?= $q['id'] ?>" data-parent-modal="#queueClaimModal<?= $q['id'] ?>" title="Klik untuk perbesar">
                      <?php endif; ?>
                    <?php else: ?>
                      <div class="text-muted py-4" style="font-size: 11px;">Belum ada file bukti</div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($hasProofPath): ?>
    <div class="modal fade" id="vProofModal<?= $q['id'] ?>" tabindex="-1" aria-hidden="true" data-return-modal="#queueClaimModal<?= $q['id'] ?>">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
          <div class="modal-accent-bar mt-2"></div>
          <div class="modal-header border-0 pb-2 justify-content-between align-items-start gap-2">
            <div>
              <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">BUKTI KEPEMILIKAN &middot; <?= e($q['code']) ?></div>
              <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($proofDisplayName) ?></h5>
            </div>
            <div class="d-flex align-items-center gap-2">
              <a href="<?= e($proofUrl) ?>" download="<?= e($proofDisplayName) ?>" class="btn btn-campus-secondary btn-sm"><i class="bi bi-download me-1"></i>Unduh</a>
              <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
          </div>
          <div class="modal-body pt-0 pb-4">
            <div class="rounded-4 border overflow-hidden text-center p-2" style="background: var(--warna-mist); min-height: 220px;">
              <?php if ($proofExt === 'pdf'): ?>
                <iframe src="<?= e($proofUrl) ?>" title="Pratinjau bukti PDF" style="width: 100%; height: 460px; border: 0; border-radius: 10px;"></iframe>
              <?php else: ?>
                <img src="<?= e($proofUrl) ?>" alt="Pratinjau bukti" class="img-fluid rounded-3" style="max-height: 460px; object-fit: contain;">
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Modal Setujui Klaim (isi jadwal & lokasi pengambilan) -->
  <div class="modal fade" id="approveClaimModal<?= $q['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">SETUJUI KLAIM &middot; <?= e($q['code']) ?></div>
            <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($raw['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="entity_type" value="claim">
          <input type="hidden" name="claim_id" value="<?= $q['id'] ?>">
          <input type="hidden" name="decision" value="approve">
          <div class="modal-body pt-2 small">
            <p class="text-muted mb-3">Tentukan jadwal dan lokasi pengambilan di pos untuk <strong><?= e($raw['reporter_name']) ?></strong>.</p>
            <div class="mb-2">
              <label class="form-label fw-semibold">Jadwal pengambilan</label>
              <input type="datetime-local" name="pickup_at" class="form-control form-control-sm" value="<?= e(date('Y-m-d\T10:00', strtotime('+1 day'))) ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label fw-semibold">Lokasi pengambilan</label>
              <input type="text" name="pickup_location" class="form-control form-control-sm" value="<?= e($raw['storage_location'] ?: 'Pos Induk Lost & Found (Gedung Rektorat)') ?>" required>
            </div>
            <div>
              <label class="form-label fw-semibold">Catatan petugas (opsional)</label>
              <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Contoh: Harap membawa KTM/KTP asli saat pengambilan di pos."></textarea>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-campus-primary btn-sm px-3">Konfirmasi Setujui Klaim</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; endforeach; ?>

<!-- Modal Detail Riwayat Verifikasi (read-only) -->
<?php foreach ($historyVerifications as $v):
  $isClaim = $v['verification_type'] === 'claim' && !empty($v['claim_id']);
  $hCode = $isClaim ? 'CLM-' . str_pad((string) $v['claim_id'], 4, '0', STR_PAD_LEFT) : $v['public_code'];
  $hPerson = $isClaim ? ($v['claimant_name'] ?: '-') : $v['report_reporter_name'];
?>
  <div class="modal fade" id="histDetailModal<?= (int) $v['verification_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
        <div class="modal-accent-bar mt-2" style="background: <?= $v['verification_status'] === 'rejected' ? '#dc3545' : '#176B40' ?>;"></div>
        <div class="modal-header border-0 pb-1 justify-content-between align-items-start gap-2">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <span class="small fw-bold text-uppercase text-muted" style="font-size: 11px;"><?= e($hCode) ?></span>
              <?= renderStatusBadge($v['verification_status']) ?>
            </div>
            <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);"><?= e($v['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body pt-2 pb-4 small d-flex flex-column gap-2">
          <div class="p-2 px-3 rounded-3 bg-light border">
            <div class="text-muted">Pelapor / Pengaju</div>
            <div class="fw-semibold"><?= e($hPerson) ?> &middot; <?= e($v['category_name']) ?></div>
          </div>
          <div class="p-2 px-3 rounded-3 bg-light border">
            <div class="text-muted">Diproses Oleh &amp; Waktu</div>
            <div class="fw-semibold"><?= e($v['admin_name']) ?> &middot; <?= e(formatTanggal($v['verified_at'])) ?>, <?= e(date('H:i', strtotime((string) $v['verified_at']))) ?> WIB</div>
          </div>
          <div class="p-2 px-3 rounded-3 bg-light border">
            <div class="text-muted">Catatan / Alasan</div>
            <div><?= !empty($v['notes']) ? nl2br(e($v['notes'])) : '&ndash;' ?></div>
          </div>
          <?php if ($isClaim && $v['verification_status'] === 'approved' && !empty($v['pickup_at'])): ?>
            <div class="p-2 px-3 rounded-3 bg-light border">
              <div class="text-muted">Jadwal &amp; Lokasi Pengambilan</div>
              <div class="fw-semibold"><?= e(formatTanggal($v['pickup_at'])) ?>, <?= e(date('H:i', strtotime((string) $v['pickup_at']))) ?> WIB</div>
              <div class="text-muted"><?= e($v['pickup_location'] ?: '-') ?></div>
            </div>
          <?php endif; ?>
          <?php if ($isClaim):
            $hvProof = json_decode($v['proof_of_ownership'] ?? '{}', true) ?: [];
            $hvHasPath = !empty($hvProof['path']);
            $hvExt = $hvHasPath ? strtolower(pathinfo($hvProof['path'], PATHINFO_EXTENSION)) : '';
            $hvItemThumb = $photosByReport[(int) $v['report_id']][0]['photo_url'] ?? null;
          ?>
            <div class="row g-2">
              <div class="col-6">
                <div class="p-2 rounded-3 bg-light border text-center h-100">
                  <div class="fw-semibold mb-1" style="font-size: 11px;">Foto Barang</div>
                  <?php if ($hvItemThumb): ?>
                    <img src="<?= e(url($hvItemThumb)) ?>" alt="" class="img-fluid rounded-2" style="max-height: 110px; object-fit: contain;">
                  <?php else: ?>
                    <div class="text-muted py-3" style="font-size: 11px;">Tidak ada foto</div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 rounded-3 bg-light border text-center h-100">
                  <div class="fw-semibold mb-1" style="font-size: 11px;">Bukti Mahasiswa</div>
                  <?php if ($hvHasPath): ?>
                    <?php if ($hvExt === 'pdf'): ?>
                      <a href="<?= e(url($hvProof['path'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary my-3"><i class="bi bi-file-earmark-pdf me-1"></i>Buka PDF</a>
                    <?php else: ?>
                      <a href="<?= e(url($hvProof['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(url($hvProof['path'])) ?>" alt="" class="img-fluid rounded-2" style="max-height: 110px; object-fit: contain;"></a>
                    <?php endif; ?>
                  <?php else: ?>
                    <div class="text-muted py-3" style="font-size: 11px;">Tidak ada file bukti</div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php else:
            $hvRepPhotos = $photosByReport[(int) $v['report_id']] ?? [];
            if (!empty($hvRepPhotos)):
          ?>
            <div class="p-2 px-3 rounded-3 bg-light border">
              <div class="text-muted mb-1">Foto Barang</div>
              <div class="row g-2">
                <?php foreach ($hvRepPhotos as $rp): ?>
                  <div class="col-4">
                    <a href="<?= e(url($rp['photo_url'])) ?>" target="_blank" rel="noopener" class="d-block border rounded-2 bg-white p-1 text-center">
                      <img src="<?= e(url($rp['photo_url'])) ?>" alt="" class="img-fluid rounded-1" style="height: 70px; width: 100%; object-fit: cover;">
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; endif; ?>
          <?php if ($v['verification_status'] === 'rejected'): ?>
            <div class="p-2 px-3 rounded-3 small" style="background:#FCE0E0; color:#A52828;">
              <i class="bi bi-info-circle me-1"></i>Pengajuan yang ditolak tidak dapat diubah ulang. Mahasiswa harus mengajukan ulang.
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var rejectModalEl = document.getElementById('rejectVerifyModal');
  var rejectEntity = document.getElementById('rejectEntityType');
  var rejectReportId = document.getElementById('rejectReportId');
  var rejectClaimId = document.getElementById('rejectClaimId');
  var rejectLabel = document.getElementById('rejectTargetLabel');
  var rejectReason = document.getElementById('rejectReasonInput');

  document.querySelectorAll('[data-open-reject]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var entity = btn.getAttribute('data-entity');
      var id = btn.getAttribute('data-id');
      rejectEntity.value = entity;
      rejectReportId.value = entity === 'report' ? id : '';
      rejectClaimId.value = entity === 'claim' ? id : '';
      rejectLabel.textContent = btn.getAttribute('data-label') || '-';
      rejectReason.value = '';
      bootstrap.Modal.getOrCreateInstance(rejectModalEl).show();
      setTimeout(function () { rejectReason.focus(); }, 250);
    });
  });

  document.querySelectorAll('[data-open-submodal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var parentEl = document.querySelector(btn.getAttribute('data-parent-modal'));
      var subEl = document.querySelector(btn.getAttribute('data-open-submodal'));
      if (!subEl) return;
      var showSub = function () { bootstrap.Modal.getOrCreateInstance(subEl).show(); };
      if (parentEl && parentEl.classList.contains('show')) {
        parentEl.addEventListener('hidden.bs.modal', showSub, { once: true });
        bootstrap.Modal.getOrCreateInstance(parentEl).hide();
      } else {
        showSub();
      }
    });
  });

  document.querySelectorAll('[data-return-modal]').forEach(function (subEl) {
    subEl.addEventListener('hidden.bs.modal', function () {
      var backEl = document.querySelector(subEl.getAttribute('data-return-modal'));
      if (backEl) { bootstrap.Modal.getOrCreateInstance(backEl).show(); }
    });
  });
});
</script>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
