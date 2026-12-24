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
});
