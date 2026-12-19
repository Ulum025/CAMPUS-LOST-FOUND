document.addEventListener('DOMContentLoaded', () => {
  // 1. Admin Sidebar Toggle (Mode Penuh <-> Ringkas + Mobile Drawer)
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

  // 2. Login Role Toggle + Demo Autofill
  const roleBtns = document.querySelectorAll('[data-role-choice]');
  const roleInput = document.getElementById('loginRoleInput');
  const emailInput = document.getElementById('loginEmailInput');
  const passInput = document.getElementById('loginPasswordInput');
  const demoFillBtn = document.getElementById('demoAutofillBtn');

  if (roleBtns.length && roleInput) {
    roleBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        roleBtns.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        roleInput.value = btn.dataset.roleChoice;
      });
    });
  }

  if (demoFillBtn && emailInput && passInput && roleInput) {
    demoFillBtn.addEventListener('click', () => {
      if (roleInput.value === 'admin') {
        emailInput.value = 'admin@ums.ac.id';
        passInput.value = 'AdminUms#2026!';
      } else {
        emailInput.value = 'mahasiswa@ums.ac.id';
        passInput.value = 'MhsUms#2026!';
      }
    });
  }

  // 3. Password visibility toggle
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.togglePassword);
      if (!target) return;
      target.type = target.type === 'password' ? 'text' : 'password';
    });
  });

  // 4. Gallery 3-Angle Switcher with Smooth Crossfade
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

  // 5. Auto-dismiss flash alerts after 5s
  document.querySelectorAll('.alert-auto-dismiss').forEach((el) => {
    setTimeout(() => {
      el.style.transition = 'opacity 0.35s ease';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 360);
    }, 5000);
  });
});
