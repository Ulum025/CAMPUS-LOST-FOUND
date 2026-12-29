<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin(true); // Hanya super_admin yang berhak mengelola akun admin
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $act = $_POST['admin_action'] ?? '';
    requireAdminReauthOrRedirect($pdo, $admin, 'admin/manajemen-admin.php', "Gagal verifikasi ulang password saat mencoba aksi: $act", 'admin');

    if ($act === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $jabatan = trim($_POST['jabatan'] ?? '');
        $adminRole = ($_POST['admin_role'] ?? 'officer') === 'super_admin' ? 'super_admin' : 'officer';
        $password = $_POST['password'] ?? '';

        if ($name === '' || $jabatan === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Nama, jabatan, dan email valid wajib diisi.');
        } elseif (!isStrongAdminPassword($password)) {
            setFlash('danger', 'Password awal wajib 8-12 karakter dan memiliki huruf besar, huruf kecil, angka, serta simbol.');
        } else {
            $cekAdm = $pdo->prepare('SELECT admin_id FROM admins WHERE email = ? LIMIT 1');
            $cekAdm->execute([$email]);
            $cekUsr = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $cekUsr->execute([$email]);

            if ($cekAdm->fetch() || $cekUsr->fetch()) {
                setFlash('danger', 'Email sudah digunakan oleh akun lain.');
            } else {
                $hash = hashSecurePassword($password);
                $stmt = $pdo->prepare("
                    INSERT INTO admins (name, email, password_hash, jabatan, admin_role, must_change_password, status)
                    VALUES (?, ?, ?, ?, ?, 1, 'active')
                ");
                $stmt->execute([$name, $email, $hash, $jabatan, $adminRole]);
                $newAdminId = (int) $pdo->lastInsertId();

                logAdminActivity($pdo, (int) $admin['admin_id'], 'CREATE_ADMIN', "Menambahkan admin baru: $name ($email) dengan peran $adminRole.", 'admin', $newAdminId);
                setFlash('success', "Akun admin $name berhasil dibuat. Admin baru wajib mengganti password saat login pertama.");
            }
        }
    } elseif ($act === 'update') {
        $targetId = (int) ($_POST['target_admin_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $jabatan = trim($_POST['jabatan'] ?? '');
        $requestedRole = ($_POST['admin_role'] ?? 'officer') === 'super_admin' ? 'super_admin' : 'officer';

        $targetStmt = $pdo->prepare('SELECT * FROM admins WHERE admin_id = ? LIMIT 1');
        $targetStmt->execute([$targetId]);
        $target = $targetStmt->fetch();

        if (!$target) {
            setFlash('danger', 'Akun admin tidak ditemukan.');
        } elseif ($name === '' || $jabatan === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Nama, jabatan, dan email valid wajib diisi.');
        } else {
            $dup = $pdo->prepare('SELECT admin_id FROM admins WHERE email = ? AND admin_id <> ? LIMIT 1');
            $dup->execute([$email, $targetId]);
            if ($dup->fetch()) {
                setFlash('danger', 'Email sudah digunakan admin lain.');
            } elseif ($targetId === (int) $admin['admin_id'] && $requestedRole !== $target['admin_role']) {
                setFlash('danger', 'Anda tidak diperbolehkan mengubah hak akses akun Anda sendiri.');
            } else {
                // Pastikan minimal 1 super_admin aktif tetap ada
                if ($target['admin_role'] === 'super_admin' && $requestedRole !== 'super_admin') {
                    $superCount = (int) $pdo->query("SELECT COUNT(*) FROM admins WHERE admin_role = 'super_admin' AND status = 'active'")->fetchColumn();
                    if ($superCount <= 1) {
                        setFlash('danger', 'Sistem harus memiliki minimal satu Super Admin aktif.');
                        redirect('admin/manajemen-admin.php');
                    }
                }
                $pdo->prepare('UPDATE admins SET name = ?, email = ?, jabatan = ?, admin_role = ? WHERE admin_id = ?')
                    ->execute([$name, $email, $jabatan, $requestedRole, $targetId]);
                logAdminActivity($pdo, (int) $admin['admin_id'], 'UPDATE_ADMIN', "Memperbarui data admin #{$targetId} ($name, $email, role=$requestedRole).", 'admin', $targetId);
                setFlash('success', "Data admin $name berhasil diperbarui.");
            }
        }
    } elseif ($act === 'toggle_status') {
        $targetId = (int) ($_POST['target_admin_id'] ?? 0);
        if ($targetId === (int) $admin['admin_id']) {
            setFlash('danger', 'Anda tidak boleh menonaktifkan akun Anda sendiri.');
        } else {
            $targetStmt = $pdo->prepare('SELECT * FROM admins WHERE admin_id = ? LIMIT 1');
            $targetStmt->execute([$targetId]);
            $target = $targetStmt->fetch();

            if ($target) {
                $newStatus = $target['status'] === 'active' ? 'inactive' : 'active';
                if ($newStatus === 'inactive') {
                    $activeCount = (int) $pdo->query("SELECT COUNT(*) FROM admins WHERE status = 'active'")->fetchColumn();
                    if ($activeCount <= 1) {
                        setFlash('danger', 'Sistem wajib memiliki minimal satu admin aktif.');
                        redirect('admin/manajemen-admin.php');
                    }
                }
                $pdo->prepare('UPDATE admins SET status = ? WHERE admin_id = ?')->execute([$newStatus, $targetId]);
                $logAction = $newStatus === 'inactive' ? 'DEACTIVATE_ADMIN' : 'ACTIVATE_ADMIN';
                logAdminActivity($pdo, (int) $admin['admin_id'], $logAction, "Mengubah status admin {$target['name']} (#{$targetId}) menjadi $newStatus.", 'admin', $targetId);
                setFlash('success', "Status akun {$target['name']} diubah menjadi $newStatus.");
            }
        }
    } elseif ($act === 'reset_password') {
        $targetId = (int) ($_POST['target_admin_id'] ?? 0);
        $newPw = $_POST['new_password'] ?? '';
        if (!isStrongAdminPassword($newPw)) {
            setFlash('danger', 'Password reset wajib 8-12 karakter (huruf besar, huruf kecil, angka, dan simbol).');
        } else {
            $targetStmt = $pdo->prepare('SELECT admin_id, name FROM admins WHERE admin_id = ? LIMIT 1');
            $targetStmt->execute([$targetId]);
            $target = $targetStmt->fetch();
            if ($target) {
                $hash = hashSecurePassword($newPw);
                $pdo->prepare('UPDATE admins SET password_hash = ?, must_change_password = 1, failed_login_attempts = 0, locked_until = NULL WHERE admin_id = ?')
                    ->execute([$hash, $targetId]);
                logAdminActivity($pdo, (int) $admin['admin_id'], 'RESET_ADMIN_PASSWORD', "Mereset password admin {$target['name']} (#{$targetId}).", 'admin', $targetId);
                setFlash('success', "Password admin {$target['name']} berhasil direset. Wajib diganti saat login berikutnya.");
            }
        }
    }

    redirect('admin/manajemen-admin.php');
}

$q = trim($_GET['q'] ?? '');
$admSql = 'SELECT admin_id, name, email, jabatan, admin_role, must_change_password, status, last_login_at, created_at FROM admins';
$admParams = [];
if ($q !== '') {
    $admSql .= ' WHERE name LIKE ? OR email LIKE ? OR jabatan LIKE ?';
    $likeQ = "%$q%";
    $admParams[] = $likeQ;
    $admParams[] = $likeQ;
    $admParams[] = $likeQ;
}
$admSql .= ' ORDER BY admin_id ASC';
$admStmt = $pdo->prepare($admSql);
$admStmt->execute($admParams);
$admins = $admStmt->fetchAll();

$pageTitle = 'Manajemen Admin';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 animate-fade-up">
  <div>
    <h1 class="font-serif-display h3 mb-0" style="color: var(--warna-ink);">Manajemen Akun Administrator</h1>
    <div class="small text-muted">Kelola akun petugas &amp; administrator. Setiap perubahan memerlukan verifikasi ulang password Anda.</div>
  </div>
  <button type="button" class="btn btn-campus-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal">
    <i class="bi bi-person-plus me-1"></i> Tambah Admin Baru
  </button>
</div>

<form method="get" class="campus-card p-3 mb-4 animate-fade-up">
  <div class="row g-2 align-items-center">
    <div class="col-md-9">
      <input type="text" name="q" class="form-control" placeholder="Cari nama admin, alamat email, atau jabatan..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-campus-primary flex-grow-1">Filter</button>
      <a href="<?= e(url('admin/manajemen-admin.php')) ?>" class="btn btn-campus-secondary">Reset</a>
    </div>
  </div>
</form>

<div class="campus-card p-4 animate-fade-up">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light small text-muted">
        <tr>
          <th>ID</th>
          <th>Nama &amp; Email</th>
          <th>Jabatan</th>
          <th>Hak Akses</th>
          <th>Status</th>
          <th>Login Terakhir</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($admins)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4 small">Tidak ada akun administrator yang sesuai dengan pencarian.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($admins as $a): ?>
          <tr>
            <td class="fw-semibold">#<?= (int) $a['admin_id'] ?></td>
            <td>
              <div class="fw-semibold" style="color: var(--warna-ink);"><?= e($a['name']) ?></div>
              <div class="small text-muted"><?= e($a['email']) ?></div>
            </td>
            <td class="small"><?= e($a['jabatan']) ?></td>
            <td class="small">
              <span class="badge rounded-pill <?= $a['admin_role'] === 'super_admin' ? 'text-bg-primary' : 'text-bg-light border' ?>">
                <?= $a['admin_role'] === 'super_admin' ? 'Super Admin' : 'Petugas' ?>
              </span>
            </td>
            <td><?= renderStatusBadge($a['status']) ?></td>
            <td class="small text-muted"><?= e($a['last_login_at'] ? formatTanggal($a['last_login_at']) : 'Belum pernah') ?></td>
            <td>
              <div class="d-flex gap-1 flex-wrap">
                <button type="button" class="btn btn-campus-mist btn-sm" data-bs-toggle="modal" data-bs-target="#editAdminModal<?= (int) $a['admin_id'] ?>">Edit</button>
                <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#resetPwModal<?= (int) $a['admin_id'] ?>">Reset Password</button>
                <?php if ((int) $a['admin_id'] !== (int) $admin['admin_id']): ?>
                  <button type="button" class="btn <?= $a['status'] === 'active' ? 'btn-campus-danger' : 'btn-campus-primary' ?> btn-sm" data-bs-toggle="modal" data-bs-target="#toggleAdminModal<?= (int) $a['admin_id'] ?>">
                    <?= $a['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>
                  </button>
                <?php endif; ?>
              </div>
            </td>
          </tr>

          <!-- Modal Edit Admin -->
          <div class="modal fade" id="editAdminModal<?= (int) $a['admin_id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content border-0 rounded-4 overflow-hidden">
                <div class="modal-accent-bar mt-2"></div>
                <div class="modal-header border-0 pb-0">
                  <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">Edit Admin · <?= e($a['name']) ?></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                  <?= csrfField() ?>
                  <input type="hidden" name="admin_action" value="update">
                  <input type="hidden" name="target_admin_id" value="<?= (int) $a['admin_id'] ?>">
                  <div class="modal-body">
                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Nama *</label>
                      <input type="text" name="name" class="form-control" value="<?= e($a['name']) ?>" required>
                    </div>
                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Email *</label>
                      <input type="email" name="email" class="form-control" value="<?= e($a['email']) ?>" required>
                    </div>
                    <div class="row g-2 mb-3">
                      <div class="col-6">
                        <label class="form-label small fw-semibold">Jabatan *</label>
                        <input type="text" name="jabatan" class="form-control" value="<?= e($a['jabatan']) ?>" required>
                      </div>
                      <div class="col-6">
                        <label class="form-label small fw-semibold">Peran</label>
                        <select name="admin_role" class="form-select" <?= (int) $a['admin_id'] === (int) $admin['admin_id'] ? 'disabled' : '' ?>>
                          <option value="officer" <?= $a['admin_role'] === 'officer' ? 'selected' : '' ?>>Petugas</option>
                          <option value="super_admin" <?= $a['admin_role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                        </select>
                        <?php if ((int) $a['admin_id'] === (int) $admin['admin_id']): ?>
                          <input type="hidden" name="admin_role" value="<?= e($a['admin_role']) ?>">
                        <?php endif; ?>
                      </div>
                    </div>
                    <div class="p-3 rounded-3 bg-light border">
                      <label class="form-label small fw-bold text-danger mb-1"><i class="bi bi-key me-1"></i>Verifikasi Ulang Password Anda *</label>
                      <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Masukkan password Anda saat ini" required>
                    </div>
                  </div>
                  <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-campus-primary btn-sm">Simpan Perubahan</button>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <!-- Modal Reset Password Admin -->
          <div class="modal fade" id="resetPwModal<?= (int) $a['admin_id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content border-0 rounded-4 overflow-hidden">
                <div class="modal-accent-bar mt-2"></div>
                <div class="modal-header border-0 pb-0">
                  <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">Reset Password · <?= e($a['name']) ?></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                  <?= csrfField() ?>
                  <input type="hidden" name="admin_action" value="reset_password">
                  <input type="hidden" name="target_admin_id" value="<?= (int) $a['admin_id'] ?>">
                  <div class="modal-body">
                    <p class="small text-muted">Password lama tidak ditampilkan. Admin target wajib mengganti password setelah login.</p>
                    <div class="mb-3">
                      <label class="form-label small fw-semibold">Password baru *</label>
                      <input type="password" name="new_password" class="form-control" minlength="8" maxlength="12" placeholder="8-12 karakter (A-Z, a-z, 0-9, simbol)" required>
                    </div>
                    <div class="p-3 rounded-3 bg-light border">
                      <label class="form-label small fw-bold text-danger mb-1"><i class="bi bi-key me-1"></i>Verifikasi Ulang Password Anda *</label>
                      <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Masukkan password Anda saat ini" required>
                    </div>
                  </div>
                  <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-campus-primary btn-sm">Reset Password</button>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <!-- Modal Nonaktifkan / Aktifkan Admin -->
          <?php if ((int) $a['admin_id'] !== (int) $admin['admin_id']): ?>
            <div class="modal fade" id="toggleAdminModal<?= (int) $a['admin_id'] ?>" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4 overflow-hidden">
                  <div class="modal-accent-bar mt-2" style="background: <?= $a['status'] === 'active' ? '#dc3545' : '#365fa4' ?>;"></div>
                  <div class="modal-header border-0 pb-0">
                    <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">
                      <?= $a['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?> Akun Admin
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="admin_action" value="toggle_status">
                    <input type="hidden" name="target_admin_id" value="<?= (int) $a['admin_id'] ?>">
                    <div class="modal-body">
                      <p class="small text-muted">
                        Konfirmasi perubahan status akun <strong><?= e($a['name']) ?></strong> (<?= e($a['email']) ?>). Akun yang dinonaktifkan langsung kehilangan akses login.
                      </p>
                      <div class="p-3 rounded-3 bg-light border">
                        <label class="form-label small fw-bold text-danger mb-1"><i class="bi bi-key me-1"></i>Verifikasi Ulang Password Anda *</label>
                        <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Masukkan password Anda saat ini" required>
                      </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                      <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                      <button type="submit" class="btn <?= $a['status'] === 'active' ? 'btn-campus-danger' : 'btn-campus-primary' ?> btn-sm">
                        Konfirmasi
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah Admin Baru -->
<div class="modal fade" id="addAdminModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden">
      <div class="modal-accent-bar mt-2"></div>
      <div class="modal-header border-0 pb-0">
        <h5 class="font-serif-display modal-title" style="color: var(--warna-ink);">Tambah Administrator Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="admin_action" value="create">
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label small fw-semibold">Nama lengkap *</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Email resmi *</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small fw-semibold">Jabatan *</label>
              <input type="text" name="jabatan" class="form-control" value="Petugas Lost & Found" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Peran</label>
              <select name="admin_role" class="form-select">
                <option value="officer">Petugas</option>
                <option value="super_admin">Super Admin</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Password awal *</label>
            <input type="password" name="password" class="form-control" minlength="8" maxlength="12" placeholder="8-12 karakter (A-Z, a-z, 0-9, simbol)" required>
          </div>
          <div class="p-3 rounded-3 bg-light border">
            <label class="form-label small fw-bold text-danger mb-1"><i class="bi bi-key me-1"></i>Verifikasi Ulang Password Anda *</label>
            <input type="password" name="confirm_admin_password" class="form-control form-control-sm" placeholder="Masukkan password Anda saat ini" required>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-campus-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-campus-primary btn-sm">Buat Akun Admin</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
