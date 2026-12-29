<?php
require_once __DIR__ . '/config/app.php';

$requestedRole = $_GET['role'] ?? ($_POST['role'] ?? null);
if ($requestedRole === 'admin' && isAdmin()) {
    redirect('admin/index.php');
}
if ($requestedRole === 'student' && isStudent()) {
    redirect('index.php');
}

$pdo = getDbConnection();
$error = '';
if ($requestedRole === 'admin' || $requestedRole === 'student') {
    $selectedRole = $requestedRole;
} elseif (isStudent() && !isAdmin()) {
    $selectedRole = 'admin';
} else {
    $selectedRole = 'student';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $ip = getClientIp();

    if ($email === '' || $password === '') {
        $error = 'Lengkapi email dan kata sandi terlebih dahulu.';
    } else {
        // Cek pembatasan percobaan login (IP + email)
        $attStmt = $pdo->prepare('SELECT attempt_id, failed_count, locked_until FROM login_attempts WHERE ip_address = ? AND email = ? LIMIT 1');
        $attStmt->execute([$ip, $email]);
        $attempt = $attStmt->fetch();

        $isLocked = false;
        if ($attempt && !empty($attempt['locked_until'])) {
            if (strtotime($attempt['locked_until']) > time()) {
                $isLocked = true;
            } else {
                // Masa kunci 15 detik sudah habis, reset hitungan gagal
                $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ? AND email = ?')->execute([$ip, $email]);
                $attempt = null;
            }
        }

        // Cek apakah email ada di tabel admins (untuk sinkronisasi kunci akun admin)
        $admStmt = $pdo->prepare('SELECT admin_id, name, email, password_hash, jabatan, admin_role, must_change_password, status, failed_login_attempts, locked_until FROM admins WHERE email = ? LIMIT 1');
        $admStmt->execute([$email]);
        $adm = $admStmt->fetch();

        if ($adm && !empty($adm['locked_until'])) {
            if (strtotime($adm['locked_until']) > time()) {
                $isLocked = true;
            } else {
                $pdo->prepare('UPDATE admins SET failed_login_attempts = 0, locked_until = NULL WHERE admin_id = ?')->execute([$adm['admin_id']]);
                $adm['failed_login_attempts'] = 0;
                $adm['locked_until'] = null;
            }
        }

        if ($isLocked) {
            if ($adm) {
                logAdminActivity($pdo, (int) $adm['admin_id'], 'LOGIN_BLOCKED', "Percobaan login ditolak karena akun/IP sedang terkunci ($email).", 'admin', (int) $adm['admin_id']);
            }
            $error = 'Terlalu banyak percobaan login gagal. Silakan coba lagi dalam 15 detik.';
        } else {
            $loginHandled = false;

            // 1. Cek autentikasi Admin (hanya jika status active dan password cocok)
            if ($adm && password_verify($password, $adm['password_hash'])) {
                $loginHandled = true;
                if ($adm['status'] !== 'active') {
                    logAdminActivity($pdo, (int) $adm['admin_id'], 'LOGIN_FAILED_INACTIVE', "Percobaan login pada akun admin berstatus inactive ($email).", 'admin', (int) $adm['admin_id']);
                    // Pesan generik agar tidak membocorkan status/keberadaan akun
                    $error = 'Email atau kata sandi tidak sesuai.';
                } else {
                    // Reset counter percobaan gagal
                    $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ? AND email = ?')->execute([$ip, $email]);
                    $pdo->prepare('UPDATE admins SET failed_login_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE admin_id = ?')
                        ->execute([$adm['admin_id']]);

                    session_regenerate_id(true);
                    $_SESSION['csrf_token_admin'] = bin2hex(random_bytes(32));
                    $_SESSION['last_activity_admin'] = time();
                    $_SESSION['auth_admin'] = [
                        'admin_id'             => (int) $adm['admin_id'],
                        'name'                 => $adm['name'],
                        'email'                => $adm['email'],
                        'jabatan'              => $adm['jabatan'],
                        'admin_role'           => $adm['admin_role'],
                        'must_change_password' => (int) $adm['must_change_password'],
                        'role'                 => 'admin',
                    ];

                    logAdminActivity($pdo, (int) $adm['admin_id'], 'LOGIN_SUCCESS', "Admin {$adm['name']} berhasil masuk ke sistem.", 'admin', (int) $adm['admin_id']);

                    if ((int) $adm['must_change_password'] === 1) {
                        setFlash('warning', 'Login pertama terdeteksi. Anda wajib mengganti password awal terlebih dahulu.', 'admin');
                        redirect('admin/ganti-password.php');
                    }

                    setFlash('success', 'Selamat datang kembali, ' . $adm['name'] . '!', 'admin');
                    redirect('admin/index.php');
                }
            }

            // 2. Cek autentikasi Mahasiswa (jika belum ditangani sebagai admin valid)
            if (!$loginHandled) {
                $usrStmt = $pdo->prepare('SELECT user_id, name, nim, email, password_hash FROM users WHERE email = ? LIMIT 1');
                $usrStmt->execute([$email]);
                $usr = $usrStmt->fetch();

                if ($usr && password_verify($password, $usr['password_hash'])) {
                    $loginHandled = true;
                    $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ? AND email = ?')->execute([$ip, $email]);

                    session_regenerate_id(true);
                    $_SESSION['csrf_token_student'] = bin2hex(random_bytes(32));
                    $_SESSION['last_activity_student'] = time();
                    $_SESSION['auth_student'] = [
                        'user_id' => (int) $usr['user_id'],
                        'name'    => $usr['name'],
                        'nim'     => $usr['nim'],
                        'email'   => $usr['email'],
                        'role'    => 'student',
                    ];

                    setFlash('success', 'Selamat datang kembali, ' . $usr['name'] . '!', 'student');
                    redirect('index.php');
                }
            }

            // 3. Jika gagal: catat kegagalan, terapkan jeda bertahap & kunci setelah 5x
            if (!$loginHandled) {
                $newCount = ($attempt ? (int) $attempt['failed_count'] : 0) + 1;
                $lockUntil = $newCount >= LOGIN_MAX_ATTEMPTS ? date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_SECONDS) : null;

                $pdo->prepare("
                    INSERT INTO login_attempts (ip_address, email, failed_count, locked_until, last_attempt_at)
                    VALUES (?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE failed_count = VALUES(failed_count), locked_until = VALUES(locked_until), last_attempt_at = NOW()
                ")->execute([$ip, $email, $newCount, $lockUntil]);

                if ($adm) {
                    $admFail = ((int) $adm['failed_login_attempts']) + 1;
                    $admLock = $admFail >= LOGIN_MAX_ATTEMPTS ? date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_SECONDS) : null;
                    $pdo->prepare('UPDATE admins SET failed_login_attempts = ?, locked_until = ? WHERE admin_id = ?')
                        ->execute([$admFail, $admLock, $adm['admin_id']]);
                    logAdminActivity($pdo, (int) $adm['admin_id'], 'LOGIN_FAILED', "Percobaan login gagal ke-$admFail untuk email admin $email.", 'admin', (int) $adm['admin_id']);
                } elseif ($selectedRole === 'admin') {
                    logAdminActivity($pdo, null, 'LOGIN_FAILED', "Percobaan login admin gagal untuk email $email (percobaan ke-$newCount).", 'auth', null);
                }

                // Jeda bertahap untuk memperlambat serangan brute force (maks 3 detik per request)
                if ($newCount >= 2) {
                    sleep(min(3, $newCount - 1));
                }

                $error = $lockUntil !== null
                    ? 'Terlalu banyak percobaan login gagal. Silakan coba lagi dalam 15 detik.'
                    : 'Email atau kata sandi tidak sesuai.';
            }
        }
    }
}

$adminFlash = getFlash('admin');
$pageTitle = 'Masuk ke Akun';
require __DIR__ . '/includes/header_student.php';
?>

<section class="login-stage py-5 d-flex align-items-center">
  <div class="login-wave-bottom"></div>
  <div class="container position-relative" style="z-index: 2;">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 text-white animate-fade-up">
        <div class="small fw-semibold opacity-75 mb-2">Campus Lost &amp; Found</div>
        <h1 class="font-serif-display display-4 mb-3">Masuk ke<br>Akun Anda</h1>
        <p class="fs-6 opacity-90 mb-4" style="max-width: 440px;">
          Masuk untuk mengakses layanan pelaporan kehilangan, pencarian barang, dan pengajuan klaim di lingkungan kampus.
        </p>
        <img src="<?= e(url('assets/images/imgIlustrasiTasUmsDanKotakLostFound.png')) ?>" alt="Ilustrasi Lost & Found UMS" class="img-fluid" style="max-height: 250px;">
      </div>

      <div class="col-lg-5 offset-lg-1 animate-fade-up" style="animation-delay: .08s;">
        <div class="login-card p-4 p-md-5">
          <div class="text-center mb-4">
            <h2 class="font-serif-display h3 mb-1" style="color: var(--warna-ink);">Masuk ke akun</h2>
            <p class="small text-muted mb-0">Masuk ke akun Campus Lost &amp; Found Anda.</p>
          </div>

          <?php if ($adminFlash): ?>
            <?php renderFlashAlert($adminFlash, 'py-2 small mb-3'); ?>
          <?php endif; ?>

          <?php if (isStudent() || isAdmin()): ?>
            <div class="alert alert-light border small rounded-3 py-2 px-3 mb-3">
              <div class="fw-semibold mb-1" style="color: var(--warna-ink);"><i class="bi bi-people me-1"></i>Sesi aktif di browser ini</div>
              <?php if (isStudent()): ?>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                  <span class="text-muted text-truncate">Mahasiswa: <strong><?= e(currentStudent()['name'] ?? '-') ?></strong></span>
                  <a href="<?= e(url('index.php')) ?>" class="text-decoration-none fw-semibold text-nowrap">Buka Portal</a>
                </div>
              <?php endif; ?>
              <?php if (isAdmin()): ?>
                <div class="d-flex justify-content-between align-items-center gap-2">
                  <span class="text-muted text-truncate">Admin: <strong><?= e(currentAdmin()['name'] ?? '-') ?></strong></span>
                  <a href="<?= e(url('admin/index.php')) ?>" class="text-decoration-none fw-semibold text-nowrap">Buka Dasbor</a>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small rounded-3"><?= e($error) ?></div>
          <?php endif; ?>

          <form method="post" action="<?= e(url('login.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="role" id="loginRoleInput" value="<?= e($selectedRole) ?>">

            <div class="mb-3">
              <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-person"></i></span>
                <input type="email" name="email" id="loginEmailInput" class="form-control border-start-0" placeholder="Email kampus / Gmail" value="<?= e($_POST['email'] ?? '') ?>" required>
              </div>
            </div>

            <div class="mb-3">
              <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" id="loginPasswordInput" class="form-control border-start-0 border-end-0" placeholder="Kata sandi" required>
                <button class="btn btn-outline-secondary border-start-0 bg-white" type="button" data-toggle-password="loginPasswordInput">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3 small">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="rememberMe">
                <label class="form-check-label text-muted" for="rememberMe">Ingat saya</label>
              </div>
              <a href="<?= e(url('panduan.php')) ?>" class="text-decoration-none text-muted">Butuh bantuan?</a>
            </div>

            <button type="submit" class="btn btn-campus-primary w-100 py-2 mb-3">
              Masuk <i class="bi bi-arrow-right ms-1"></i>
            </button>

            <div class="text-center small text-muted mb-3">
              Belum punya akun? <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-decoration-none" style="color: var(--warna-ink);">Buat Akun</a>
            </div>

            <div class="border-top pt-3">
              <div class="small text-muted mb-2">Masuk sebagai</div>
              <div class="row g-2">
                <div class="col-6">
                  <button type="button" class="role-toggle-btn w-100 <?= $selectedRole !== 'admin' ? 'active' : '' ?>" data-role-choice="student">
                    <i class="bi bi-mortarboard me-1"></i> Mahasiswa
                  </button>
                </div>
                <div class="col-6">
                  <button type="button" class="role-toggle-btn w-100 <?= $selectedRole === 'admin' ? 'active' : '' ?>" data-role-choice="admin">
                    <i class="bi bi-shield-lock me-1"></i> Admin
                  </button>
                </div>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
