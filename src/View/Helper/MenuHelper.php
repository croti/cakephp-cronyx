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
 *         'children' => [ … ],              // sub items, any depth
 *         'mega' => true,                   // frontend navbar: mega menu panel
 *         'columns' => 3,                   // its columns (2–4, default: as found)
 *         'megaWidth' => 'full',            // full navbar width (default: as needed)
 *         'teaser' => true,                 // child of a mega menu: card beside the columns
 *         'image' => '/img/teaser.jpg',     // image of the teaser card (URL)
 *     ]
 *
 * `['divider' => true]` inside children renders a separator; an item
 * without URL and children (or with `'header' => true`) a heading.
 * Items may carry a ready `href` instead of `url` (used as is).
 *
 * Menus can also come from elsewhere, e.g. a navigation plugin:
 * `Cronyx.menuProvider` is a callable `fn (string $menu, View $view): ?array`
 * returning raw items, or null to use the configured menu.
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
        $provider = Configure::read('Cronyx.menuProvider');
        if (is_string($provider) && class_exists($provider)) {
            $provider = new $provider();
        }
        if (is_callable($provider)) {
            $provided = $provider($menu, $this->getView());
            if (is_array($provided)) {
                return $this->normalize($provided);
            }
        }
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
                $out[] = ['divider' => true, 'header' => false, 'children' => []];
                continue;
            }
            if (!isset($item['label']) || !is_scalar($item['label']) || (string)$item['label'] === '') {
                continue;
            }

            $children = isset($item['children']) && is_array($item['children'])
                ? $this->normalize($item['children'])
                : [];
            $url = $item['url'] ?? null;
            if (array_key_exists('href', $item)) {
                $href = is_string($item['href']) && $item['href'] !== '' && $this->isSafe($item['href'])
                    ? $item['href']
                    : null;
                $url = $href;
            } else {
                $href = $this->href($url);
            }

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

            $columns = $item['columns'] ?? null;
            $columns = is_numeric($columns) && (int)$columns >= 2 && (int)$columns <= 4 ? (int)$columns : null;

            $out[] = [
                'divider' => false,
                'header' => !empty($item['header']) || ($href === null && $children === []),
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
                'mega' => !empty($item['mega']) && $children !== [],
                'columns' => $columns,
                'megaWidth' => ($item['megaWidth'] ?? null) === 'full' ? 'full' : null,
                'teaser' => !empty($item['teaser']),
                'image' => $this->imageUrl($item['image'] ?? null),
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
            if (!$this->isSafe($url)) {
                return null;
            }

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
        $base = (string)$this->getView()->getRequest()->getAttribute('base');
        if (is_array($url)) {
            $url = Router::url($url);
            if ($base !== '' && str_starts_with($url, $base)) {
                $url = substr($url, strlen($base));
            }
        } elseif (is_string($url) && $base !== '' && ($url === $base || str_starts_with($url, $base . '/'))) {
            // A ready href that already contains the base path
            $url = substr($url, strlen($base));
        }
        if (!is_string($url) || $url === '' || $this->isExternal($url) || str_starts_with($url, '#')) {
            return null;
        }

        return $this->normalizePath((string)strtok($url, '?#'));
    }

    /**
     * An image address as given (a URL or path the page can load), or null
     * for anything empty or with a scheme other than http(s).
     *
     * @param mixed $image Configured image
     * @return string|null
     */
    protected function imageUrl(mixed $image): ?string
    {
        if (!is_string($image) || trim($image) === '') {
            return null;
        }
        $image = trim($image);
        if (preg_match('/^[a-z][a-z0-9+.\-]*:/i', $image) && !preg_match('#^https?://#i', $image)) {
            return null;
        }

        return $image;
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
        return (bool)preg_match('#^([a-z][a-z0-9+.-]*:|//|/\\\\)#i', $url);
    }

    /**
     * Whether a string URL may become a link: http(s), mailto, tel, paths
     * and anchors; no javascript:, data: and the like. Menus may come from a
     * database that editors fill.
     *
     * @param string $url URL
     * @return bool
     */
    protected function isSafe(string $url): bool
    {
        // Browsers drop tabs and line breaks anywhere and control characters
        // in front: "java<TAB>script:" is "javascript:".
        $url = (string)preg_replace('/[\x00-\x20\x7F]+/', '', $url);
        // "/\host" is "//host" to browsers: another site that looks like a path.
        if (str_starts_with($url, '/\\')) {
            return false;
        }
        if (preg_match('/^[a-z][a-z0-9+.\-]*:/i', $url)) {
            return (bool)preg_match('/^(https?|mailto|tel):/i', $url);
        }

        return true;
    }
}
