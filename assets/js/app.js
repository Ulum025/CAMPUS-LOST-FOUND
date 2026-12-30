document.addEventListener('DOMContentLoaded', () => {
  // Pengaturan buka-tutup sidebar admin (desktop dan drawer HP)
  const sidebar = document.getElementById('adminSidebar');
  const toggleBtn = document.getElementById('sidebarToggleBtn');
  const toggleLabel = document.getElementById('sidebarToggleLabel');
  const mobileBtn = document.getElementById('mobileSidebarBtn');
  const backdrop = document.getElementById('adminSidebarBackdrop');

  if (sidebar && toggleBtn) {
    const saved = localStorage.getItem('clf_sidebar_collapsed') === '1';
    if (saved && window.innerWidth >= 992) {
      sidebar.classList.add('collapsed');
      if (toggleLabel) toggleLabel.textContent = 'Perluas';
    }

    toggleBtn.addEventListener('click', () => {
      if (window.innerWidth < 992) {
        sidebar.classList.remove('mobile-open');
        if (backdrop) backdrop.classList.remove('show');
        return;
      }
      sidebar.classList.toggle('collapsed');
      const isCollapsed = sidebar.classList.contains('collapsed');
      localStorage.setItem('clf_sidebar_collapsed', isCollapsed ? '1' : '0');
      if (toggleLabel) {
        toggleLabel.textContent = isCollapsed ? 'Perluas' : 'Ciutkan menu';
      }
    });
  }

  if (sidebar && mobileBtn) {
    mobileBtn.addEventListener('click', () => {
      sidebar.classList.toggle('mobile-open');
      if (backdrop) backdrop.classList.toggle('show', sidebar.classList.contains('mobile-open'));
    });
  }

  if (sidebar && backdrop) {
    backdrop.addEventListener('click', () => {
      sidebar.classList.remove('mobile-open');
      backdrop.classList.remove('show');
    });
  }

  // Pilihan peran pada halaman masuk
  const roleBtns = document.querySelectorAll('[data-role-choice]');
  const roleInput = document.getElementById('loginRoleInput');

  if (roleBtns.length && roleInput) {
    roleBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        roleBtns.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        roleInput.value = btn.dataset.roleChoice;
      });
    });
  }

  // Tombol tampilkan atau sembunyikan kata sandi
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.togglePassword);
      if (!target) return;
      target.type = target.type === 'password' ? 'text' : 'password';
    });
  });

  // Perpindahan foto galeri barang per sudut pandang
  const galleryImg = document.getElementById('galleryMainImg');
  const galleryCounter = document.getElementById('galleryCounter');
  const angleBtns = document.querySelectorAll('[data-gallery-angle]');

  if (galleryImg && angleBtns.length) {
    angleBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        angleBtns.forEach((b) => {
          b.classList.remove('bg-warning-subtle', 'fw-bold');
          b.classList.add('btn-campus-mist');
        });
        btn.classList.remove('btn-campus-mist');
        btn.classList.add('bg-warning-subtle', 'fw-bold');

        const newSrc = btn.dataset.photoSrc;
        const idx = btn.dataset.photoIndex || '1';
        const total = btn.dataset.photoTotal || '3';

        galleryImg.classList.add('switching');
        setTimeout(() => {
          galleryImg.src = newSrc;
          galleryImg.classList.remove('switching');
        }, 160);

        if (galleryCounter) {
          galleryCounter.textContent = `${idx} dari ${total} · Foto referensi`;
        }
      });
    });
  }

  // Tutup otomatis pesan notifikasi setelah 5 detik
  document.querySelectorAll('.alert-auto-dismiss').forEach((el) => {
    setTimeout(() => {
      el.style.transition = 'opacity 0.35s ease';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 360);
    }, 5000);
  });

  // Dropdown lokasi bertingkat: Kampus -> Gedung
  const campusBuildings = {
    'Kampus 1 (Pabelan)': [
      'Bookstore', 'Gd. Menwa/Lab KESMASY', 'Gd.Satpam', 'Gedung A (FAI-FIK)',
      'Gedung A. LAB TERPADU FAI', 'Gedung B (FKIP + Microteaching)', 'Gedung C (FKIP)',
      'Gedung CC (FKIP)', 'Gedung D (FIK)', 'Gedung E (FKIP)', 'Gedung FIK/Eks BPD',
      'Gedung I (FH-FG-LBIPU)', 'Gedung K (FFAR + OSCEE)', 'Gedung M (FIK + Masjid Fadlurahman)',
      'Gedung Mahad Abu Bakar', 'Gedung MUP', 'Gedung O (Auditorium)', 'Gedung P (Loket Mahasiswa)',
      'Gedung POR', 'Gedung Q', 'Gedung S (Islamic Center)', 'Gedung T (Griya Mahasiswa)',
      'PPG', 'Toko Koperasi'
    ],
    'Kampus 2 (Pabelan)': [
      'Gedung F (FT)', 'Gedung G (FEB)', 'Gedung GG', 'Gedung H (FT)', 'Gedung J (FT-FKI)',
      'Gedung L (FPSI-PASCA+PROFESI)', 'Gedung N (Perpustakaan)', 'Gedung R (GOR)',
      'Gedung Siti Walidah', 'Gedung W (LPPIK & Masjid Sudalmiyah Rais)', 'Pos Satpam'
    ],
    'Kampus 4 (FKU/Rusunawa)': [
      'Gedung Biru', 'Gedung FK', 'Gedung Hijau', 'Gedung Kuning',
      'Gedung Rusunawa I (Putri)', 'Gedung Rusunawa II (Putra)', 'Masjid KH. Mas Mansyur'
    ]
  };

  function populateBuildingsForScope(campusSelect, preselect = '') {
    const scope = campusSelect.closest('form') || document;
    const buildingSelect = scope.querySelector('[data-building-select]');
    if (!buildingSelect) return;

    const list = campusBuildings[campusSelect.value] || [];
    buildingSelect.innerHTML = '<option value="">Pilih Gedung</option>';
    list.forEach((b) => {
      const opt = document.createElement('option');
      opt.value = b;
      opt.textContent = b;
      if (b === preselect) opt.selected = true;
      buildingSelect.appendChild(opt);
    });
  }

  document.querySelectorAll('[data-campus-select]').forEach((campusSelect) => {
    const scope = campusSelect.closest('form') || document;
    const buildingSelect = scope.querySelector('[data-building-select]');
    if (campusSelect.value && buildingSelect) {
      populateBuildingsForScope(campusSelect, buildingSelect.dataset.selected || '');
    }
  });

  document.addEventListener('change', (e) => {
    const campusSelect = e.target.closest('[data-campus-select]');
    if (campusSelect) {
      populateBuildingsForScope(campusSelect, '');
    }
  });

  document.addEventListener('shown.bs.modal', (e) => {
    const campusSelect = e.target.querySelector('[data-campus-select]');
    const buildingSelect = e.target.querySelector('[data-building-select]');
    if (campusSelect && campusSelect.value && buildingSelect) {
      populateBuildingsForScope(campusSelect, buildingSelect.dataset.selected || buildingSelect.value || '');
    }
  });

  // Handler terpadu untuk area unggah file (klik kotak, tarik-lepas, dan pratinjau)
  function renderDropzonePreview(zone, file) {
    const img = zone.querySelector('[data-dropzone-img]');
    const placeholder = zone.querySelector('[data-dropzone-placeholder]');
    if (!img || !placeholder) return;

    if (!file) {
      img.src = '';
      img.classList.add('d-none');
      placeholder.classList.remove('d-none');
      if (placeholder.dataset.defaultHtml) {
        placeholder.innerHTML = placeholder.dataset.defaultHtml;
      }
      return;
    }

    const sizeKb = Math.max(1, Math.round(file.size / 1024));
    if (file.type && file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = (ev) => {
        img.src = ev.target.result;
        img.classList.remove('d-none');
        placeholder.classList.add('d-none');
      };
      reader.readAsDataURL(file);
    } else {
      img.src = '';
      img.classList.add('d-none');
      placeholder.classList.remove('d-none');
      const safeName = file.name.replace(/[<>&"]/g, '');
      placeholder.innerHTML = '<i class="bi bi-file-earmark-pdf-fill text-danger fs-3 d-block mb-1"></i><strong class="d-block text-truncate px-2">' + safeName + '</strong><span class="small">' + sizeKb + ' KB</span>';
    }
  }

  document.querySelectorAll('[data-dropzone]').forEach((zone) => {
    const input = document.getElementById(zone.dataset.dropzone);
    const placeholder = zone.querySelector('[data-dropzone-placeholder]');
    if (placeholder && !placeholder.dataset.defaultHtml) {
      placeholder.dataset.defaultHtml = placeholder.innerHTML;
    }
    if (!input) return;

    zone.addEventListener('click', () => input.click());
    zone.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        input.click();
      }
    });

    input.addEventListener('change', () => {
      renderDropzonePreview(zone, input.files && input.files[0]);
    });

    ['dragenter', 'dragover'].forEach((evt) => {
      zone.addEventListener(evt, (e) => {
        e.preventDefault();
        zone.classList.add('is-dragover');
      });
    });

    ['dragleave', 'drop'].forEach((evt) => {
      zone.addEventListener(evt, (e) => {
        e.preventDefault();
        zone.classList.remove('is-dragover');
      });
    });

    zone.addEventListener('drop', (e) => {
      const files = e.dataTransfer && e.dataTransfer.files;
      if (files && files.length) {
        input.files = files;
        renderDropzonePreview(zone, files[0]);
      }
    });
  });

  // Animasi angka naik pada kartu ringkasan dasbor
  document.querySelectorAll('[data-count-up]').forEach((el) => {
    const target = parseInt(el.dataset.countUp, 10) || 0;
    if (target <= 0) {
      el.textContent = '0';
      return;
    }
    const duration = 650;
    const start = performance.now();
    const tick = (now) => {
      const progress = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = String(Math.round(target * eased));
      if (progress < 1) {
        requestAnimationFrame(tick);
      } else {
        el.textContent = String(target);
      }
    };
    el.textContent = '0';
    requestAnimationFrame(tick);
  });

  // Animasi pengisian batang progres saat dasbor dibuka
  const bars = document.querySelectorAll('[data-progress-target]');
  if (bars.length) {
    requestAnimationFrame(() => {
      setTimeout(() => {
        bars.forEach((bar) => {
          bar.style.width = bar.dataset.progressTarget + '%';
        });
      }, 120);
    });
  }

  // Pembaruan jumlah notifikasi & sinkronisasi data real-time (polling tiap 4 detik)
  const pollUrl = document.body.dataset.notifPoll;
  const notifBadges = document.querySelectorAll('[data-notif-badge]');
  if (pollUrl && notifBadges.length) {
    const path = window.location.pathname;
    const isLiveViewPage =
      /\/admin\/(index\.php|verifikasi-laporan\.php|verifikasi-klaim\.php|laporan-temuan\.php|laporan-hilang\.php|inventaris\.php|pengembalian\.php|riwayat-pengembalian\.php|notifikasi\.php)?$/.test(path) ||
      /\/(index\.php|katalog\.php|aktivitas\.php|jadwal-pengambilan\.php|notifikasi\.php)?$/.test(path);

    let lastVersion = null;
    let pendingReload = false;
    let refreshBanner = null;
    let formDirty = false;

    document.addEventListener('input', (e) => {
      if (e.target.closest('form') && !e.target.closest('form[method="get"]')) {
        formDirty = true;
      }
    });

    const showRefreshPill = () => {
      if (refreshBanner) return;
      refreshBanner = document.createElement('button');
      refreshBanner.type = 'button';
      refreshBanner.className = 'btn btn-campus-primary btn-sm shadow-lg position-fixed bottom-0 end-0 m-3 rounded-pill px-3 py-2';
      refreshBanner.style.zIndex = '2000';
      refreshBanner.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Data baru tersedia &middot; Muat ulang';
      refreshBanner.addEventListener('click', () => window.location.reload());
      document.body.appendChild(refreshBanner);
    };

    document.addEventListener('hidden.bs.modal', () => {
      if (pendingReload && !document.querySelector('.modal.show') && !formDirty) {
        window.location.reload();
      }
    });

    const pollServer = () => {
      fetch(pollUrl, { credentials: 'same-origin', cache: 'no-store' })
        .then((res) => (res.ok ? res.json() : null))
        .then((data) => {
          if (!data || !data.authenticated) return;

          const count = parseInt(data.unread, 10) || 0;
          const label = count > 99 ? '99+' : String(count);
          notifBadges.forEach((badge) => {
            badge.textContent = label;
            badge.classList.toggle('d-none', count <= 0);
          });

          if (!isLiveViewPage || !data.version) return;
          if (lastVersion === null) {
            lastVersion = data.version;
            return;
          }
          if (data.version !== lastVersion) {
            lastVersion = data.version;
            const modalOpen = !!document.querySelector('.modal.show');
            if (modalOpen || formDirty) {
              pendingReload = true;
              showRefreshPill();
            } else {
              window.location.reload();
            }
          }
        })
        .catch(() => {});
    };

    pollServer();
    setInterval(pollServer, 4000);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') pollServer();
    });
  }

  // Global Lightbox Foto: klik foto mana saja untuk perbesar, zoom (+/-, scroll, double-click), & geser (pan)
  const lightboxEl = document.createElement('div');
  lightboxEl.className = 'clf-lightbox';
  lightboxEl.setAttribute('role', 'dialog');
  lightboxEl.setAttribute('aria-modal', 'true');
  lightboxEl.setAttribute('aria-label', 'Pratinjau foto');
  lightboxEl.innerHTML = [
    '<div class="clf-lightbox-bar">',
    '  <div class="clf-lightbox-title" data-lb-title>Pratinjau Foto</div>',
    '  <div class="clf-lightbox-controls">',
    '    <button type="button" class="clf-lb-btn" data-lb-zoom-out title="Perkecil (-)" aria-label="Perkecil"><i class="bi bi-zoom-out"></i></button>',
    '    <span class="clf-lb-zoom-label" data-lb-zoom-label>100%</span>',
    '    <button type="button" class="clf-lb-btn" data-lb-zoom-in title="Perbesar (+)" aria-label="Perbesar"><i class="bi bi-zoom-in"></i></button>',
    '    <button type="button" class="clf-lb-btn" data-lb-reset title="Reset ukuran (0)">Reset</button>',
    '    <button type="button" class="clf-lb-btn" data-lb-close title="Tutup (Esc)" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>',
    '  </div>',
    '</div>',
    '<div class="clf-lightbox-stage" data-lb-stage>',
    '  <img class="clf-lightbox-img" data-lb-img src="" alt="Pratinjau foto" draggable="false">',
    '  <div class="clf-lightbox-hint">Scroll / double-klik untuk zoom &middot; Seret foto saat diperbesar &middot; Esc untuk tutup</div>',
    '</div>',
  ].join('');
  document.body.appendChild(lightboxEl);

  const lbImg = lightboxEl.querySelector('[data-lb-img]');
  const lbStage = lightboxEl.querySelector('[data-lb-stage]');
  const lbTitle = lightboxEl.querySelector('[data-lb-title]');
  const lbZoomLabel = lightboxEl.querySelector('[data-lb-zoom-label]');
  const lbZoomIn = lightboxEl.querySelector('[data-lb-zoom-in]');
  const lbZoomOut = lightboxEl.querySelector('[data-lb-zoom-out]');
  const lbReset = lightboxEl.querySelector('[data-lb-reset]');
  const lbClose = lightboxEl.querySelector('[data-lb-close]');

  let lbScale = 1;
  let lbX = 0;
  let lbY = 0;
  let lbDragging = false;
  let lbMoved = false;
  let lbStartX = 0;
  let lbStartY = 0;

  const LB_MIN = 0.5;
  const LB_MAX = 4;
  const LB_STEP = 0.25;

  const applyLbTransform = () => {
    lbScale = Math.min(LB_MAX, Math.max(LB_MIN, Math.round(lbScale * 100) / 100));
    if (lbScale <= 1) {
      lbX = 0;
      lbY = 0;
    }
    lbImg.style.transform = `translate(${lbX}px, ${lbY}px) scale(${lbScale})`;
    lbZoomLabel.textContent = `${Math.round(lbScale * 100)}%`;
    lbStage.classList.toggle('is-zoomed', lbScale > 1);
    lbZoomOut.disabled = lbScale <= LB_MIN;
    lbZoomIn.disabled = lbScale >= LB_MAX;
  };

  const openLightbox = (src, title) => {
    if (!src) return;
    lbImg.src = src;
    lbImg.alt = title || 'Pratinjau foto';
    lbTitle.textContent = title || 'Pratinjau Foto';
    lbScale = 1;
    lbX = 0;
    lbY = 0;
    applyLbTransform();
    lightboxEl.classList.add('is-open');
    document.body.dataset.lbPrevOverflow = document.body.style.overflow || '';
    document.body.style.overflow = 'hidden';
  };

  const closeLightbox = () => {
    if (!lightboxEl.classList.contains('is-open')) return;
    lightboxEl.classList.remove('is-open');
    lbImg.src = '';
    document.body.style.overflow = document.body.dataset.lbPrevOverflow || '';
    delete document.body.dataset.lbPrevOverflow;
  };

  const isExcludedLightboxImg = (img) => {
    if (!img || !img.src) return true;
    if (img.classList.contains('clf-lightbox-img')) return true;
    if (img.hasAttribute('data-no-lightbox')) return true;
    if (img.closest('[data-dropzone]')) return true;
    if (img.closest('.navbar-brand, .admin-sidebar, .student-footer, .hero-banner, .hero-banner-compact, .login-stage')) return true;
    const rawSrc = img.getAttribute('src') || '';
    if (!rawSrc || rawSrc.includes('imgLogo') || rawSrc.includes('imgIlustrasi')) return true;
    return false;
  };

  const isImageLink = (link) => {
    const href = (link.getAttribute('href') || '').toLowerCase();
    if (!href || href.endsWith('.pdf')) return false;
    return /\.(jpe?g|png|webp|gif|bmp)(\?.*)?$/.test(href) || href.includes('lihat-dokumen.php');
  };

  document.addEventListener('click', (e) => {
    const img = e.target.closest('img');
    if (img && !isExcludedLightboxImg(img)) {
      const link = img.closest('a');
      if (link && !isImageLink(link)) return;
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
      const title = img.alt || (link ? link.textContent.trim() : '') || 'Pratinjau Foto';
      openLightbox(img.currentSrc || img.src, title);
      return;
    }

    const linkWithImg = e.target.closest('a');
    if (linkWithImg && linkWithImg.querySelector('img') && isImageLink(linkWithImg)) {
      const innerImg = linkWithImg.querySelector('img');
      if (!isExcludedLightboxImg(innerImg)) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        const title = innerImg.alt || linkWithImg.textContent.trim() || 'Pratinjau Foto';
        openLightbox(innerImg.currentSrc || innerImg.src, title);
      }
    }
  }, true);

  lbZoomIn.addEventListener('click', () => {
    lbScale += LB_STEP;
    applyLbTransform();
  });
  lbZoomOut.addEventListener('click', () => {
    lbScale -= LB_STEP;
    applyLbTransform();
  });
  lbReset.addEventListener('click', () => {
    lbScale = 1;
    lbX = 0;
    lbY = 0;
    applyLbTransform();
  });
  lbClose.addEventListener('click', closeLightbox);

  lbStage.addEventListener('wheel', (e) => {
    e.preventDefault();
    lbScale += e.deltaY < 0 ? LB_STEP : -LB_STEP;
    applyLbTransform();
  }, { passive: false });

  lbImg.addEventListener('dblclick', (e) => {
    e.stopPropagation();
    if (lbScale > 1.05) {
      lbScale = 1;
      lbX = 0;
      lbY = 0;
    } else {
      lbScale = 2;
    }
    applyLbTransform();
  });

  lbStage.addEventListener('pointerdown', (e) => {
    if (e.button !== 0 || lbScale <= 1) return;
    lbDragging = true;
    lbMoved = false;
    lbStartX = e.clientX - lbX;
    lbStartY = e.clientY - lbY;
    lbStage.classList.add('is-dragging');
    lbStage.setPointerCapture(e.pointerId);
  });

  lbStage.addEventListener('pointermove', (e) => {
    if (!lbDragging) return;
    const nx = e.clientX - lbStartX;
    const ny = e.clientY - lbStartY;
    if (Math.abs(nx - lbX) > 3 || Math.abs(ny - lbY) > 3) lbMoved = true;
    lbX = nx;
    lbY = ny;
    lbImg.style.transform = `translate(${lbX}px, ${lbY}px) scale(${lbScale})`;
  });

  const endDrag = () => {
    if (!lbDragging) return;
    lbDragging = false;
    lbStage.classList.remove('is-dragging');
  };
  lbStage.addEventListener('pointerup', endDrag);
  lbStage.addEventListener('pointercancel', endDrag);

  lbStage.addEventListener('click', (e) => {
    if (lbMoved) {
      lbMoved = false;
      return;
    }
    if (e.target === lbStage) {
      closeLightbox();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (!lightboxEl.classList.contains('is-open')) return;
    if (e.key === 'Escape') {
      closeLightbox();
    } else if (e.key === '+' || e.key === '=') {
      lbScale += LB_STEP;
      applyLbTransform();
    } else if (e.key === '-') {
      lbScale -= LB_STEP;
      applyLbTransform();
    } else if (e.key === '0') {
      lbScale = 1;
      lbX = 0;
      lbY = 0;
      applyLbTransform();
    }
  });

  // Sinkronkan tombol pill sudut (Depan/Belakang/Samping) saat slider foto digeser
  document.addEventListener('slid.bs.carousel', (e) => {
    const carousel = e.target;
    if (!carousel || !carousel.classList.contains('clf-photo-carousel')) return;
    carousel.querySelectorAll('.clf-carousel-pill').forEach((pill, idx) => {
      pill.classList.toggle('active', idx === e.to);
    });
  });
});
