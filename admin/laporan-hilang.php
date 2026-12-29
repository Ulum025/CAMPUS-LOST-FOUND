<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['report_id'])) {
    verifyCsrfOrFail();
    $rid = (int) $_POST['report_id'];
    $action = $_POST['action'];
    $notes = trim($_POST['notes'] ?? '');

    $repStmt = $pdo->prepare('SELECT * FROM reports WHERE report_id = ? LIMIT 1');
    $repStmt->execute([$rid]);
    $rep = $repStmt->fetch();

    if ($rep) {
        if ($action === 'delete') {
            $pdo->prepare("DELETE FROM reports WHERE report_id = ? AND report_type = 'lost'")->execute([$rid]);
            logAdminActivity($pdo, (int) $admin['admin_id'], 'DELETE_LOST_REPORT', "Menghapus laporan kehilangan {$rep['public_code']} ({$rep['item_name']}).", 'report', $rid);
            setFlash('success', "Laporan kehilangan {$rep['public_code']} berhasil dihapus.");
            redirect('admin/laporan-hilang.php');
        }
        if (!in_array($rep['status'], ['pending', 'verified'], true)) {
            setFlash('warning', "Laporan {$rep['public_code']} sudah diproses sebelumnya dan tidak dapat diubah ulang.");
            redirect('admin/laporan-hilang.php');
        }
        if ($action === 'reject' && $notes === '') {
            setFlash('danger', 'Alasan penolakan wajib diisi agar mahasiswa dapat memperbaiki pengajuannya.');
            redirect('admin/laporan-hilang.php');
        }
        $newStatus = $action === 'approve' ? 'published' : 'rejected';
        $verStatus = $action === 'approve' ? 'approved' : 'rejected';
        $pdo->prepare('UPDATE reports SET status = ? WHERE report_id = ?')->execute([$newStatus, $rid]);
        $pdo->prepare("INSERT INTO verifications (admin_id, report_id, verification_type, verification_status, notes, check_method) VALUES (?, ?, 'report', ?, ?, 'document')")
            ->execute([$admin['admin_id'], $rid, $verStatus, $notes !== '' ? $notes : null]);

        logAdminActivity($pdo, (int) $admin['admin_id'], 'VERIFY_LOST_REPORT', "Laporan kehilangan {$rep['public_code']} diubah menjadi $newStatus" . ($notes !== '' ? " | Catatan: $notes" : ''), 'report', $rid);
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE admin_id = ? AND report_id = ?')->execute([(int) $admin['admin_id'], $rid]);

        $msg = $action === 'approve'
            ? "Laporan kehilangan {$rep['item_name']} ({$rep['public_code']}) telah diverifikasi dan dipublikasikan."
            : "Laporan kehilangan {$rep['item_name']} ({$rep['public_code']}) ditolak. Alasan: $notes. Silakan ajukan laporan ulang dengan data yang lebih lengkap.";
        addNotification($pdo, (int) $rep['user_id'], $rid, $msg);
        setFlash('success', $action === 'approve' ? 'Laporan berhasil disetujui dan dipublikasikan.' : 'Laporan ditolak. Alasan telah dikirim ke mahasiswa.');
    }
    redirect('admin/laporan-hilang.php');
}

$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$sql = "
    SELECT r.*, u.name AS reporter_name, c.category_name
    FROM reports r
    JOIN users u ON u.user_id = r.user_id
    JOIN categories c ON c.category_id = r.category_id
    WHERE r.report_type = 'lost'
";
$params = [];
if ($q !== '') {
    $sql .= ' AND (r.item_name LIKE ? OR r.public_code LIKE ? OR u.name LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($statusFilter !== '') {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Ambil foto barang (jika tersedia di report_photos) untuk ditampilkan di modal detail
$photosByReport = [];
$photoRows = $pdo->query("SELECT report_id, photo_url, angle FROM report_photos ORDER BY FIELD(angle, 'front', 'back', 'side', 'detail'), photo_id ASC")->fetchAll();
foreach ($photoRows as $pr) {
    $photosByReport[(int) $pr['report_id']][] = $pr;
}
$angleLabels = ['front' => 'Depan', 'back' => 'Belakang', 'side' => 'Samping', 'detail' => 'Detail'];

$pageTitle = 'Laporan Kehilangan';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Laporan Kehilangan</h1>
    <div class="small text-muted">Kelola laporan barang hilang yang diajukan oleh mahasiswa.</div>
  </div>
</div>

<form method="get" class="campus-card p-3 mb-4 animate-fade-up">
  <div class="row g-2 align-items-center">
    <div class="col-md-5">
      <input type="text" name="q" class="form-control" placeholder="Cari kode, nama barang, atau pelapor..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-4">
      <select name="status" class="form-select">
        <option value="">Semua status</option>
        <?php foreach (['pending', 'published', 'returned', 'closed', 'rejected'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(statusMeta($st)['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-campus-primary flex-grow-1">Filter</button>
      <a href="<?= e(url('admin/laporan-hilang.php')) ?>" class="btn btn-campus-secondary">Reset</a>
    </div>
  </div>
</form>

<div class="campus-card p-4 animate-fade-up">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light small text-muted">
        <tr>
          <th>Kode</th>
          <th>Barang</th>
          <th>Pelapor</th>
          <th>Lokasi</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($reports)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4 small">Tidak ada laporan kehilangan yang sesuai dengan filter.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td class="fw-semibold"><?= e($r['public_code']) ?></td>
              <td>
                <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></div>
                <div class="small text-muted"><?= e($r['category_name']) ?></div>
              </td>
              <td><?= e($r['reporter_name']) ?></td>
              <td><?= renderLocationChips($r['location']) ?></td>
              <td><?= e(formatTanggal($r['report_date'])) ?></td>
              <td><?= renderStatusBadge($r['status']) ?></td>
              <td>
                <button type="button" class="btn btn-campus-mist btn-sm" data-bs-toggle="modal" data-bs-target="#lostDetailModal<?= (int) $r['report_id'] ?>">
                  Detail
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php foreach ($reports as $r): ?>
  <!-- Modal Detail Laporan Kehilangan (di luar tabel) -->
  <div class="modal fade" id="lostDetailModal<?= (int) $r['report_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 overflow-hidden">
        <div class="modal-accent-bar mt-2"></div>
        <div class="modal-header border-0 pb-0">
          <div>
            <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">
              <?= e($r['public_code']) ?> &middot; <?= e(strtoupper(statusMeta($r['status'])['label'])) ?>
            </div>
            <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);"><?= e($r['item_name']) ?></h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
          <div class="modal-body">
            <p class="small text-muted mb-3">Periksa data laporan sebelum mencatat keputusan.</p>
            <div class="p-3 rounded-3 bg-light border mb-2">
              <div class="small text-muted">Pelapor</div>
              <div class="fw-semibold"><?= e($r['reporter_name']) ?></div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <div class="p-3 rounded-3 bg-light border">
                  <div class="small text-muted">Lokasi</div>
                  <div class="fw-semibold"><?= e($r['location']) ?></div>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 rounded-3 bg-light border">
                  <div class="small text-muted">Tanggal</div>
                  <div class="fw-semibold"><?= e(formatTanggal($r['report_date'])) ?></div>
                </div>
              </div>
            </div>
            <div class="p-3 rounded-3 bg-light border mb-2 small">
              <div class="text-muted">Deskripsi</div>
              <div><?= nl2br(e($r['description'])) ?></div>
              <?php if ($r['private_details']): ?>
                <hr class="my-2">
                <div class="text-muted">Ciri Khusus (Privat)</div>
                <div class="fw-semibold"><?= nl2br(e($r['private_details'])) ?></div>
              <?php endif; ?>
            </div>
            <?php $repPhotos = $photosByReport[(int) $r['report_id']] ?? []; ?>
            <div class="p-3 rounded-3 bg-light border mb-2 small">
              <div class="fw-bold mb-2" style="color: var(--warna-ink);"><i class="bi bi-images me-1 text-primary"></i>Foto Barang</div>
              <?php if (empty($repPhotos)): ?>
                <div class="rounded-3 border bg-white text-center text-muted py-3 px-2" style="border-style: dashed !important;">
                  <i class="bi bi-image fs-4 d-block mb-1 opacity-50"></i>
                  <div>Belum ada foto barang dilampirkan.</div>
                </div>
              <?php else: ?>
                <div class="row g-2">
                  <?php foreach ($repPhotos as $rp): ?>
                    <div class="<?= count($repPhotos) === 1 ? 'col-12' : 'col-4' ?>">
                      <a href="<?= e(url($rp['photo_url'])) ?>" target="_blank" rel="noopener" class="d-block rounded-3 overflow-hidden border bg-white p-1 text-center text-decoration-none">
                        <img src="<?= e(url($rp['photo_url'])) ?>" alt="Foto <?= e($r['item_name']) ?>" class="img-fluid rounded-2" style="max-height: <?= count($repPhotos) === 1 ? '200px' : '96px' ?>; width: 100%; object-fit: contain;">
                        <div class="text-muted mt-1" style="font-size: 11px;"><?= e($angleLabels[$rp['angle']] ?? ucfirst($rp['angle'])) ?></div>
                      </a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
            <?php if ($r['status'] === 'rejected'): ?>
              <div class="p-2 px-3 rounded-3 small mt-2" style="background:#FCE0E0; color:#A52828;">
                <i class="bi bi-info-circle me-1"></i>Laporan sudah ditolak. Mahasiswa harus mengajukan ulang laporan baru.
              </div>
            <?php elseif (in_array($r['status'], ['pending', 'verified'], true)): ?>
              <div class="mt-2">
                <label class="form-label small fw-semibold">Catatan persetujuan (opsional)</label>
                <textarea name="notes" rows="2" class="form-control" placeholder="Catatan tambahan jika disetujui..."></textarea>
              </div>
            <?php endif; ?>
          </div>
          <div class="modal-footer border-0 pt-0 justify-content-between">
            <button type="submit" name="action" value="delete" class="btn btn-campus-danger btn-sm" onclick="return confirm('Hapus laporan kehilangan ini secara permanen?');">
              <i class="bi bi-trash me-1"></i> Hapus
            </button>
            <?php if (in_array($r['status'], ['pending', 'verified'], true)): ?>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-campus-danger btn-sm" data-open-reject-lost data-report-id="<?= (int) $r['report_id'] ?>" data-label="<?= e($r['public_code'] . ' · ' . $r['item_name']) ?>" data-parent="#lostDetailModal<?= (int) $r['report_id'] ?>">Tolak</button>
                <button type="submit" name="action" value="approve" class="btn btn-campus-primary btn-sm">Setujui &amp; Publikasikan</button>
              </div>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<!-- Modal Tolak Verifikasi (Wajib Alasan) -->
<div class="modal fade" id="rejectLostModal" tabindex="-1" aria-hidden="true">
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
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="report_id" id="rejectLostReportId" value="">
        <div class="modal-body pt-2">
          <div class="small fw-semibold px-3 py-2 rounded-3 bg-light border mb-3" id="rejectLostLabel" style="color: var(--warna-ink);">-</div>
          <label for="rejectLostReason" class="form-label small fw-semibold d-flex align-items-center gap-2">
            <span>Alasan penolakan</span>
            <span class="badge rounded-pill" style="background:#FCE0E0; color:#A52828; font-size: 10.5px;">Wajib</span>
          </label>
          <textarea name="notes" id="rejectLostReason" rows="3" class="form-control" placeholder="Contoh: Informasi lokasi kehilangan belum lengkap. Mohon cantumkan gedung dan area kejadian." required></textarea>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-campus-danger btn-sm px-3">Konfirmasi Penolakan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var rejModal = document.getElementById('rejectLostModal');
  var rejId = document.getElementById('rejectLostReportId');
  var rejLabel = document.getElementById('rejectLostLabel');
  var rejReason = document.getElementById('rejectLostReason');

  document.querySelectorAll('[data-open-reject-lost]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var parentEl = document.querySelector(btn.getAttribute('data-parent'));
      rejId.value = btn.getAttribute('data-report-id');
      rejLabel.textContent = btn.getAttribute('data-label') || '-';
      rejReason.value = '';
      var showReject = function () {
        bootstrap.Modal.getOrCreateInstance(rejModal).show();
        setTimeout(function () { rejReason.focus(); }, 250);
      };
      if (parentEl && parentEl.classList.contains('show')) {
        parentEl.addEventListener('hidden.bs.modal', showReject, { once: true });
        bootstrap.Modal.getOrCreateInstance(parentEl).hide();
      } else {
        showReject();
      }
    });
  });
});
</script>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
