<?php
$pdo = getDbConnection();
$adminUser = currentUser();
$adminUnread = getUnreadNotificationCount($pdo, $adminUser['admin_id'] ?? null, 'admin');
$flash = getFlash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Admin') ?> · <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="admin-shell">
  <div id="adminSidebarBackdrop" class="admin-sidebar-backdrop"></div>
  <?php require __DIR__ . '/sidebar_admin.php'; ?>
  <div class="admin-main">
    <header class="admin-topbar gap-2">
      <div class="d-flex align-items-center gap-2">
        <button id="mobileSidebarBtn" type="button" class="btn btn-light btn-sm border d-lg-none" aria-label="Buka menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div class="small text-muted">
          <span class="d-none d-sm-inline">Ruang petugas &rsaquo; </span><strong style="color: var(--warna-ink);"><?= e($pageTitle ?? 'Dasbor') ?></strong>
        </div>
      </div>
      <div class="d-flex align-items-center gap-3">
        <a href="<?= e(url('admin/notifikasi.php')) ?>" class="btn btn-light position-relative rounded-circle p-2 border">
          <i class="bi bi-bell" style="color: var(--warna-ink);"></i>
          <?php if ($adminUnread > 0): ?><span class="notif-dot"></span><?php endif; ?>
        </a>
        <div class="d-flex align-items-center gap-2 bg-light px-3 py-1 rounded-pill border">
          <i class="bi bi-shield-check text-success"></i>
          <div class="lh-sm">
            <div class="fw-semibold" style="font-size: 12.5px; color: var(--warna-ink);"><?= e($adminUser['name'] ?? 'Admin kampus') ?></div>
            <div class="text-muted" style="font-size: 10.5px;"><?= e($adminUser['jabatan'] ?? 'Administrator') ?></div>
          </div>
        </div>
      </div>
    </header>

    <main class="p-3 p-md-4 flex-grow-1">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show alert-auto-dismiss shadow-sm rounded-3 mb-4" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
