<?php
require_once __DIR__ . '/config/app.php';

if (isStudent()) {
    redirect('index.php');
}

$pdo = getDbConnection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($name === '' || $nim === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $cek = $pdo->prepare('SELECT user_id FROM users WHERE email = ? OR nim = ? LIMIT 1');
        $cek->execute([$email, $nim]);
        $cekAdm = $pdo->prepare('SELECT admin_id FROM admins WHERE email = ? LIMIT 1');
        $cekAdm->execute([$email]);
        if ($cek->fetch() || $cekAdm->fetch()) {
            $error = 'Email atau NIM tersebut sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (name, nim, email, password_hash) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $nim, $email, $hash]);
            $userId = (int) $pdo->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['csrf_token_student'] = bin2hex(random_bytes(32));
            $_SESSION['last_activity_student'] = time();
            $_SESSION['auth_student'] = [
                'user_id' => $userId,
                'name'    => $name,
                'nim'     => $nim,
                'email'   => $email,
                'role'    => 'student',
            ];
            setFlash('success', 'Akun mahasiswa berhasil dibuat! Selamat datang di Campus Lost & Found.', 'student');
            redirect('index.php');
        }
    }
}

$pageTitle = 'Buat Akun Baru';
require __DIR__ . '/includes/header_student.php';
?>

<section class="login-stage py-5 d-flex align-items-center">
  <div class="login-wave-bottom"></div>
  <div class="container position-relative" style="z-index: 2;">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5 animate-fade-up">
        <div class="login-card p-4 p-md-5">
          <div class="text-center mb-4">
            <h1 class="font-serif-display h3 mb-1" style="color: var(--warna-ink);">Buat akun baru</h1>
            <p class="small text-muted mb-0">Daftar sebagai mahasiswa untuk melaporkan kehilangan dan mengajukan klaim.</p>
          </div>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small rounded-3"><?= e($error) ?></div>
          <?php endif; ?>

          <form method="post" action="<?= e(url('register.php')) ?>">
            <div class="mb-3">
              <label class="form-label small fw-semibold">Nama lengkap</label>
              <input type="text" name="name" class="form-control" placeholder="Contoh: Raka Pratama" value="<?= e($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">NIM</label>
              <input type="text" name="nim" class="form-control" placeholder="Contoh: L300240001" value="<?= e($_POST['nim'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Email kampus / Gmail</label>
              <input type="email" name="email" class="form-control" placeholder="nama@student.ums.ac.id" value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Kata sandi</label>
              <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
            </div>
            <div class="mb-4">
              <label class="form-label small fw-semibold">Konfirmasi kata sandi</label>
              <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi kata sandi" required>
            </div>

            <button type="submit" class="btn btn-campus-primary w-100 py-2 mb-3">
              Daftar Sekarang <i class="bi bi-arrow-right ms-1"></i>
            </button>
            <div class="text-center small text-muted">
              Sudah punya akun? <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-decoration-none" style="color: var(--warna-ink);">Masuk di sini</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer_student.php'; ?>
