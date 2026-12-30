<?php
declare(strict_types=1);

/**
 * Cronyx theme defaults.
 *
 * Override any key in your application, e.g. in config/app.php or
 * config/app_local.php:
 *
 *     'Cronyx' => [
 *         'name' => 'My App',
 *         'colors' => ['primary' => '#7c5cff'],
 *     ],
 *
 * App values are merged over these defaults when the plugin boots.
 */
return [
    // Brand name shown next to the logo and in the <title> suffix.
    'name' => 'Cronyx',
    // Logo image (plugin syntax allowed, e.g. 'logo.svg' or 'Cronyx.logo.svg').
    // null renders a coloured tile with the theme icon instead.
    'logo' => null,

    // Areas: which layouts belong to the admin area. Every other layout is
    // treated as the frontend; "Cronyx.admin" counts as "admin". A view can
    // force the area with `$this->set('cronyxArea', 'admin')`.
    'adminLayouts' => ['admin', 'login'],
    // Routing prefixes of the admin area. Pages with another layout (error
    // pages, for example) still get the admin look and colour mode there.
    'adminPrefixes' => ['Admin'],

    // Colour mode per area: 'light', 'dark' or 'auto' (follows the OS).
    'colorMode' => [
        'frontend' => 'auto',
        'admin' => 'dark',
        // Cookie that stores the visitor's choice, suffixed with the area.
        'cookie' => 'cronyx-mode',
        // Optional callable returning the signed-in user's preference:
        // fn (\Cake\Http\ServerRequest $request, string $area): ?string
        // Checked before the cookie, so a stored user setting wins.
        'userPreference' => null,
    ],

    // Brand colours. 'primary' drives buttons, active states and focus rings;
    // the link colours are tuned per mode for contrast.
    'colors' => [
        'primary' => '#2f6fed',
        'linkLight' => '#1f56cf',
        'linkDark' => '#7aa7ff',
    ],

    // Corner radius of cards, inputs and buttons.
    'radius' => '0.5rem',

    // Body font: 'inter' (bundled, self-hosted) or 'system'.
    'font' => 'inter',

    // Content width per area: 'sm', 'md', 'lg', 'xl', 'xxl' or 'fluid'.
    'container' => [
        'frontend' => 'xl',
        'admin' => 'xxl',
    ],

    // Navigation, normalised by the MenuHelper. See MenuHelper for the keys.
    'menus' => [
        'frontend' => [],
        'admin' => [],
    ],

    // Optional source of the menus above, e.g. a navigation plugin:
    // a callable fn (string $menu, \Cake\View\View $view): ?array, or the
    // name of an invokable class. Returning null keeps the configured menu.
    'menuProvider' => null,

    // Admin layout.
    'admin' => [
        // Target of the brand link in the admin header.
        'home' => '/',
        // Search field in the header: null, or ['url' => …, 'placeholder' => …, 'param' => 'q'].
        'search' => null,
        // Signed-in user, read from the request's `identity` (Authentication plugin)
        // or from the `cronyxUser` view variable.
        'user' => [
            'nameField' => 'name',
            'emailField' => 'email',
            'roleField' => 'role',
            // Field with the URL of a picture; null = initials only.
            'avatarField' => null,
            // Extra links in the user menu: [['label' => …, 'url' => …, 'icon' => …]]
            'links' => [],
            // Logout URL (sent as POST with CSRF token), or null to hide.
            'logout' => null,
        ],
        // Thin footer line with the copyright.
        'footer' => true,
        // Toolbar (title, breadcrumbs, actions) stays below the header while the page
        // scrolls, from 768px width up; while it sticks it gets slim. A view overrides it
        // with the `cronyxToolbarSticky` variable (true/false).
        'stickyToolbar' => false,
    ],

    // Frontend navbar.
    'navbar' => [
        // Call-to-action button on the right, e.g.
        // ['label' => 'Sign in', 'url' => ['controller' => 'Users', 'action' => 'login']]
        'cta' => null,
        // Show the light/dark/auto switch.
        'colorModeToggle' => true,
        // User menu for signed-in users (avatar, name, the links and logout of `admin.user`);
        // false hides it.
        'userMenu' => true,
    ],

    // Frontend footer.
    'footer' => [
        // Short text under the brand name.
        'description' => null,
        // Up to three columns: ['title' => 'Navigation', 'links' => [['label' => …, 'url' => …]]]
        // or ['title' => 'Contact', 'lines' => ['Street 1', '12345 City']].
        'columns' => [],
        // Links in the bottom bar, e.g. imprint and privacy policy.
        'legal' => [],
        // Bottom bar text; null renders "© <year> <name>".
        'copyright' => null,
    ],

    // JavaScript extensions, loaded per page with $this->Theme->load('name')
    // and started by data attributes (see README). Add your own entries the
    // same way: 'css' and 'js' are asset paths, 'requires' other extensions.
    'extensions' => [
        'datatables' => [
            'css' => ['Cronyx./vendor/datatables/dataTables.bootstrap5.min.css'],
            'js' => [
                'Cronyx./vendor/datatables/dataTables.min.js',
                'Cronyx./vendor/datatables/dataTables.bootstrap5.min.js',
            ],
        ],
        'tomselect' => [
            'css' => ['Cronyx./vendor/tom-select/tom-select.bootstrap5.min.css'],
            'js' => ['Cronyx./vendor/tom-select/tom-select.complete.min.js'],
        ],
        'flatpickr' => [
            'css' => ['Cronyx./vendor/flatpickr/flatpickr.min.css'],
            'js' => ['Cronyx./vendor/flatpickr/flatpickr.min.js', 'Cronyx./vendor/flatpickr/l10n/de.js'],
        ],
        'chartjs' => [
            'js' => ['Cronyx./vendor/chartjs/chart.umd.min.js'],
        ],
        'sweetalert2' => [
            'css' => ['Cronyx./vendor/sweetalert2/sweetalert2.min.css'],
            'js' => ['Cronyx./vendor/sweetalert2/sweetalert2.min.js'],
        ],
        'dropzone' => [
            'css' => ['Cronyx./vendor/dropzone/dropzone.css'],
            'js' => ['Cronyx./vendor/dropzone/dropzone-min.js'],
        ],
        'quill' => [
            'css' => ['Cronyx./vendor/quill/quill.snow.css'],
            'js' => ['Cronyx./vendor/quill/quill.js'],
        ],
        // TinyMCE is GPL and not bundled: set 'js' to its tinymce.min.js
        // (e.g. copied from vendor/tinymce/tinymce to webroot/js/tinymce).
        'tinymce' => [
            'js' => [],
        ],
        'highlightjs' => [
            'js' => ['Cronyx./vendor/highlightjs/highlight.min.js'],
        ],
    ],

    // Rich-text fields ($this->Form->control('body', ['type' => 'richtext'])).
    'richtext' => [
        // 'quill' or 'tinymce'; falls back to Quill while TinyMCE has no 'js'.
        'editor' => 'quill',
        // Extra options for the editor, e.g. ['toolbar' => …] for TinyMCE.
        'options' => [],
    ],

    // SweetAlert2 on every page: every CakePHP `confirm` and the JavaScript
    // dialogs (Cronyx.alert/confirm/toast) use it. Without it, pages get these
    // dialogs only where they load 'sweetalert2' themselves. Flash messages
    // stay alerts in the page unless 'flash' is true.
    'sweetalert' => [
        'enabled' => false,
        // Also show flash messages with SweetAlert2 instead of in the page.
        'flash' => false,
        // With 'flash': types shown as a small notice in the corner that closes
        // on its own; the other types (warning, error) open a dialog.
        'toast' => ['success', 'info'],
        // Replace window.alert() with Cronyx.alert() on pages that load
        // SweetAlert2. The code after alert() then runs on at once instead of
        // waiting. window.confirm() cannot be replaced (it has to answer at
        // once): use data-cronyx-confirm or await Cronyx.confirm() instead.
        'replaceAlert' => false,
    ],
];
