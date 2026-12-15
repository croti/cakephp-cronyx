<?php
declare(strict_types=1);

namespace Cronyx;

use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Core\PluginApplicationInterface;
use Cronyx\Install\AppConfigFile;

/**
 * Cronyx theme plugin.
 *
 * Activate it in a controller with `$this->viewBuilder()->setTheme('Cronyx')`.
 * The theme ships layouts, elements, helpers, assets and one console
 * command (`cronyx copy`); no routes, middleware or services.
 */
class CronyxPlugin extends BasePlugin
{
    /**
     * @var bool
     */
    protected bool $routesEnabled = false;

    /**
     * @var bool
     */
    protected bool $middlewareEnabled = false;

    /**
     * @var bool
     */
    protected bool $consoleEnabled = true;

    /**
     * @var bool
     */
    protected bool $servicesEnabled = false;

    /**
     * Merge the theme defaults with the app's `Cronyx` configuration.
     *
     * @param \Cake\Core\PluginApplicationInterface $app The host application
     * @return void
     */
    public function bootstrap(PluginApplicationInterface $app): void
    {
        static::loadConfig();
    }

    /**
     * Write the merged theme configuration to `Configure::read('Cronyx')`.
     *
     * Values the app already wrote win over the defaults. Lists such as
     * `adminLayouts` or a menu are replaced as a whole, not merged item by item.
     *
     * @return void
     */
    public static function loadConfig(): void
    {
        /** @var array<string, mixed> $defaults */
        $defaults = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'cronyx.php';
        /** @var array<string, mixed> $app */
        $app = (array)Configure::read('Cronyx', []);

        Configure::write('Cronyx', static::merge(static::merge($defaults, AppConfigFile::read()), $app));
    }

    /**
     * Merge associative arrays recursively; list arrays from `$overrides`
     * replace the default list entirely.
     *
     * @param array<array-key, mixed> $defaults Defaults
     * @param array<array-key, mixed> $overrides Overrides
     * @return array<array-key, mixed>
     */
    public static function merge(array $defaults, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (
                is_array($value)
                && isset($defaults[$key])
                && is_array($defaults[$key])
                && !array_is_list($value)
                && !array_is_list($defaults[$key])
            ) {
                $defaults[$key] = static::merge($defaults[$key], $value);
                continue;
            }
            $defaults[$key] = $value;
        }

        return $defaults;
    }
}
