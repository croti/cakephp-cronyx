<?php
declare(strict_types=1);

namespace Cronyx\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Core\Configure;
use Cake\Core\Plugin;
use Cronyx\Install\InstallTrait;
use RuntimeException;

/**
 * `bin/cake cronyx install`: brand name, primary colour and the routing
 * prefixes of the admin area (written to the app's config/cronyx.php),
 * then a check of what the app still needs (BootstrapUI, AppView, theme).
 * Safe to run again.
 */
class InstallCommand extends Command
{
    use InstallTrait;

    /**
     * @return string
     */
    public static function defaultName(): string
    {
        return 'cronyx install';
    }

    /**
     * @return string
     */
    public static function getDescription(): string
    {
        return 'Set up Cronyx: name, colour, admin prefixes, and check the app\'s setup.';
    }

    /**
     * @param \Cake\Console\ConsoleOptionParser $parser Parser
     * @return \Cake\Console\ConsoleOptionParser
     */
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription([
                static::getDescription(),
                '',
                'Asks for each setting; options answer the questions, --yes keeps the current values.',
                'The settings go to config/cronyx.php of your app; config/app.php still wins over them.',
            ])
            ->addOption('name', ['help' => 'Brand name next to the logo and in the page title'])
            ->addOption('color', ['help' => 'Primary colour, e.g. #2f6fed'])
            ->addOption('admin-prefixes', [
                'help' => 'Routing prefixes of the admin area, comma separated, e.g. Admin,Manage',
            ])
            ->addOption('yes', ['short' => 'y', 'boolean' => true, 'help' => 'Ask nothing: options or current values']);
    }

    /**
     * @param \Cake\Console\Arguments $args Arguments
     * @param \Cake\Console\ConsoleIo $io Console
     * @return int
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $io->out('<info>1. Settings</info>');
        try {
            $name = $this->askText($args, $io, 'name', 'Brand name', (string)Configure::read('Cronyx.name', 'Cronyx'));
            $color = $this->askText(
                $args,
                $io,
                'color',
                'Primary colour (#rrggbb)',
                (string)Configure::read('Cronyx.colors.primary', '#2f6fed'),
            );
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                throw new RuntimeException(sprintf('Not a colour: %s (e.g. #2f6fed)', $color));
            }
            $prefixes = $this->askText(
                $args,
                $io,
                'admin-prefixes',
                'Routing prefixes of the admin area, comma separated',
                implode(',', $this->suggestedPrefixes()),
            );
            $list = [];
            foreach (array_filter(array_map(fn($p) => trim($p, '/ '), explode(',', $prefixes))) as $prefix) {
                if (!preg_match('#^[A-Z][A-Za-z0-9]*(/[A-Z][A-Za-z0-9]*)*$#', $prefix)) {
                    throw new RuntimeException(sprintf('Not a routing prefix: %s (e.g. Admin)', $prefix));
                }
                $list[] = $prefix;
            }
            $this->saveSettings([
                'name' => $name,
                'colors' => ['primary' => strtolower($color)],
                'adminPrefixes' => array_values(array_unique($list)),
            ], $io);
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());

            return static::CODE_ERROR;
        }

        $io->out('<info>2. Check</info>');
        $todo = $this->check();
        if ($todo === []) {
            $io->out('BootstrapUI is loaded and AppView uses the Cronyx helpers.');
        }
        foreach ($todo as $line) {
            $io->warning($line);
        }
        $io->out('Templates of your own pages in the Cronyx style: bin/cake cronyx copy --help');
        $io->success('Cronyx is set up.' . ($todo !== [] ? ' Finish the steps above.' : ''));

        return static::CODE_SUCCESS;
    }

    /**
     * The configured admin prefixes plus those of the family plugins'
     * admin pages (Croute, Crowd, Crier), so their error pages look the same.
     *
     * @return list<string>
     */
    protected function suggestedPrefixes(): array
    {
        $prefixes = array_values(array_filter((array)Configure::read('Cronyx.adminPrefixes', []), 'is_string'));
        foreach (['Croute.editor.prefix', 'Crowd.manage.prefix', 'Crier.manage.prefix'] as $key) {
            [$plugin] = explode('.', $key);
            $prefix = Configure::read($key);
            if (
                Plugin::isLoaded($plugin) && is_string($prefix) && $prefix !== ''
                && !in_array($prefix, $prefixes, true)
            ) {
                $prefixes[] = $prefix;
            }
        }

        return $prefixes;
    }

    /**
     * What the app still has to do.
     *
     * @return list<string>
     */
    protected function check(): array
    {
        $todo = [];
        if (!Plugin::isLoaded('BootstrapUI')) {
            $todo[] = 'Load BootstrapUI: bin/cake plugin load BootstrapUI';
        }
        $view = defined('APP') ? APP . 'View' . DIRECTORY_SEPARATOR . 'AppView.php' : null;
        $source = $view !== null && is_file($view) ? (string)file_get_contents($view) : '';
        if (!str_contains($source, 'Cronyx.Theme')) {
            $todo[] = "Add the helpers in src/View/AppView.php, initialize():\n"
                . "    \$this->addHelper('Cronyx.Theme');\n"
                . "    \$this->addHelper('Cronyx.Menu');\n"
                . 'See the README, section Installation, for BootstrapUI\'s UIViewTrait.';
        }
        $controller = defined('APP') ? APP . 'Controller' . DIRECTORY_SEPARATOR . 'AppController.php' : null;
        $source = $controller !== null && is_file($controller) ? (string)file_get_contents($controller) : '';
        if (!str_contains($source, "setTheme('Cronyx')") && !str_contains($source, 'setTheme("Cronyx")')) {
            $todo[] = "Activate the theme, e.g. in AppController::beforeRender():\n"
                . "    \$this->viewBuilder()->setTheme('Cronyx');";
        }

        return $todo;
    }
}
