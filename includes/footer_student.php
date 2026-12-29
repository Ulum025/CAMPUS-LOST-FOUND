<footer class="student-footer pt-5">
  <div class="container pb-4">
    <div class="row g-4">
      <div class="col-lg-3">
        <div class="d-flex align-items-center gap-2 mb-3">
          <img src="<?= e(url('assets/images/imgLogoCampusLostFound1.png')) ?>" alt="Logo" height="36">
          <div class="lh-sm fw-bold" style="color: var(--warna-ink);">
            Campus<br>Lost &amp; Found
          </div>
        </div>
        <p class="small text-muted mb-0">
          Universitas Muhammadiyah Surakarta<br>
          Jl. A. Yani, Pabelan, Kartasura,<br>
          Sukoharjo, Jawa Tengah 57162
        </p>
      </div>

      <div class="col-6 col-lg-3">
        <h6 class="fw-bold mb-3" style="color: var(--warna-ink);">Layanan</h6>
        <ul class="list-unstyled small d-flex flex-column gap-2">
          <li><a href="<?= e(url('index.php')) ?>" class="text-decoration-none text-muted">Beranda</a></li>
          <li><a href="<?= e(url('katalog.php')) ?>" class="text-decoration-none text-muted">Barang Temuan</a></li>
          <li><a href="<?= e(url('aktivitas.php')) ?>" class="text-decoration-none text-muted">Aktivitas Saya</a></li>
          <li><a href="<?= e(url('tentang.php')) ?>" class="text-decoration-none text-muted">Tentang Kami</a></li>
        </ul>
      </div>

      <div class="col-6 col-lg-3">
        <h6 class="fw-bold mb-3" style="color: var(--warna-ink);">Kontak</h6>
        <ul class="list-unstyled small text-muted d-flex flex-column gap-2">
          <li><i class="bi bi-envelope-fill me-2 text-primary"></i>lostfound@ums.ac.id</li>
          <li><i class="bi bi-telephone-fill me-2 text-primary"></i>+62 812-3456-7890</li>
          <li><i class="bi bi-geo-alt-fill me-2 text-primary"></i>Pos Lost &amp; Found (Gedung Rektorat)</li>
        </ul>
      </div>

      <div class="col-lg-3">
        <h6 class="fw-bold mb-3" style="color: var(--warna-ink);">Ikuti Kami</h6>
        <div class="d-flex gap-2">
          <a href="#" class="btn btn-light btn-sm rounded-circle border" aria-label="WhatsApp"><i class="bi bi-whatsapp text-success"></i></a>
          <a href="#" class="btn btn-light btn-sm rounded-circle border" aria-label="Instagram"><i class="bi bi-instagram text-danger"></i></a>
          <a href="#" class="btn btn-light btn-sm rounded-circle border" aria-label="TikTok"><i class="bi bi-tiktok text-dark"></i></a>
          <a href="#" class="btn btn-light btn-sm rounded-circle border" aria-label="Facebook"><i class="bi bi-facebook text-primary"></i></a>
        </div>
      </div>
    </div>

    <div class="campus-card p-3 p-md-4 mt-4">
      <div class="row align-items-center g-3">
        <div class="col-md-5">
          <div class="d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-geo-alt-fill text-primary fs-5"></i>
            <h6 class="fw-bold mb-0" style="color: var(--warna-ink);">Lokasi Pos Kehilangan</h6>
          </div>
          <p class="small text-muted mb-3">Di dekat titik lokasi ini terdapat Pos Lost &amp; Found / Pos Keamanan kampus. Peta di samping dapat digeser dan diperbesar/perkecil.</p>
          <div class="d-flex flex-wrap gap-2">
            <a href="https://maps.app.goo.gl/5PmUQ3GcyX9pmfNL8" target="_blank" rel="noopener" class="btn btn-campus-primary btn-sm rounded-pill px-3">
              <i class="bi bi-map me-1"></i> Lihat di Google Maps &rarr;
            </a>
            <button type="button" class="btn btn-campus-secondary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#footerMapModal">
              <i class="bi bi-arrows-fullscreen me-1"></i> Lebarkan Peta
            </button>
          </div>
        </div>
        <div class="col-md-7">
          <div class="rounded-3 border overflow-hidden shadow-sm" style="height: 200px; resize: vertical; min-height: 150px; max-height: 420px;">
            <iframe
              title="Peta Lokasi Pos Keamanan UMS"
              src="https://maps.google.com/maps?q=Universitas%20Muhammadiyah%20Surakarta&t=&z=16&ie=UTF8&iwloc=&output=embed"
              width="100%"
              height="100%"
              style="border:0; display:block;"
              allowfullscreen=""
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade">
            </iframe>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="student-footer-bottom py-3 text-center">
    &copy; 2026 Campus Lost &amp; Found &ndash; Universitas Muhammadiyah Surakarta. All rights reserved.
  </div>
</footer>

<!-- Modal Peta Interaktif Lebar -->
<div class="modal fade" id="footerMapModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden">
      <div class="modal-accent-bar mt-2"></div>
      <div class="modal-header border-0 pb-2 justify-content-between align-items-start flex-wrap gap-2">
        <div class="me-auto" style="min-width: 0;">
          <div class="small fw-bold text-uppercase text-muted" style="font-size: 11px;">POS KEAMANAN &amp; LOST &amp; FOUND</div>
          <h5 class="font-serif-display modal-title mb-0" style="color: var(--warna-ink);">Lokasi Pos Kehilangan UMS</h5>
        </div>
        <div class="d-flex gap-3 align-items-center flex-shrink-0">
          <a href="https://maps.app.goo.gl/5PmUQ3GcyX9pmfNL8" target="_blank" rel="noopener" class="btn btn-campus-primary btn-sm text-nowrap">Buka di Google Maps &rarr;</a>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
      </div>
      <div class="modal-body pt-0">
        <div class="rounded-3 overflow-hidden border" style="height: 480px;">
          <iframe
            title="Peta Interaktif Pos Keamanan UMS"
            src="https://maps.google.com/maps?q=Universitas%20Muhammadiyah%20Surakarta&t=&z=16&ie=UTF8&iwloc=&output=embed"
            width="100%"
            height="100%"
            style="border:0; display:block;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade">
          </iframe>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>?v=20261229a"></script>
</body>
</html>
