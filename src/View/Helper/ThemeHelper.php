<?php
declare(strict_types=1);

namespace Cronyx\View\Helper;

use ArrayAccess;
use Cake\Core\Configure;
use Cake\I18n\I18n;
use Cake\View\Helper;
use Cronyx\View\ColorModeResolver;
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
        if (in_array($this->getView()->getLayout(), $adminLayouts, true)) {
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
        return implode("\n", [
            '<meta name="color-scheme" content="light dark">',
            $this->colorModeScript(),
            $this->css(),
            $this->styleVariables(),
        ]);
    }

    /**
     * Inline script that resolves 'auto' before the first paint.
     *
     * @return string
     */
    public function colorModeScript(): string
    {
        $js = "(function(){var d=document.documentElement,m=d.getAttribute('data-cronyx-mode');"
            . "if(m!=='light'&&m!=='dark'){m=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}"
            . "d.setAttribute('data-bs-theme',m);})();";

        return '<script>' . $js . '</script>';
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
        return (string)$this->Html->script([
            'Cronyx./vendor/bootstrap/bootstrap.bundle.min.js',
            'Cronyx.cronyx.js',
        ], ['once' => true]);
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

        return '<style>:root{' . $css . '}</style>';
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
     * role), then the request's `identity` attribute as set by the
     * Authentication plugin, using the fields from `Cronyx.admin.user`.
     *
     * @return array{name: string, email: string|null, role: string|null, initials: string}|null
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
        if ($name === null) {
            $name = $email ?? __d('cronyx', 'Account');
        }

        return [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'initials' => $this->initials($name),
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
