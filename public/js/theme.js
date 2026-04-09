// ═══════════════════════════════════════════════════════
//  theme.js  –  CROUS Versailles
//  Chargé en bas de page (après le DOM complet)
//  L'init du thème est déjà faite par le script inline <head>
// ═══════════════════════════════════════════════════════

(function () {
    var btn = document.getElementById('theme-toggle');
    if (!btn) return;

    function isDark() {
        return document.documentElement.getAttribute('data-theme') === 'dark';
    }

    function updateBtn() {
        btn.textContent = isDark() ? '☀️' : '🌙';
        var label = isDark() ? 'Passer en mode clair' : 'Passer en mode sombre';
        btn.setAttribute('title', label);
        btn.setAttribute('aria-label', label);
    }

    btn.addEventListener('click', function () {
        if (isDark()) {
            document.documentElement.removeAttribute('data-theme');
            localStorage.setItem('crous-theme', 'light');
        } else {
            document.documentElement.setAttribute('data-theme', 'dark');
            localStorage.setItem('crous-theme', 'dark');
        }
        updateBtn();
    });

    // Synchronise l'icône avec le thème actuel au chargement
    updateBtn();
})();
