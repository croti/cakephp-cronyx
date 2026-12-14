<?php
declare(strict_types=1);

namespace Cronyx\View;

use Cake\Http\ServerRequest;

/**
 * Decides which colour mode a page starts in.
 *
 * Order: the signed-in user's stored preference, then the visitor's cookie,
 * then the configured default for the area. Unknown values are skipped.
 */
class ColorModeResolver
{
    public const LIGHT = 'light';
    public const DARK = 'dark';
    public const AUTO = 'auto';

    public const MODES = [self::LIGHT, self::DARK, self::AUTO];

    /**
     * @param array<string, mixed> $config The `Cronyx.colorMode` configuration
     */
    public function __construct(protected array $config)
    {
    }

    /**
     * Resolve the mode for an area ('frontend' or 'admin').
     *
     * @param \Cake\Http\ServerRequest|null $request Current request
     * @param string $area Area name
     * @return string One of the MODES
     */
    public function resolve(?ServerRequest $request, string $area): string
    {
        if ($request !== null) {
            $callback = $this->config['userPreference'] ?? null;
            if (is_callable($callback)) {
                $mode = $callback($request, $area);
                if (is_string($mode) && $this->isValid($mode)) {
                    return $mode;
                }
            }

            $cookie = $request->getCookie($this->cookieName($area));
            if (is_string($cookie) && $this->isValid($cookie)) {
                return $cookie;
            }
        }

        $default = $this->config[$area] ?? self::AUTO;

        return is_string($default) && $this->isValid($default) ? $default : self::AUTO;
    }

    /**
     * Cookie name for an area, e.g. `cronyx-mode-admin`.
     *
     * @param string $area Area name
     * @return string
     */
    public function cookieName(string $area): string
    {
        $base = $this->config['cookie'] ?? 'cronyx-mode';

        return (is_string($base) && $base !== '' ? $base : 'cronyx-mode') . '-' . $area;
    }

    /**
     * @param string $mode Mode to check
     * @return bool
     */
    public function isValid(string $mode): bool
    {
        return in_array($mode, self::MODES, true);
    }
}
