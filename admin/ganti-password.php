<?php
require_once __DIR__ . '/../config/app.php';
$admin = requireAdmin();
$pdo = getDbConnection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();

    $currentPw = $_POST['current_password'] ?? '';
    $newPw = $_POST['new_password'] ?? '';
    $confirmPw = $_POST['confirm_password'] ?? '';

    if (!verifyAdminReauth($pdo, (int) $admin['admin_id'], $currentPw)) {
        $error = 'Password saat ini tidak sesuai.';
    } elseif (!isStrongAdminPassword($newPw)) {
        $error = 'Password baru wajib 8-12 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol.';
    } elseif ($newPw !== $confirmPw) {
        $error = 'Konfirmasi password baru tidak cocok.';
    } elseif ($currentPw === $newPw) {
        $error = 'Password baru tidak boleh sama dengan password lama.';
    } else {
        $newHash = hashSecurePassword($newPw);
        $pdo->prepare('UPDATE admins SET password_hash = ?, must_change_password = 0 WHERE admin_id = ?')
            ->execute([$newHash, $admin['admin_id']]);
        $_SESSION['auth_admin']['must_change_password'] = 0;

        logAdminActivity($pdo, (int) $admin['admin_id'], 'CHANGE_OWN_PASSWORD', "Admin {$admin['name']} memperbarui password akunnya.", 'admin', (int) $admin['admin_id']);
        setFlash('success', 'Password Anda berhasil diperbarui.');
        redirect('admin/index.php');
    }
}

$pageTitle = 'Ganti Password Admin';
require __DIR__ . '/../includes/topbar_admin.php';
?>

<div class="row justify-content-center animate-fade-up">
  <div class="col-lg-6">
    <div class="campus-card p-4 p-md-5">
      <div class="mb-3">
        <span class="badge text-bg-warning mb-2"><i class="bi bi-shield-lock me-1"></i> Keamanan Akun</span>
        <h1 class="font-serif-display h3 mb-1" style="color: var(--warna-ink);">Ganti Password Administrator</h1>
        <p class="small text-muted mb-0">Gunakan 8-12 karakter dengan kombinasi huruf besar, huruf kecil, angka, dan simbol.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small rounded-3"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <?= csrfField() ?>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Password saat ini *</label>
          <input type="password" name="current_password" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Password baru *</label>
          <input type="password" name="new_password" class="form-control" minlength="8" maxlength="12" placeholder="8-12 karakter (A-Z, a-z, 0-9, simbol)" required>
        </div>
        <div class="mb-4">
          <label class="form-label small fw-semibold">Konfirmasi password baru *</label>
          <input type="password" name="confirm_password" class="form-control" minlength="8" maxlength="12" required>
        </div>
        <div class="d-flex justify-content-end gap-2">
          <?php if ((int) ($admin['must_change_password'] ?? 0) === 0): ?>
            <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-campus-secondary btn-sm">Batal</a>
          <?php endif; ?>
          <button type="submit" class="btn btn-campus-primary btn-sm px-4">Simpan Password Baru</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer_admin.php'; ?>
