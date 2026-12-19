<?php
$pdo = getDbConnection();
$user = currentUser();
$unreadCount = getUnreadNotificationCount(
    $pdo,
    ($user['role'] ?? '') === 'admin' ? ($user['admin_id'] ?? null) : ($user['user_id'] ?? null),
    $user['role'] ?? 'student'
);
$currentPage = basename($_SERVER['PHP_SELF']);
$flash = getFlash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? APP_NAME) ?> · <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg student-navbar py-2">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="<?= e(url('index.php')) ?>">
      <img src="<?= e(url('assets/images/imgLogoCampusLostFound1.png')) ?>" alt="Logo Campus Lost & Found" height="36">
      <div class="lh-sm">
        <div class="fw-bold" style="color: var(--warna-ink); font-size: 14px;">Campus</div>
        <div class="fw-bold" style="color: var(--warna-ink); font-size: 14px;">Lost &amp; Found</div>
      </div>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#studentNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="studentNav">
      <ul class="navbar-nav mx-auto gap-1 align-items-lg-center my-2 my-lg-0">
        <li class="nav-item">
          <a class="student-nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Beranda</a>
        </li>
        <li class="nav-item">
          <a class="student-nav-link <?= in_array($currentPage, ['katalog.php', 'detail-barang.php', 'ajukan-klaim.php'], true) ? 'active' : '' ?>" href="<?= e(url('katalog.php')) ?>">Temukan Barang</a>
        </li>
        <li class="nav-item">
          <a class="student-nav-link <?= $currentPage === 'lapor-hilang.php' ? 'active' : '' ?>" href="<?= e(url('lapor-hilang.php')) ?>">Laporkan Kehilangan</a>
        </li>
        <li class="nav-item">
          <a class="student-nav-link <?= in_array($currentPage, ['panduan.php', 'jadwal-pengambilan.php'], true) ? 'active' : '' ?>" href="<?= e(url('panduan.php')) ?>">Panduan</a>
        </li>
        <li class="nav-item">
          <a class="student-nav-link <?= $currentPage === 'tentang.php' ? 'active' : '' ?>" href="<?= e(url('tentang.php')) ?>">Tentang Kami</a>
        </li>
        <?php if ($user): ?>
          <li class="nav-item">
            <a class="student-nav-link <?= $currentPage === 'aktivitas.php' ? 'active' : '' ?>" href="<?= e(url('aktivitas.php')) ?>">Aktivitas saya</a>
          </li>
        <?php endif; ?>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if ($user): ?>
          <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-campus-mist btn-sm">
              <i class="bi bi-shield-check me-1"></i> Ruang Admin
            </a>
          <?php endif; ?>
          <a href="<?= e(url('notifikasi.php')) ?>" class="btn btn-light position-relative rounded-circle p-2 border" title="Notifikasi">
            <i class="bi bi-bell" style="color: var(--warna-ink);"></i>
            <?php if ($unreadCount > 0): ?>
              <span class="notif-dot"></span>
            <?php endif; ?>
          </a>
          <a href="<?= e(url('logout.php')) ?>" class="btn btn-campus-primary btn-sm px-3" style="background-color: var(--warna-ink); border-color: var(--warna-ink);">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar
          </a>
        <?php else: ?>
          <a href="<?= e(url('notifikasi.php')) ?>" class="btn btn-light position-relative rounded-circle p-2 border" title="Notifikasi">
            <i class="bi bi-bell" style="color: var(--warna-ink);"></i>
          </a>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-campus-primary btn-sm px-3" style="background-color: var(--warna-ink); border-color: var(--warna-ink);">
            <i class="bi bi-person me-1"></i> Masuk
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<?php if ($flash): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show alert-auto-dismiss shadow-sm rounded-3" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  </div>
<?php endif; ?>
