/*!
 * Cronyx theme for CakePHP 5 (MIT)
 * Runs in <head>, before the first paint: resolves the colour mode 'auto'
 * and sets the theme colours (meta cronyx-vars) through the CSSOM, which a
 * Content Security Policy without 'unsafe-inline' allows.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    var mode = root.getAttribute('data-cronyx-mode');
    if (mode !== 'light' && mode !== 'dark') {
        mode = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    root.setAttribute('data-bs-theme', mode);
    // Scripts run: flash alerts that SweetAlert2 shows instead are hidden.
    root.setAttribute('data-cronyx-js', '');

    var meta = document.querySelector('meta[name="cronyx-vars"]');
    if (!meta) {
        return;
    }
    try {
        var vars = JSON.parse(meta.getAttribute('content') || '{}');
        Object.keys(vars).forEach(function (name) {
            if (name.indexOf('--cronyx-') === 0) {
                root.style.setProperty(name, String(vars[name]));
            }
        });
    } catch (e) {
        // Keep the defaults from cronyx.css.
    }
})();
