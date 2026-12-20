<?php
// Komponen kartu barang temuan yang dipakai ulang di Beranda dan Katalog
?>
<div class="col-md-6 col-lg-4 animate-fade-up" style="animation-delay: <?= number_format(($cardIndex ?? 0) * 0.05, 2) ?>s;">
  <a href="<?= e(url('detail-barang.php?id=' . $item['report_id'])) ?>" class="text-decoration-none">
    <div class="campus-card campus-card-interactive p-3 h-100 d-flex flex-column">
      <div class="item-thumb-wrap mb-3">
        <img src="<?= e(url($item['thumb_url'] ?: 'assets/images/imgFotoDompetHitam.png')) ?>" alt="<?= e($item['item_name']) ?>">
        <span class="item-cat-badge"><i class="bi <?= e($cardIcon ?? 'bi-box-seam') ?>"></i></span>
      </div>
      <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
        <h3 class="font-serif-display h4 mb-0" style="color: var(--warna-ink);"><?= e($item['item_name']) ?></h3>
        <?= renderStatusBadge($item['status']) ?>
      </div>
      <p class="small text-muted mb-2 flex-grow-1"><?= e(mb_strimwidth($item['description'], 0, 80, '...')) ?></p>
      <div class="small text-muted">
        <div class="mb-1"><?= renderLocationChips($item['location']) ?></div>
        <div class="d-flex justify-content-between align-items-center mt-1">
          <span class="fw-semibold" style="color: var(--warna-blue);">
            <?= e($item['category_name']) ?><?= !empty($showPublicCode) ? ' &middot; ' . e($item['public_code']) : '' ?>
          </span>
          <span><?= e(formatTanggal($item['report_date'])) ?></span>
        </div>
      </div>
    </div>
  </a>
</div>
