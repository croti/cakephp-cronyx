<?php
declare(strict_types=1);

namespace Cronyx\View;

use Cake\Core\App;
use Cake\Utility\Inflector;

/**
 * Lets the app override the theme's templates.
 *
 * CakePHP looks into a theme before the app, so a copy of a theme file in the
 * app would never be used. With this trait in `AppView` the app's
 * `templates/plugin/Cronyx/` folder comes first:
 *
 *     templates/plugin/Cronyx/layout/default.php
 *     templates/plugin/Cronyx/element/frontend/footer.php
 *
 * `bin/cake cronyx copy <file>` puts a theme file there to edit it.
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
            $dir = $templatePath . 'plugin' . DIRECTORY_SEPARATOR . $theme . DIRECTORY_SEPARATOR;
            if ($plugin !== null && $plugin !== $theme) {
                $dir .= 'plugin' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $plugin)
                    . DIRECTORY_SEPARATOR;
            }
            $overrides[] = $dir;
        }

        return array_values(array_unique(array_merge($overrides, $paths)));
    }
}
