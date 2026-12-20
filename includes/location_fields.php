<?php
// Komponen form lokasi bertingkat: Kampus -> Gedung -> Detail Lokasi Lengkap
$campusMap = getCampusLocations();
$selectedCampus = $locCampus ?? '';
$selectedBuilding = $locBuilding ?? '';
$detailValue = $locDetail ?? '';
$colClass = $locColClass ?? 'col-md-6';
$isCompact = !empty($locCompact);
$inputSizeClass = $isCompact ? 'form-select-sm' : '';
$textSizeClass = $isCompact ? 'form-control-sm' : '';
?>
<div class="<?= e($colClass) ?> campus-location-group">
  <label class="form-label small fw-semibold">Kampus *</label>
  <select name="campus" class="form-select <?= e($inputSizeClass) ?>" data-campus-select data-selected="<?= e($selectedCampus) ?>" required>
    <option value="">Pilih Kampus</option>
    <?php foreach (array_keys($campusMap) as $campusName): ?>
      <option value="<?= e($campusName) ?>" <?= $selectedCampus === $campusName ? 'selected' : '' ?>>
        <?= e($campusName) ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>
<div class="<?= e($colClass) ?> campus-building-group">
  <label class="form-label small fw-semibold">Gedung *</label>
  <select name="building" class="form-select <?= e($inputSizeClass) ?>" data-building-select data-selected="<?= e($selectedBuilding) ?>" required>
    <option value="">Pilih Gedung</option>
    <?php if ($selectedCampus !== '' && isset($campusMap[$selectedCampus])): ?>
      <?php foreach ($campusMap[$selectedCampus] as $bld): ?>
        <option value="<?= e($bld) ?>" <?= $selectedBuilding === $bld ? 'selected' : '' ?>><?= e($bld) ?></option>
      <?php endforeach; ?>
    <?php endif; ?>
  </select>
</div>
<div class="col-12">
  <label class="form-label small fw-semibold">Detail lokasi lengkap (lantai, ruang, atau patokan) *</label>
  <textarea name="location_detail" rows="2" class="form-control <?= e($textSizeClass) ?>" placeholder="Contoh: Lantai 2, Ruang Lab Komputer B dekat meja depan / area parkiran motor sisi utara" required><?= e($detailValue) ?></textarea>
</div>
