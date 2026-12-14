<?php
declare(strict_types=1);

namespace Cronyx\View\Helper;

use Cake\Core\Configure;
use Cake\Routing\Router;
use Cake\View\Helper;

/**
 * Turns menu definitions into normalised items with an active flag.
 *
 * Menus live in `Cronyx.menus.<name>`. Each item is an array:
 *
 *     [
 *         'label' => 'Blog',                // required
 *         'url' => ['controller' => 'Articles', 'action' => 'index'], // or '/blog', or 'https://…'
 *         'icon' => 'journal-text',         // Bootstrap Icons name, optional
 *         'description' => 'All articles',  // shown in rich dropdowns, optional
 *         'badge' => 5,                     // optional counter
 *         'badgeVariant' => 'warning',      // primary|success|warning|danger|info|secondary
 *         'tone' => 'success',              // colour of the icon tile in rich dropdowns
 *         'match' => 'prefix',              // 'prefix' (default) or 'exact'
 *         'active' => null,                 // true/false forces the state
 *         'target' => '_blank',             // optional link target
 *         'children' => [ … ],              // one level of sub items
 *     ]
 *
 * `['divider' => true]` inside children renders a separator.
 *
 * @extends \Cake\View\Helper<\Cake\View\View>
 */
class MenuHelper extends Helper
{
    protected const BADGE_VARIANTS = ['primary', 'secondary', 'success', 'warning', 'danger', 'info'];

    /**
     * Normalised items of a configured menu.
     *
     * @param string $menu Menu name, e.g. 'frontend' or 'admin'
     * @return list<array<string, mixed>>
     */
    public function items(string $menu): array
    {
        $items = Configure::read('Cronyx.menus.' . $menu, []);

        return $this->normalize(is_array($items) ? $items : []);
    }

    /**
     * Normalise a list of raw items (also usable for menus built in code).
     *
     * @param array<array-key, mixed> $items Raw items
     * @return list<array<string, mixed>>
     */
    public function normalize(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (!empty($item['divider'])) {
                $out[] = ['divider' => true];
                continue;
            }
            if (!isset($item['label']) || !is_scalar($item['label']) || (string)$item['label'] === '') {
                continue;
            }

            $children = isset($item['children']) && is_array($item['children'])
                ? $this->normalize($item['children'])
                : [];
            $url = $item['url'] ?? null;
            $href = $this->href($url);

            $active = $item['active'] ?? null;
            if (!is_bool($active)) {
                $active = $this->isCurrent($url, ($item['match'] ?? 'prefix') === 'exact');
                foreach ($children as $child) {
                    $active = $active || !empty($child['active']);
                }
            }

            $badge = $item['badge'] ?? null;
            $variant = $item['badgeVariant'] ?? 'primary';
            $tone = $item['tone'] ?? 'primary';

            $out[] = [
                'divider' => false,
                'label' => (string)$item['label'],
                'url' => $href,
                'icon' => isset($item['icon']) && is_string($item['icon']) ? $item['icon'] : null,
                'description' => isset($item['description']) && is_string($item['description'])
                    ? $item['description']
                    : null,
                'badge' => is_scalar($badge) && (string)$badge !== '' ? (string)$badge : null,
                'badgeVariant' => in_array($variant, self::BADGE_VARIANTS, true) ? $variant : 'primary',
                'tone' => in_array($tone, self::BADGE_VARIANTS, true) ? $tone : 'primary',
                'target' => isset($item['target']) && is_string($item['target']) ? $item['target'] : null,
                'active' => $active,
                'children' => $children,
            ];
        }

        return $out;
    }

    /**
     * Whether the given URL points to the current page.
     *
     * @param array<string, mixed>|string|null $url Item URL
     * @param bool $exact Only an identical path counts (else sub paths count too)
     * @return bool
     */
    public function isCurrent(array|string|null $url, bool $exact = false): bool
    {
        $path = $this->path($url);
        if ($path === null) {
            return false;
        }
        $current = $this->normalizePath($this->getView()->getRequest()->getPath());

        if ($exact || $path === '/') {
            return $current === $path;
        }

        return $current === $path || str_starts_with($current, $path . '/');
    }

    /**
     * Href for a link, or null for items without a URL.
     *
     * @param mixed $url Item URL
     * @return string|null
     */
    protected function href(mixed $url): ?string
    {
        if (is_string($url) && $url !== '') {
            return $this->isExternal($url) || str_starts_with($url, '#') ? $url : Router::url($url);
        }
        if (is_array($url)) {
            return Router::url($url);
        }

        return null;
    }

    /**
     * App-relative path of an internal URL (without base and query), or null.
     *
     * @param mixed $url Item URL
     * @return string|null
     */
    protected function path(mixed $url): ?string
    {
        if (is_array($url)) {
            $url = Router::url($url);
            $base = (string)$this->getView()->getRequest()->getAttribute('base');
            if ($base !== '' && str_starts_with($url, $base)) {
                $url = substr($url, strlen($base));
            }
        }
        if (!is_string($url) || $url === '' || $this->isExternal($url) || str_starts_with($url, '#')) {
            return null;
        }

        return $this->normalizePath((string)strtok($url, '?#'));
    }

    /**
     * @param string $path Path
     * @return string
     */
    protected function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');

        return strtolower($path);
    }

    /**
     * @param string $url URL
     * @return bool
     */
    protected function isExternal(string $url): bool
    {
        return (bool)preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $url);
    }
}
