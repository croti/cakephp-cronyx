/*!
 * Cronyx theme for CakePHP 5 (MIT)
 * Colour mode switching. The initial mode is set server-side and by the
 * inline script in <head>; this file handles the switch and 'auto' updates.
 * Also: back links (data-cronyx-back), questions before an action
 * (data-cronyx-confirm) and an eye in password fields to show the password.
 *
 * Markup: any element with data-cronyx-mode-set="light|dark|auto", e.g.
 *   <button type="button" data-cronyx-mode-set="dark">Dark</button>
 */
(function () {
    'use strict';

    var root = document.documentElement;
    var media = window.matchMedia('(prefers-color-scheme: dark)');
    var MODES = ['light', 'dark', 'auto'];

    function currentMode() {
        var mode = root.getAttribute('data-cronyx-mode');
        return MODES.indexOf(mode) === -1 ? 'auto' : mode;
    }

    function effective(mode) {
        if (mode === 'auto') {
            return media.matches ? 'dark' : 'light';
        }
        return mode;
    }

    function markActive(mode) {
        document.querySelectorAll('[data-cronyx-mode-set]').forEach(function (el) {
            var active = el.getAttribute('data-cronyx-mode-set') === mode;
            el.classList.toggle('active', active);
            el.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        document.querySelectorAll('[data-cronyx-mode-icon]').forEach(function (el) {
            el.hidden = el.getAttribute('data-cronyx-mode-icon') !== effective(mode);
        });
    }

    function store(mode) {
        var name = root.getAttribute('data-cronyx-cookie') || 'cronyx-mode';
        var secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = name + '=' + mode + '; path=/; max-age=31536000; SameSite=Lax' + secure;
    }

    function apply(mode, persist) {
        if (MODES.indexOf(mode) === -1) {
            return;
        }
        root.setAttribute('data-cronyx-mode', mode);
        root.setAttribute('data-bs-theme', effective(mode));
        if (persist) {
            store(mode);
        }
        markActive(mode);
        root.dispatchEvent(new CustomEvent('cronyx:colormode', {
            detail: { mode: mode, theme: effective(mode) }
        }));
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-cronyx-mode-set]');
        if (!trigger) {
            return;
        }
        event.preventDefault();
        apply(trigger.getAttribute('data-cronyx-mode-set'), true);
    });

    // Links with data-cronyx-back go back in the history when there is one
    // and otherwise follow their href (e.g. on error pages).
    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-cronyx-back]');
        if (!link || window.history.length < 2 || !document.referrer) {
            return;
        }
        event.preventDefault();
        window.history.back();
    });

    // data-cronyx-confirm="Delete this post?" on a link, button or form asks
    // first: with SweetAlert2 when the page loads it (Cronyx.confirm from
    // cronyx-extensions.js), else with the browser's confirm(). Optional
    // data-cronyx-confirm-title and data-cronyx-confirm-ok set the title and
    // the confirm button; danger classes or data-cronyx-danger make it a red
    // warning. Put it on the form or on its submit button, not on both.
    function escapeHtml(text) {
        return text.replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function askFirst(element) {
        var message = element.getAttribute('data-cronyx-confirm');
        var title = element.getAttribute('data-cronyx-confirm-title');
        var ok = element.getAttribute('data-cronyx-confirm-ok');
        var cronyx = window.Cronyx || {};
        if (window.Swal && typeof cronyx.confirm === 'function') {
            // SweetAlert2 takes title and button text as HTML: escape them,
            // the attributes are plain text.
            var swal = {};
            if (title) {
                swal.title = escapeHtml(title);
            }
            if (ok) {
                swal.confirmButtonText = escapeHtml(ok);
            }
            var danger = element.hasAttribute('data-cronyx-danger')
                || element.matches('.btn-danger, .text-danger, .btn-outline-danger, .dropdown-item-danger');
            return cronyx.confirm(message, { danger: danger, swal: swal });
        }
        return Promise.resolve(window.confirm(title ? title + '\n\n' + message : message));
    }

    document.addEventListener('click', function (event) {
        var element = event.target.closest('[data-cronyx-confirm]');
        if (!element || element.tagName === 'FORM') {
            return;
        }
        if (element.hasAttribute('data-cronyx-confirmed')) {
            element.removeAttribute('data-cronyx-confirmed');
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        askFirst(element).then(function (confirmed) {
            if (!confirmed) {
                return;
            }
            element.setAttribute('data-cronyx-confirmed', '');
            // CakePHP's own `confirm` on the same element (onclick calling
            // confirm()) is answered already: once is enough.
            var original = window.confirm;
            if (element.hasAttribute('data-confirm-message')) {
                window.confirm = function () {
                    return true;
                };
            }
            try {
                element.click();
            } finally {
                window.confirm = original;
            }
        });
    }, true);

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-cronyx-confirm')) {
            return;
        }
        if (form.hasAttribute('data-cronyx-confirmed')) {
            form.removeAttribute('data-cronyx-confirmed');
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        var submitter = event.submitter && event.submitter.form === form ? event.submitter : null;
        askFirst(form).then(function (confirmed) {
            if (!confirmed) {
                return;
            }
            if (typeof form.requestSubmit === 'function') {
                form.setAttribute('data-cronyx-confirmed', '');
                form.requestSubmit(submitter || undefined);
            } else {
                form.submit();
            }
        });
    }, true);

    // Password fields get an eye inside the field that shows and hides the
    // password. Opt out with data-cronyx-no-reveal; fields in an input-group
    // are left alone. Before the form is sent the field is a password field
    // again, so the browser stores it as one.
    var german = /^de\b/i.test(root.lang || '');
    var REVEAL = {
        show: german ? 'Passwort anzeigen' : 'Show password',
        hide: german ? 'Passwort verbergen' : 'Hide password'
    };

    function revealState(input, button, shown) {
        input.type = shown ? 'text' : 'password';
        button.setAttribute('aria-pressed', shown ? 'true' : 'false');
        button.setAttribute('aria-label', shown ? REVEAL.hide : REVEAL.show);
        button.title = shown ? REVEAL.hide : REVEAL.show;
        button.firstChild.className = 'bi ' + (shown ? 'bi-eye-slash' : 'bi-eye');
    }

    function addReveal(input) {
        if (input.hasAttribute('data-cronyx-revealable') || input.hasAttribute('data-cronyx-no-reveal')
            || input.closest('.input-group, .form-floating')) {
            return;
        }
        input.setAttribute('data-cronyx-revealable', '');
        var wrap = document.createElement('span');
        wrap.className = 'cronyx-reveal';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'cronyx-reveal-btn';
        button.appendChild(document.createElement('i')).setAttribute('aria-hidden', 'true');
        if (input.id) {
            button.setAttribute('aria-controls', input.id);
        }
        wrap.appendChild(button);
        revealState(input, button, false);
        // Keep the focus and the caret in the field
        button.addEventListener('mousedown', function (event) {
            event.preventDefault();
        });
        button.addEventListener('click', function () {
            var start = input.selectionStart;
            var end = input.selectionEnd;
            revealState(input, button, input.type === 'password');
            if (document.activeElement === input && start !== null) {
                input.setSelectionRange(start, end);
            }
        });
        button.disabled = input.disabled;
        if (input.form) {
            input.form.addEventListener('submit', function () {
                revealState(input, button, false);
            });
        }
    }

    window.Cronyx = window.Cronyx || {};
    window.Cronyx.passwordReveal = function (scope) {
        (scope || document).querySelectorAll('input[type="password"]').forEach(addReveal);
    };
    window.Cronyx.passwordReveal();

    media.addEventListener('change', function () {
        if (currentMode() === 'auto') {
            apply('auto', false);
        }
    });

    window.Cronyx = window.Cronyx || {};
    window.Cronyx.setColorMode = function (mode) {
        apply(mode, true);
    };

    markActive(currentMode());

    // Tooltips and popovers are opt-in in Bootstrap: start every one in the page.
    if (window.bootstrap) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            window.bootstrap.Tooltip.getOrCreateInstance(el);
        });
        document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
            window.bootstrap.Popover.getOrCreateInstance(el);
        });
    }
})();
