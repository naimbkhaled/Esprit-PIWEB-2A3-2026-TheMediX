(function () {
  var sidebar = document.getElementById('mxSidebar');
  if (!sidebar) return;

  var backdrop = document.getElementById('mxBackdrop');
  var mobBtn = document.getElementById('mxMobToggle');
  var closeBtn = document.getElementById('mxCloseBtn');

  function setDrawer(open) {
    document.body.classList.toggle('mx-sidebar-open', open);
    if (backdrop) {
      backdrop.classList.toggle('show', open);
    }
    if (mobBtn) {
      mobBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
  }

  if (mobBtn) {
    mobBtn.addEventListener('click', function () {
      setDrawer(!document.body.classList.contains('mx-sidebar-open'));
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      setDrawer(false);
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', function () {
      setDrawer(false);
    });
  }

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && document.body.classList.contains('mx-sidebar-open')) {
      setDrawer(false);
    }
  });

  sidebar.querySelectorAll('.mx-task-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (ev) {
      ev.preventDefault();
      var group = btn.closest('.mx-task-group');
      if (!group) return;
      var willOpen = !group.classList.contains('is-open');
      sidebar.querySelectorAll('.mx-task-group.is-open').forEach(function (other) {
        if (other !== group) {
          other.classList.remove('is-open');
          var otherBtn = other.querySelector('.mx-task-toggle');
          if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
        }
      });
      group.classList.toggle('is-open', willOpen);
      btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
  });

  sidebar.querySelectorAll('a.mx-sublink, a.mx-task-link, a.mx-home-link').forEach(function (link) {
    link.addEventListener('click', function () {
      if (window.innerWidth <= 960) {
        setDrawer(false);
      }
    });
  });
})();
