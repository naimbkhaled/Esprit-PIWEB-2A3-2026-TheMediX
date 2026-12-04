document.addEventListener('DOMContentLoaded', function () {
    var rail = document.querySelector('.rail');
    var panel = document.getElementById('rail-panel');
    var overlay = document.querySelector('.overlay');
    var pinBtn = document.getElementById('panel-pin');
    var closeBtn = document.getElementById('panel-close');
    var panelTitle = document.getElementById('panel-title');
    var sectionButtons = document.querySelectorAll('.rail-btn[data-section]');
    var sections = document.querySelectorAll('.panel-section[data-section]');

    if (!rail || !panel) {
        return;
    }

    var activeSection = null;
    var isPinned = false;

    try {
        isPinned = localStorage.getItem('sb') === '1';
    } catch (e) {
        isPinned = false;
    }

    function syncPinUi() {
        if (!pinBtn) {
            return;
        }
        pinBtn.classList.toggle('pinned', isPinned);
        pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false');
        pinBtn.setAttribute('title', isPinned ? 'Détacher le panneau' : 'Épingler le panneau');
    }

    function syncOverlay() {
        if (!overlay) {
            return;
        }
        var isOpen = panel.classList.contains('open');
        var isMobile = window.innerWidth < 1100;
        overlay.classList.toggle('show', isOpen && isMobile);
    }

    function showSection(key) {
        activeSection = key;
        sections.forEach(function (sec) {
            var match = sec.getAttribute('data-section') === key;
            sec.classList.toggle('hidden', !match);
        });
        sectionButtons.forEach(function (btn) {
            var match = btn.getAttribute('data-section') === key;
            btn.classList.toggle('open', match);
            btn.setAttribute('aria-expanded', match ? 'true' : 'false');
            if (match && panelTitle) {
                panelTitle.textContent = btn.getAttribute('data-label') || '';
            }
        });
    }

    function openPanel(key) {
        var wasOpen = panel.classList.contains('open');
        if (wasOpen && activeSection !== key) {
            panel.classList.remove('open');
            window.setTimeout(function () {
                showSection(key);
                panel.classList.add('open');
                document.body.classList.add('panel-open');
                syncOverlay();
            }, 90);
            return;
        }
        showSection(key);
        panel.classList.add('open');
        panel.setAttribute('aria-hidden', 'false');
        document.body.classList.add('panel-open');
        syncOverlay();
    }

    function closePanel() {
        panel.classList.remove('open');
        panel.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('panel-open');
        activeSection = null;
        sectionButtons.forEach(function (btn) {
            btn.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
        });
        syncOverlay();
    }

    sectionButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-section');
            if (panel.classList.contains('open') && activeSection === key) {
                closePanel();
            } else {
                openPanel(key);
            }
        });
    });

    if (pinBtn) {
        syncPinUi();
        pinBtn.addEventListener('click', function () {
            isPinned = !isPinned;
            try {
                localStorage.setItem('sb', isPinned ? '1' : '0');
            } catch (e) {}
            syncPinUi();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closePanel);
    }

    if (overlay) {
        overlay.addEventListener('click', closePanel);
    }

    panel.querySelectorAll('.nav a').forEach(function (link) {
        link.addEventListener('click', function () {
            if (!isPinned || window.innerWidth < 1100) {
                closePanel();
            }
        });
    });

    document.addEventListener('click', function (ev) {
        if (!panel.classList.contains('open')) {
            return;
        }
        if (isPinned && window.innerWidth >= 1100) {
            return;
        }
        if (!panel.contains(ev.target) && !rail.contains(ev.target)) {
            closePanel();
        }
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && panel.classList.contains('open')) {
            closePanel();
        }
    });

    window.addEventListener('resize', syncOverlay);

    if (isPinned && window.innerWidth >= 1100) {
        var currentBtn = rail.querySelector('.rail-btn.on[data-section]');
        var initialKey = currentBtn
            ? currentBtn.getAttribute('data-section')
            : (sectionButtons.length ? sectionButtons[0].getAttribute('data-section') : null);
        if (initialKey) {
            openPanel(initialKey);
        }
    }
});
