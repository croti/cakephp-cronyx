<?php
declare(strict_types=1);

namespace Cronyx;

use Cake\Core\BasePlugin;
use Cake\Core\PluginApplicationInterface;

/**
 * Cronyx theme plugin.
 *
 * Activate it in a controller with `$this->viewBuilder()->setTheme('Cronyx')`.
 * The theme ships layouts, elements and assets only: no routes, middleware,
 * console commands or services.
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
    protected bool $consoleEnabled = false;

    /**
     * @var bool
     */
    protected bool $servicesEnabled = false;

    /**
     * Load the theme configuration.
     *
     * @param \Cake\Core\PluginApplicationInterface $app The host application
     * @return void
     */
    public function bootstrap(PluginApplicationInterface $app): void
    {
        // Theme defaults (config/cronyx.php) are merged with app overrides in phase 2.
    }
}
