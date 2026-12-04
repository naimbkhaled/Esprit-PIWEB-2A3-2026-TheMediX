document.addEventListener('DOMContentLoaded', function () {
    var preloader = document.getElementById('preloader');
    if (preloader) {
        preloader.classList.add('hidden');
    }

    function syncThemeButtons() {
        var isDark = document.documentElement.classList.contains('d');
        var buttons = document.querySelectorAll('[data-theme-toggle]');
        buttons.forEach(function (btn) {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute('title', isDark ? 'Passer au thème clair' : 'Passer au thème sombre');
            btn.setAttribute('aria-label', isDark ? 'Passer au thème clair' : 'Passer au thème sombre');
            var useEl = btn.querySelector('use');
            if (useEl) {
                useEl.setAttribute('href', isDark ? '#ic-sun' : '#ic-moon');
            }
        });
    }

    syncThemeButtons();

    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.documentElement.classList.toggle('d');
            var isDark = document.documentElement.classList.contains('d');
            try {
                localStorage.setItem('d', isDark ? '1' : '0');
            } catch (e) {}
            syncThemeButtons();
        });
    });
});
