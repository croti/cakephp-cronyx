/*!
 * Cronyx theme for CakePHP 5 (MIT)
 * Colour mode switching. The initial mode is set server-side and by
 * cronyx-mode.js in <head>; this file handles the switch and 'auto' updates.
 * Also: back links (data-cronyx-back), questions before an action
 * (data-cronyx-confirm, CakePHP's `confirm` and postLink() without inline
 * scripts) and an eye in password fields to show the password.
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
            // CakePHP's own `confirm` or postLink() on the same element: run
            // its action directly, answered once is enough.
            if (cakeAction(element)) {
                runCake(element);
                return;
            }
            element.setAttribute('data-cronyx-confirmed', '');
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

    // CakePHP renders its `confirm` option (data-confirm-message) and
    // postLink() as onclick attributes, which a Content Security Policy
    // without 'unsafe-inline' blocks: the question is skipped and postLinks
    // do nothing. Cronyx takes these clicks over: it asks (SweetAlert2 when
    // loaded, else confirm()) and then follows the link, submits the button
    // or the postLink's form. With or without a policy, the same way.
    function postLinkForm(element) {
        var match = /document\.([\w-]+)\.requestSubmit/.exec(element.getAttribute('onclick') || '');
        if (match && document.forms[match[1]]) {
            return document.forms[match[1]];
        }
        var previous = element.previousElementSibling;
        if (element.tagName === 'A' && element.getAttribute('href') === '#'
            && previous instanceof HTMLFormElement && /^post_/.test(previous.getAttribute('name') || '')) {
            return previous;
        }
        return null;
    }

    function isSubmit(element) {
        return (element.tagName === 'BUTTON' || element.tagName === 'INPUT')
            && element.type === 'submit' && element.form instanceof HTMLFormElement;
    }

    function cakeAction(element) {
        if (postLinkForm(element)) {
            return true;
        }
        if (!element.hasAttribute('data-confirm-message')) {
            return false;
        }
        return isSubmit(element) || (element.tagName === 'A' && !!element.getAttribute('href'));
    }

    function runCake(element) {
        var form = postLinkForm(element);
        if (form) {
            form.requestSubmit();
        } else if (isSubmit(element)) {
            element.form.requestSubmit(element);
        } else if (element.target && element.target !== '_self') {
            window.open(element.href, element.target, 'noopener');
        } else {
            window.location.assign(element.href);
        }
    }

    function askCake(element) {
        var message = element.getAttribute('data-confirm-message');
        if (!message) {
            return Promise.resolve(true);
        }
        var cronyx = window.Cronyx || {};
        if (window.Swal && typeof cronyx.confirm === 'function') {
            var danger = element.matches('.btn-danger, .text-danger, .btn-outline-danger, .dropdown-item-danger');
            return cronyx.confirm(message, { danger: danger });
        }
        return Promise.resolve(window.confirm(message));
    }

    document.addEventListener('click', function (event) {
        var element = event.target.closest('[data-confirm-message], a[onclick*="requestSubmit"]');
        // With data-cronyx-confirm as well, the listener above asks.
        if (!element || element.hasAttribute('data-cronyx-confirm') || !cakeAction(element)) {
            return;
        }
        // A link opened in a new tab or window: no question, as before.
        if (element.tagName === 'A' && !postLinkForm(element)
            && (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0)) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        askCake(element).then(function (confirmed) {
            if (confirmed) {
                runCake(element);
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

    // Without the script in <head> (blocked, or an older layout): set the
    // Bootstrap theme now, the Cronyx palette depends on it.
    if (!root.hasAttribute('data-bs-theme')) {
        root.setAttribute('data-bs-theme', effective(currentMode()));
    }
    markActive(currentMode());

    // Widths set through the CSSOM: a policy without 'unsafe-inline' drops
    // style attributes (stat_card progress bars).
    window.Cronyx.progress = function (scope) {
        (scope || document).querySelectorAll('[data-cronyx-progress]').forEach(function (el) {
            var value = parseFloat(el.getAttribute('data-cronyx-progress'));
            if (!isNaN(value)) {
                el.style.width = Math.max(0, Math.min(100, value)) + '%';
            }
        });
    };
    window.Cronyx.progress();

    // Flash alerts SweetAlert2 was to show (Cronyx.sweetalert.flash): if
    // cronyx-extensions.js has not taken them over by now, show them as
    // they are, so that no message is lost.
    window.addEventListener('load', function () {
        document.querySelectorAll('.cronyx-flash-fallback').forEach(function (el) {
            el.classList.add('cronyx-flash-show');
        });
    });

    // CakePHP puts the message for an empty required field into
    // data-validity-message and sets it through oninvalid/oninput handlers,
    // which a policy without 'unsafe-inline' blocks. Do the same here, so the
    // form's own message shows instead of the browser's. ('invalid' does not
    // bubble: listen in the capture phase.)
    function isFilled(field) {
        if (field.type === 'checkbox' || field.type === 'radio') {
            return field.checked;
        }
        return field.value !== '';
    }
    document.addEventListener('invalid', function (event) {
        var field = event.target;
        if (!field || !field.hasAttribute || !field.hasAttribute('data-validity-message')) {
            return;
        }
        field.setCustomValidity('');
        if (!isFilled(field)) {
            field.setCustomValidity(field.getAttribute('data-validity-message'));
        }
    }, true);
    ['input', 'change'].forEach(function (type) {
        document.addEventListener(type, function (event) {
            var field = event.target;
            if (field && field.hasAttribute && field.hasAttribute('data-validity-message')) {
                field.setCustomValidity('');
            }
        }, true);
    });

    // Sticky toolbar: keep it right below the header, whatever the header's
    // height; make it slim while it sticks (a bottom margin makes up for the
    // lost height, so the content below does not jump) and leave room for
    // header and toolbar when the page jumps to an anchor or a field.
    var stickyBar = document.querySelector('[data-cronyx-sticky]');
    var header = document.querySelector('.cronyx-admin-header');
    if (stickyBar && header) {
        var wide = window.matchMedia('(min-width: 768px)');
        var stuck = false;
        var waiting = false;
        var place = function () {
            var headerHeight = header.offsetHeight;
            root.style.setProperty('--cronyx-header-height', headerHeight + 'px');
            root.style.setProperty('--cronyx-sticky-offset', (headerHeight + stickyBar.offsetHeight + 16) + 'px');
            // background and hairline from window edge to window edge, without overflow
            stickyBar.style.setProperty('--cronyx-bleed-left', (-stickyBar.getBoundingClientRect().left) + 'px');
            stickyBar.style.setProperty('--cronyx-bleed-width', root.clientWidth + 'px');
        };
        var setStuck = function (on) {
            if (on === stuck) {
                return;
            }
            stuck = on;
            if (on) {
                var before = stickyBar.offsetHeight;
                stickyBar.classList.add('cronyx-toolbar-stuck');
                stickyBar.style.marginBottom = Math.max(0, before - stickyBar.offsetHeight) + 'px';
            } else {
                stickyBar.classList.remove('cronyx-toolbar-stuck');
                stickyBar.style.marginBottom = '';
            }
            place();
        };
        var check = function () {
            waiting = false;
            setStuck(wide.matches && window.scrollY > 0
                && stickyBar.getBoundingClientRect().top <= header.offsetHeight + 1);
        };
        window.addEventListener('scroll', function () {
            if (!waiting) {
                waiting = true;
                window.requestAnimationFrame(check);
            }
        }, { passive: true });
        window.addEventListener('resize', function () {
            setStuck(false);
            place();
            check();
        });
        if (window.ResizeObserver) {
            new ResizeObserver(place).observe(header);
        }
        place();
        check();
    }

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
