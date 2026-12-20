<?php
$currentAdminPage = basename($_SERVER['PHP_SELF']);
?>
<aside id="adminSidebar" class="admin-sidebar">
  <div class="p-3 d-flex align-items-center gap-2 border-bottom border-white border-opacity-10">
    <div class="bg-white rounded-3 p-1 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; flex-shrink:0;">
      <img src="<?= e(url('assets/images/imgLogoCampusLostFound1.png')) ?>" alt="Logo" height="24">
    </div>
    <div class="sidebar-brand-text lh-sm">
      <div class="fw-bold text-white" style="font-size: 13.5px;">Campus Lost &amp; Found</div>
      <div class="text-white-50" style="font-size: 10.5px;">POS LOST &amp; FOUND</div>
    </div>
  </div>

  <div class="px-3 pt-2 pb-1">
    <button id="sidebarToggleBtn" type="button" class="btn btn-sm w-100 text-white d-flex align-items-center justify-content-between rounded-3" style="background: rgba(255,255,255,0.12); font-size: 12px;">
      <span id="sidebarToggleLabel" class="sidebar-label">Ciutkan menu</span>
      <i class="bi bi-chevron-left"></i>
    </button>
  </div>

  <div class="flex-grow-1 overflow-y-auto py-2">
    <div class="sidebar-section-title px-4 py-1 text-uppercase text-white-50 fw-semibold" style="font-size: 10.5px; letter-spacing: .06em;">Ringkasan</div>
    <a href="<?= e(url('admin/index.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'index.php' ? 'active' : '' ?>">
      <i class="bi bi-grid-1x2-fill"></i>
      <span class="sidebar-label">Dasbor</span>
      <?php if ($currentAdminPage === 'index.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>

    <div class="sidebar-section-title px-4 pt-3 pb-1 text-uppercase text-white-50 fw-semibold" style="font-size: 10.5px; letter-spacing: .06em;">Laporan &amp; Klaim</div>
    <a href="<?= e(url('admin/laporan-hilang.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'laporan-hilang.php' ? 'active' : '' ?>">
      <i class="bi bi-search"></i>
      <span class="sidebar-label">Laporan kehilangan</span>
      <?php if ($currentAdminPage === 'laporan-hilang.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
    <a href="<?= e(url('admin/laporan-temuan.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'laporan-temuan.php' ? 'active' : '' ?>">
      <i class="bi bi-box-seam"></i>
      <span class="sidebar-label">Laporan penemuan</span>
      <?php if ($currentAdminPage === 'laporan-temuan.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
    <a href="<?= e(url('admin/verifikasi-laporan.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'verifikasi-laporan.php' ? 'active' : '' ?>">
      <i class="bi bi-check2-circle"></i>
      <span class="sidebar-label">Verifikasi laporan</span>
      <?php if ($currentAdminPage === 'verifikasi-laporan.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
    <a href="<?= e(url('admin/verifikasi-klaim.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'verifikasi-klaim.php' ? 'active' : '' ?>">
      <i class="bi bi-file-earmark-check"></i>
      <span class="sidebar-label">Verifikasi klaim</span>
      <?php if ($currentAdminPage === 'verifikasi-klaim.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>

    <div class="sidebar-section-title px-4 pt-3 pb-1 text-uppercase text-white-50 fw-semibold" style="font-size: 10.5px; letter-spacing: .06em;">Operasional</div>
    <a href="<?= e(url('admin/inventaris.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'inventaris.php' ? 'active' : '' ?>">
      <i class="bi bi-archive"></i>
      <span class="sidebar-label">Inventaris barang</span>
      <?php if ($currentAdminPage === 'inventaris.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
    <a href="<?= e(url('admin/pengembalian.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'pengembalian.php' ? 'active' : '' ?>">
      <i class="bi bi-arrow-left-right"></i>
      <span class="sidebar-label">Pengembalian</span>
      <?php if ($currentAdminPage === 'pengembalian.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
    <a href="<?= e(url('admin/riwayat-pengembalian.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'riwayat-pengembalian.php' ? 'active' : '' ?>">
      <i class="bi bi-clock-history"></i>
      <span class="sidebar-label">Riwayat pengembalian</span>
      <?php if ($currentAdminPage === 'riwayat-pengembalian.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
    <a href="<?= e(url('admin/notifikasi.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'notifikasi.php' ? 'active' : '' ?>">
      <i class="bi bi-bell"></i>
      <span class="sidebar-label">Notifikasi</span>
      <?php if ($currentAdminPage === 'notifikasi.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
    <?php if (isSuperAdmin()): ?>
      <a href="<?= e(url('admin/manajemen-admin.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'manajemen-admin.php' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i>
        <span class="sidebar-label">Manajemen admin</span>
        <?php if ($currentAdminPage === 'manajemen-admin.php'): ?><span class="active-dot"></span><?php endif; ?>
      </a>
    <?php endif; ?>
    <a href="<?= e(url('admin/audit-log.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'audit-log.php' ? 'active' : '' ?>">
      <i class="bi bi-journal-check"></i>
      <span class="sidebar-label">Audit log</span>
      <?php if ($currentAdminPage === 'audit-log.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
    <a href="<?= e(url('admin/ganti-password.php')) ?>" class="admin-sidebar-link <?= $currentAdminPage === 'ganti-password.php' ? 'active' : '' ?>">
      <i class="bi bi-key"></i>
      <span class="sidebar-label">Ganti password</span>
      <?php if ($currentAdminPage === 'ganti-password.php'): ?><span class="active-dot"></span><?php endif; ?>
    </a>
  </div>

  <div class="p-2 border-top border-white border-opacity-10">
    <a href="<?= e(url('index.php')) ?>" class="admin-sidebar-link">
      <i class="bi bi-globe"></i>
      <span class="sidebar-label">Portal Mahasiswa</span>
    </a>
    <a href="<?= e(url('logout.php')) ?>" class="admin-sidebar-link text-white-75">
      <i class="bi bi-box-arrow-left"></i>
      <span class="sidebar-label">Keluar</span>
    </a>
  </div>
</aside>
