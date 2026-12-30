(function () {
  const root = document.documentElement;
  const themeBtn = document.getElementById('themeToggle');

  function syncThemeLabel() {
    if (!themeBtn) return;
    const isDark = root.classList.contains('d');
    themeBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    const lbl = themeBtn.querySelector('[data-theme-label]');
    if (lbl) lbl.textContent = isDark ? 'Clair' : 'Sombre';
  }

  if (themeBtn) {
    syncThemeLabel();
    themeBtn.addEventListener('click', function () {
      const isDark = root.classList.toggle('d');
      try { localStorage.setItem('d', isDark ? '1' : '0'); } catch (e) {}
      syncThemeLabel();
    });
  }

  // Profile dropdown close on outside click or Escape
  document.addEventListener('click', function (event) {
    document.querySelectorAll('details.profile-menu[open]').forEach(function (menu) {
      if (!menu.contains(event.target)) {
        menu.removeAttribute('open');
      }
    });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      document.querySelectorAll('details.profile-menu[open]').forEach(function (menu) {
        menu.removeAttribute('open');
      });
    }
  });

  // CSP-safe confirmation dialogs
  document.addEventListener('submit', function (event) {
    const form = event.target;
    if (form && form.dataset && form.dataset.confirm) {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    }
  });

  // CSP-safe print buttons
  document.querySelectorAll('[data-print]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      window.print();
    });
  });
})();
