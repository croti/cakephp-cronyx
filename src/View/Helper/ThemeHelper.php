<?php
declare(strict_types=1);

namespace Cronyx\View\Helper;

use ArrayAccess;
use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\I18n\I18n;
use Cake\View\Helper;
use Cronyx\View\ColorModeResolver;
use Cronyx\View\Widget\RichTextWidget;
use InvalidArgumentException;
use function Cake\Core\h;
use function Cake\I18n\__d;

/**
 * Glue between the Cronyx configuration and the layouts.
 *
 * Typical layout usage:
 *
 *     <html <?= $this->Theme->htmlAttributes() ?>>
 *     <head> … <?= $this->Theme->head() ?></head>
 *     <body> … <?= $this->Theme->scripts() ?></body>
 *
 * @property \Cake\View\Helper\HtmlHelper $Html
 * @extends \Cake\View\Helper<\Cake\View\View>
 */
class ThemeHelper extends Helper
{
    public const AREA_FRONTEND = 'frontend';
    public const AREA_ADMIN = 'admin';

    /**
     * Bootstrap theme colours accepted as `tone`.
     *
     * @var array<string>
     */
    public const TONES = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'];

    /**
     * Components and the keys they accept (see templates/element/components).
     *
     * @var array<string, array<string>>
     */
    public const COMPONENTS = [
        'card' => ['title', 'subtitle', 'icon', 'tone', 'actions', 'body', 'footer', 'flush', 'class', 'id'],
        'empty_state' => ['icon', 'title', 'text', 'action', 'actions', 'tone', 'compact', 'class'],
        'page_header' => ['eyebrow', 'title', 'lead', 'actions', 'class'],
        'stat_card' => [
            'label', 'value', 'icon', 'tone', 'trend', 'trendUp', 'trendGood', 'hint', 'progress', 'url', 'class',
        ],
    ];

    /**
     * @var array<array-key, array<string, mixed>|string>
     */
    protected array $helpers = ['Html'];

    protected const DEFAULT_PRIMARY = '#2f6fed';

    /**
     * Extensions loaded for this page, in load order.
     *
     * @var array<string, true>
     */
    protected array $extensions = [];

    /**
     * Stylesheets already printed (by head()).
     *
     * @var array<string, true>
     */
    protected array $printedCss = [];

    /**
     * Flash messages handed to SweetAlert2 (see flash()).
     *
     * @var list<array{type: string, message: string, html: bool}>
     */
    protected array $flashMessages = [];

    protected const CONTAINERS = ['sm', 'md', 'lg', 'xl', 'xxl', 'fluid'];

    /**
     * Read a value from the merged `Cronyx` configuration.
     *
     * @param string|null $key Dot path below `Cronyx`, or null for everything
     * @param mixed $default Returned when the key is not set
     * @return mixed
     */
    public function setting(?string $key = null, mixed $default = null): mixed
    {
        $path = $key === null ? 'Cronyx' : 'Cronyx.' . $key;

        return Configure::read($path, $default);
    }

    /**
     * The area the current page belongs to: 'admin' or 'frontend'.
     *
     * @return string
     */
    public function area(): string
    {
        $forced = $this->getView()->get('cronyxArea');
        if ($forced === self::AREA_ADMIN || $forced === self::AREA_FRONTEND) {
            return $forced;
        }

        $adminLayouts = (array)$this->setting('adminLayouts', ['admin', 'login']);
        $layout = $this->getView()->getLayout();
        // "Cronyx.admin" is the same layout as "admin" with the Cronyx theme.
        if (str_starts_with($layout, 'Cronyx.')) {
            $layout = substr($layout, strlen('Cronyx.'));
        }
        if (in_array($layout, $adminLayouts, true)) {
            return self::AREA_ADMIN;
        }

        $prefix = $this->getView()->getRequest()->getParam('prefix');
        $adminPrefixes = (array)$this->setting('adminPrefixes', ['Admin']);

        return is_string($prefix) && in_array($prefix, $adminPrefixes, true)
            ? self::AREA_ADMIN
            : self::AREA_FRONTEND;
    }

    /**
     * Render a component element, e.g. `component('stat_card', ['label' => 'Orders'])`.
     *
     * Every key the component knows is passed (missing ones as null), so
     * view variables of the same name never leak into the component.
     *
     * @param string $name Component name, a key of self::COMPONENTS
     * @param array<string, mixed> $data Component options
     * @return string
     * @throws \InvalidArgumentException For an unknown component
     */
    public function component(string $name, array $data = []): string
    {
        if (!isset(self::COMPONENTS[$name])) {
            throw new InvalidArgumentException(sprintf('Unknown Cronyx component `%s`.', $name));
        }
        $data += array_fill_keys(self::COMPONENTS[$name], null);

        return $this->getView()->element('Cronyx.components/' . $name, $data);
    }

    /**
     * A tinted badge, e.g. for a status column.
     *
     * @param string $label Text, escaped
     * @param string $tone Bootstrap colour: primary, success, warning, danger, info, secondary, ...
     * @param array<string, mixed> $options `icon` (Bootstrap Icons name), `pill` (bool), `class`
     * @return string
     */
    public function badge(string $label, string $tone = 'secondary', array $options = []): string
    {
        $tone = $this->tone($tone, 'secondary');
        $class = 'badge bg-' . $tone . '-subtle text-' . $tone . '-emphasis';
        if (!empty($options['pill'])) {
            $class .= ' rounded-pill';
        }
        if (isset($options['class']) && is_string($options['class'])) {
            $class .= ' ' . $options['class'];
        }
        $icon = '';
        if (isset($options['icon']) && is_string($options['icon']) && $options['icon'] !== '') {
            $icon = '<i class="bi bi-' . h($options['icon']) . ' me-1" aria-hidden="true"></i>';
        }

        return '<span class="' . h($class) . '">' . $icon . h($label) . '</span>';
    }

    /**
     * Normalise a tone name to one of the Bootstrap theme colours.
     *
     * @param mixed $tone Tone
     * @param string $fallback Fallback tone
     * @return string
     */
    public function tone(mixed $tone, string $fallback = 'primary'): string
    {
        return is_string($tone) && in_array($tone, self::TONES, true) ? $tone : $fallback;
    }

    /**
     * Resolved colour mode for this page: 'light', 'dark' or 'auto'.
     *
     * @return string
     */
    public function colorMode(): string
    {
        return $this->resolver()->resolve($this->getView()->getRequest(), $this->area());
    }

    /**
     * Attributes for the <html> element: language, area, mode and, for an
     * explicit mode, Bootstrap's `data-bs-theme` (auto is set by script).
     *
     * @return string
     */
    public function htmlAttributes(): string
    {
        $mode = $this->colorMode();
        $attributes = [
            'lang' => $this->language(),
            'data-cronyx-area' => $this->area(),
            'data-cronyx-mode' => $mode,
            'data-cronyx-cookie' => $this->resolver()->cookieName($this->area()),
        ];
        if ($mode !== ColorModeResolver::AUTO) {
            $attributes['data-bs-theme'] = $mode;
        }

        $parts = [];
        foreach ($attributes as $name => $value) {
            $parts[] = sprintf('%s="%s"', $name, h($value));
        }

        return implode(' ', $parts);
    }

    /**
     * Everything the <head> needs: colour-scheme meta, the anti-flash script,
     * the stylesheets and the theme variables.
     *
     * @return string
     */
    public function head(): string
    {
        $token = $this->getView()->getRequest()->getAttribute('csrfToken');

        return implode("\n", array_filter([
            '<meta name="color-scheme" content="light dark">',
            // For scripts that post (uploads, drag and drop).
            is_string($token) && $token !== '' ? '<meta name="csrf-token" content="' . h($token) . '">' : '',
            $this->css(),
            $this->extensionCss(),
            $this->styleVariables(),
            // After the variables: the script reads them (see styleVariables()).
            $this->colorModeScript(),
        ]));
    }

    /**
     * Small synchronous script that resolves 'auto' before the first paint.
     * A file, not an inline script, so that it also runs under a Content
     * Security Policy with `script-src 'self'`.
     *
     * @return string
     */
    public function colorModeScript(): string
    {
        return (string)$this->Html->script('Cronyx.cronyx-mode.js', ['once' => true]);
    }

    /**
     * ` nonce="…"` for an inline block, when the app sets a Content Security
     * Policy with nonces (request attributes `cspScriptNonce` and
     * `cspStyleNonce`, as CakePHP's helpers read them); else nothing.
     *
     * @param string $attribute Request attribute
     * @return string
     */
    protected function nonce(string $attribute): string
    {
        $nonce = $this->getView()->getRequest()->getAttribute($attribute);

        return is_string($nonce) && $nonce !== '' ? ' nonce="' . h($nonce) . '"' : '';
    }

    /**
     * Stylesheet links: Bootstrap, Bootstrap Icons and the Cronyx theme.
     *
     * @return string
     */
    public function css(): string
    {
        return (string)$this->Html->css([
            'Cronyx./vendor/bootstrap/bootstrap.min.css',
            'Cronyx./vendor/bootstrap-icons/bootstrap-icons.min.css',
            'Cronyx.cronyx.css',
        ], ['once' => true]);
    }

    /**
     * Script tags for the end of <body>: Bootstrap's bundle and cronyx.js.
     *
     * @return string
     */
    public function scripts(): string
    {
        return implode("\n", array_filter([
            (string)$this->Html->script([
                'Cronyx./vendor/bootstrap/bootstrap.bundle.min.js',
                'Cronyx.cronyx.js',
            ], ['once' => true]),
            $this->extensionScripts(),
        ]));
    }

    /**
     * Registers the `richtext` field type with the Form helper.
     *
     * @param \Cake\Event\EventInterface<\Cake\View\View> $event Event
     * @param string $viewFile Template file
     * @return void
     */
    public function beforeRender(EventInterface $event, string $viewFile): void
    {
        $view = $this->getView();
        if ($view->helpers()->has('Form')) {
            /** @var \Cake\View\Helper\FormHelper $form */
            $form = $view->helpers()->get('Form');
            $form->addWidget('richtext', [RichTextWidget::class, '_view']);
        }
        if ($this->setting('sweetalert.enabled')) {
            $this->load('sweetalert2');
        }
    }

    /**
     * Flash messages of the page. Rendered as Bootstrap alerts, or with
     * `Cronyx.sweetalert.enabled` and `Cronyx.sweetalert.flash` handed to
     * SweetAlert2: then the alerts are only printed inside <noscript>.
     *
     * @param string $key Flash key
     * @return string
     */
    public function flash(string $key = 'flash'): string
    {
        $view = $this->getView();
        /** @var \Cake\View\Helper\FlashHelper $flashHelper */
        $flashHelper = $view->helpers()->has('Flash')
            ? $view->helpers()->get('Flash')
            : $view->loadHelper('Flash');
        if (!$this->setting('sweetalert.enabled') || !$this->setting('sweetalert.flash')) {
            return (string)$flashHelper->render($key);
        }

        $messages = $view->getRequest()->getSession()->read('Flash.' . $key);
        $html = (string)$flashHelper->render($key);
        if (!is_array($messages) || $html === '') {
            return $html;
        }
        foreach ($messages as $message) {
            if (!is_array($message) || !isset($message['message'])) {
                continue;
            }
            $params = is_array($message['params'] ?? null) ? $message['params'] : [];
            $this->flashMessages[] = [
                'type' => $this->flashType($message),
                'message' => (string)$message['message'],
                'html' => ($params['escape'] ?? true) === false,
            ];
        }
        $this->load('sweetalert2');

        // Shown as they are, hidden once scripts run; SweetAlert2 takes them
        // over, and if it cannot, cronyx.js shows them again.
        return '<div class="cronyx-flash-fallback">' . $html . '</div>';
    }

    /**
     * SweetAlert2 icon for a flash message: success, error, warning or info.
     *
     * @param array<mixed> $message Flash message from the session
     * @return string
     */
    protected function flashType(array $message): string
    {
        $element = str_replace('.', '/', (string)($message['element'] ?? ''));
        $name = strtolower(basename($element));
        if ($name === 'default' || $name === '') {
            $class = $message['params']['class'] ?? '';
            $name = is_array($class) ? implode(' ', $class) : (string)$class;
        }
        $types = ['success' => 'success', 'error' => 'error', 'danger' => 'error', 'warning' => 'warning'];
        foreach ($types as $needle => $type) {
            if (str_contains($name, $needle)) {
                return $type;
            }
        }

        return 'info';
    }

    /**
     * Loads extensions (and what they require) for this page, e.g.
     * `$this->Theme->load('tomselect', 'flatpickr')` in a template.
     *
     * @param string ...$names Names from `Cronyx.extensions`
     * @return $this
     * @throws \InvalidArgumentException For an unknown extension
     */
    public function load(string ...$names)
    {
        foreach ($names as $name) {
            if (isset($this->extensions[$name])) {
                continue;
            }
            $config = $this->setting('extensions.' . $name);
            if (!is_array($config)) {
                throw new InvalidArgumentException(sprintf('Unknown Cronyx extension `%s`.', $name));
            }
            foreach ((array)($config['requires'] ?? []) as $required) {
                $this->load((string)$required);
            }
            $this->extensions[$name] = true;
        }

        return $this;
    }

    /**
     * Names of the extensions loaded for this page.
     *
     * @return array<string>
     */
    public function loaded(): array
    {
        return array_keys($this->extensions);
    }

    /**
     * The editor a rich-text field uses: the requested or configured one,
     * Quill while TinyMCE has no script configured.
     *
     * @param string|null $editor Requested editor
     * @return string 'quill' or 'tinymce'
     */
    public function richtextEditor(?string $editor = null): string
    {
        $editor ??= (string)$this->setting('richtext.editor', 'quill');
        if ($editor === 'tinymce' && (array)$this->setting('extensions.tinymce.js', []) !== []) {
            return 'tinymce';
        }

        return 'quill';
    }

    /**
     * Stylesheets of the loaded extensions not printed yet, plus the
     * Cronyx adjustments for them.
     *
     * @return string
     */
    public function extensionCss(): string
    {
        if ($this->extensions === []) {
            return '';
        }
        $files = [];
        foreach ($this->loaded() as $name) {
            foreach ((array)$this->setting('extensions.' . $name . '.css', []) as $file) {
                $files[] = (string)$file;
            }
        }
        $files[] = 'Cronyx.cronyx-extensions.css';
        $files = array_values(array_filter($files, fn(string $file) => !isset($this->printedCss[$file])));
        foreach ($files as $file) {
            $this->printedCss[$file] = true;
        }

        return $files === [] ? '' : (string)$this->Html->css($files, ['once' => true]);
    }

    /**
     * Scripts of the loaded extensions, their settings and the script that
     * starts them from data attributes. Stylesheets of extensions loaded
     * after head() are added here.
     *
     * @return string
     */
    public function extensionScripts(): string
    {
        if ($this->extensions === []) {
            return '';
        }
        $files = [];
        foreach ($this->loaded() as $name) {
            foreach ((array)$this->setting('extensions.' . $name . '.js', []) as $file) {
                $files[] = (string)$file;
            }
        }
        $files[] = 'Cronyx.cronyx-extensions.js';
        $settings = [
            'lang' => $this->language(),
            'richtext' => [
                'editor' => $this->richtextEditor(),
                // An object in JSON, also when empty.
                'options' => (object)$this->setting('richtext.options', []),
            ],
            'i18n' => $this->scriptTexts(),
            'flash' => $this->flashMessages,
            'flashToast' => array_values((array)$this->setting('sweetalert.toast', [])),
            'replaceAlert' => (bool)$this->setting('sweetalert.replaceAlert', false),
        ];
        $json = (string)json_encode($settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return implode("\n", array_filter([
            $this->extensionCss(),
            // A data block, not a script: allowed under any Content Security Policy.
            '<script type="application/json" id="cronyx-config">' . $json . '</script>',
            (string)$this->Html->script($files, ['once' => true]),
        ]));
    }

    /**
     * Texts the extension script shows, translatable in the cronyx domain.
     *
     * @return array<string, mixed>
     */
    protected function scriptTexts(): array
    {
        return [
            'confirmTitle' => __d('cronyx', 'Are you sure?'),
            'ok' => __d('cronyx', 'OK'),
            'cancel' => __d('cronyx', 'Cancel'),
            'copy' => __d('cronyx', 'Copy'),
            'copied' => __d('cronyx', 'Copied'),
            'noResults' => __d('cronyx', 'No results found'),
            'add' => __d('cronyx', 'Add'),
            'table' => [
                'search' => __d('cronyx', 'Search:'),
                'lengthMenu' => __d('cronyx', '_MENU_ per page'),
                'info' => __d('cronyx', '_START_ to _END_ of _TOTAL_ entries'),
                'infoEmpty' => __d('cronyx', 'No entries'),
                'infoFiltered' => __d('cronyx', '(filtered from _MAX_ entries)'),
                'zeroRecords' => __d('cronyx', 'No matching entries found'),
                'emptyTable' => __d('cronyx', 'No data available'),
                'paginate' => [
                    'first' => __d('cronyx', 'First'),
                    'previous' => __d('cronyx', 'Previous'),
                    'next' => __d('cronyx', 'Next'),
                    'last' => __d('cronyx', 'Last'),
                ],
            ],
            'upload' => [
                'dictDefaultMessage' => __d('cronyx', 'Drop files here or click to upload'),
                'dictFallbackMessage' => __d('cronyx', 'Your browser does not support drag and drop uploads.'),
                'dictFileTooBig' => __d('cronyx', 'The file is too big ({{filesize}} MB, at most {{maxFilesize}} MB).'),
                'dictInvalidFileType' => __d('cronyx', 'Files of this type are not allowed.'),
                'dictResponseError' => __d('cronyx', 'The upload failed (error {{statusCode}}).'),
                'dictCancelUpload' => __d('cronyx', 'Cancel upload'),
                'dictRemoveFile' => __d('cronyx', 'Remove'),
                'dictMaxFilesExceeded' => __d('cronyx', 'No more files can be added.'),
            ],
        ];
    }

    /**
     * A <style> block with the configured brand values as CSS variables.
     *
     * @return string
     */
    public function styleVariables(): string
    {
        $primary = $this->color($this->setting('colors.primary'), self::DEFAULT_PRIMARY);
        $vars = [
            '--cronyx-primary' => $primary,
            '--cronyx-primary-rgb' => implode(',', $this->rgb($primary)),
            '--cronyx-primary-hover' => $this->shade($primary, 0.12),
            '--cronyx-primary-active' => $this->shade($primary, 0.2),
            '--cronyx-link-light' => $this->color($this->setting('colors.linkLight'), '#1f56cf'),
            '--cronyx-link-dark' => $this->color($this->setting('colors.linkDark'), '#7aa7ff'),
            '--cronyx-radius' => $this->length($this->setting('radius'), '0.5rem'),
        ];
        if ($this->setting('font', 'inter') === 'system') {
            $vars['--cronyx-font'] = 'system-ui, -apple-system, "Segoe UI", Roboto, '
                . '"Helvetica Neue", Arial, sans-serif';
        }

        $css = '';
        foreach ($vars as $name => $value) {
            $css .= $name . ':' . $value . ';';
        }

        // The inline style needs 'unsafe-inline' or the request's style nonce
        // under a Content Security Policy; the meta element is for that case:
        // cronyx-mode.js sets the same variables through the CSSOM.
        $json = (string)json_encode($vars, JSON_UNESCAPED_SLASHES);

        return '<meta name="cronyx-vars" content="' . h($json) . '">'
            . '<style' . $this->nonce('cspStyleNonce') . '>:root{' . $css . '}</style>';
    }

    /**
     * Container classes for the current area. The width is capped at the
     * configured size (e.g. 1140px for `xl`) on every screen width.
     *
     * @return string
     */
    public function containerClass(): string
    {
        $size = $this->setting('container.' . $this->area(), 'xxl');
        if (!is_string($size) || !in_array($size, self::CONTAINERS, true)) {
            $size = 'xxl';
        }
        if ($size === 'fluid') {
            return 'container-fluid';
        }

        return 'container-fluid cronyx-container-' . $size;
    }

    /**
     * The signed-in user for the admin header, or null.
     *
     * Reads the `cronyxUser` view variable first (an array with name, email,
     * role and optionally avatar, the URL of a picture), then the request's
     * `identity` attribute as set by the Authentication plugin, using the
     * fields from `Cronyx.admin.user`.
     *
     * @return array{name: string, email: string|null, role: string|null, initials: string, avatar: string|null}|null
     */
    public function user(): ?array
    {
        $fields = (array)$this->setting('admin.user', []);
        $source = $this->getView()->get('cronyxUser');
        if ($source === null) {
            $source = $this->getView()->getRequest()->getAttribute('identity');
            if ($source === null) {
                return null;
            }
        }

        $name = $this->field($source, is_array($source) ? 'name' : ($fields['nameField'] ?? 'name'));
        $email = $this->field($source, is_array($source) ? 'email' : ($fields['emailField'] ?? 'email'));
        $role = $this->field($source, is_array($source) ? 'role' : ($fields['roleField'] ?? 'role'));
        $avatar = $this->field($source, is_array($source) ? 'avatar' : ($fields['avatarField'] ?? null));
        if ($name === null) {
            $name = $email ?? __d('cronyx', 'Account');
        }

        return [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'initials' => $this->initials($name),
            'avatar' => $avatar,
        ];
    }

    /**
     * Up to two upper-case initials of a name ("Max Mustermann" => "MM").
     *
     * @param string $name Name
     * @return string
     */
    public function initials(string $name): string
    {
        $words = preg_split('/[\s@._-]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $letters .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $letters !== '' ? $letters : '?';
    }

    /**
     * Read a string field from an array, an identity or an entity.
     *
     * @param mixed $source User data
     * @param mixed $field Field name
     * @return string|null
     */
    protected function field(mixed $source, mixed $field): ?string
    {
        if (!is_string($field) || $field === '') {
            return null;
        }
        $value = null;
        if (is_array($source) || $source instanceof ArrayAccess) {
            $value = $source[$field] ?? null;
        }
        if ($value === null && is_object($source) && method_exists($source, 'get')) {
            $value = $source->get($field);
        }

        return is_scalar($value) && (string)$value !== '' ? (string)$value : null;
    }

    /**
     * Two-letter language code for the `lang` attribute.
     *
     * @return string
     */
    public function language(): string
    {
        $locale = (string)I18n::getLocale();
        $lang = strtolower((string)preg_replace('/[_-].*$/', '', $locale));

        return $lang !== '' ? $lang : 'en';
    }

    /**
     * @return \Cronyx\View\ColorModeResolver
     */
    protected function resolver(): ColorModeResolver
    {
        return new ColorModeResolver((array)$this->setting('colorMode', []));
    }

    /**
     * Accept #rgb or #rrggbb, normalised to lower-case #rrggbb.
     *
     * @param mixed $value Configured value
     * @param string $fallback Used when the value is not a hex colour
     * @return string
     */
    protected function color(mixed $value, string $fallback): string
    {
        if (!is_string($value) || !preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value)) {
            return $fallback;
        }
        $hex = strtolower(substr($value, 1));
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return '#' . $hex;
    }

    /**
     * @param string $hex Normalised #rrggbb colour
     * @return array{int, int, int}
     */
    protected function rgb(string $hex): array
    {
        return [
            (int)hexdec(substr($hex, 1, 2)),
            (int)hexdec(substr($hex, 3, 2)),
            (int)hexdec(substr($hex, 5, 2)),
        ];
    }

    /**
     * Darken a colour by mixing it with black.
     *
     * @param string $hex Normalised #rrggbb colour
     * @param float $amount 0..1
     * @return string
     */
    protected function shade(string $hex, float $amount): string
    {
        $out = '#';
        foreach ($this->rgb($hex) as $channel) {
            $out .= sprintf('%02x', (int)round($channel * (1 - $amount)));
        }

        return $out;
    }

    /**
     * Accept a plain CSS length such as `0.5rem`, `8px` or `0`.
     *
     * @param mixed $value Configured value
     * @param string $fallback Used when the value is not a length
     * @return string
     */
    protected function length(mixed $value, string $fallback): string
    {
        if (is_string($value) && preg_match('/^(0|\d*\.?\d+(px|rem|em))$/', $value)) {
            return $value;
        }

        return $fallback;
    }
}
