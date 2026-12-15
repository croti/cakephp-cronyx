<?php
declare(strict_types=1);

namespace Cronyx\View;

use Cake\Core\App;
use Cake\Utility\Inflector;

/**
 * Lets the app override the theme's templates.
 *
 * CakePHP looks into a theme before the app, so a copy of a theme file in the
 * app would never be used. With this trait in `AppView` the app's own
 * `templates/` folder comes first, so a file there with the same path as one
 * of the theme replaces it:
 *
 *     templates/layout/default.php
 *     templates/element/frontend/footer.php
 *
 * `bin/cake cronyx copy <file>` puts a theme file there to edit it. Templates
 * of other plugins are looked up in `templates/plugin/<Plugin>/` first.
 */
trait CronyxViewTrait
{
    /**
     * Template paths, with the app's overrides of the theme first.
     *
     * @param string|null $plugin Plugin of the template, if any
     * @param bool $cached Use the cached paths
     * @return array<string>
     */
    protected function _paths(?string $plugin = null, bool $cached = true): array
    {
        $paths = parent::_paths($plugin, $cached);
        if (!$this->theme) {
            return $paths;
        }

        $theme = Inflector::camelize($this->theme);
        $overrides = [];
        foreach (App::path('templates') as $templatePath) {
            if ($plugin === null || $plugin === $theme) {
                $overrides[] = $templatePath;
            } else {
                $overrides[] = $templatePath . 'plugin' . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $plugin) . DIRECTORY_SEPARATOR;
            }
        }

        return array_values(array_unique(array_merge($overrides, $paths)));
    }
}
