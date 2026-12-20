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
});
