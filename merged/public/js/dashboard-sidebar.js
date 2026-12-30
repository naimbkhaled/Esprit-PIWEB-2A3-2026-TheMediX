(function () {
  const railButtons = document.querySelectorAll('.rail-btn[data-section]');
  const panel = document.getElementById('sbPanel');
  const sections = document.querySelectorAll('.sb-section[data-section]');
  const backdrop = document.getElementById('sbBackdrop');
  const pinBtn = document.getElementById('sbPin');
  const mobBtn = document.getElementById('mobNavBtn');

  if (!panel) return;

  let activeSection = panel.dataset.defaultSection || '';
  let isPinned = false;

  try {
    isPinned = localStorage.getItem('sb') === '1';
  } catch (e) {}

  function updatePinState() {
    document.body.classList.toggle('sb-pinned', isPinned);
    if (pinBtn) {
      pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false');
    }
  }

  function openSection(id) {
    activeSection = id;
    sections.forEach(function (sec) {
      sec.classList.toggle('active', sec.dataset.section === id);
    });
    railButtons.forEach(function (btn) {
      const match = btn.dataset.section === id;
      btn.setAttribute('aria-expanded', match ? 'true' : 'false');
    });
    panel.classList.add('open');
    if (backdrop && window.innerWidth <= 1100) {
      backdrop.classList.add('show');
    }
  }

  function closePanel() {
    panel.classList.remove('open');
    railButtons.forEach(function (btn) {
      btn.setAttribute('aria-expanded', 'false');
    });
    if (backdrop) backdrop.classList.remove('show');
    document.body.classList.remove('mob-rail-open');
  }

  updatePinState();
  if (isPinned && activeSection && window.innerWidth > 1100) {
    openSection(activeSection);
  }

  railButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const id = btn.dataset.section;
      const alreadyOpen = panel.classList.contains('open') && activeSection === id;
      if (alreadyOpen && !isPinned) {
        closePanel();
      } else {
        openSection(id);
      }
    });
  });

  if (pinBtn) {
    pinBtn.addEventListener('click', function () {
      isPinned = !isPinned;
      try { localStorage.setItem('sb', isPinned ? '1' : '0'); } catch (e) {}
      updatePinState();
    });
  }

  if (mobBtn) {
    mobBtn.addEventListener('click', function () {
      const open = document.body.classList.toggle('mob-rail-open');
      if (backdrop) backdrop.classList.toggle('show', open);
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', closePanel);
  }

  document.addEventListener('click', function (e) {
    if (isPinned && window.innerWidth > 1100) return;
    const rail = document.getElementById('sbRail');
    if (!panel.classList.contains('open')) return;
    if (!panel.contains(e.target) && (!rail || !rail.contains(e.target)) && (!mobBtn || !mobBtn.contains(e.target))) {
      closePanel();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !isPinned) {
      closePanel();
    }
  });

  document.querySelectorAll('.sb-link').forEach(function (link) {
    link.addEventListener('click', function () {
      if (!isPinned || window.innerWidth <= 1100) {
        closePanel();
      }
    });
  });
})();
