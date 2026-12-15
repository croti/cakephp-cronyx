<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View;

use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Cronyx\View\CronyxViewTrait;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * App copies in templates/plugin/Cronyx/ come before the theme.
 */
class CronyxViewTraitTest extends TestCase
{
    protected string $app;

    public function setUp(): void
    {
        parent::setUp();
        $this->app = TMP . 'override-app' . DS . 'templates' . DS;
        $this->write('plugin/Cronyx/element/common/brand.php', 'APP BRAND');
        $this->write('plugin/Cronyx/layout/default.php', 'APP LAYOUT <?= $this->fetch(\'content\') ?>');
        $this->write('Pages/home.php', 'HOME');
        Configure::write('App.paths.templates', [$this->app]);
    }

    public function tearDown(): void
    {
        Configure::write('App.paths.templates', [ROOT . DS . 'templates' . DS]);
        $this->remove(TMP . 'override-app');
        parent::tearDown();
    }

    protected function write(string $file, string $content): void
    {
        $path = $this->app . str_replace('/', DS, $file);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $content);
    }

    protected function remove(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            /** @var \SplFileInfo $item */
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($dir);
    }

    protected function view(bool $withTrait): View
    {
        $view = $withTrait
            ? new class (new ServerRequest()) extends View {
                use CronyxViewTrait;
            }
            : new View(new ServerRequest());
        $view->setTheme('Cronyx');
        $view->loadHelper('Cronyx.Theme');

        return $view;
    }

    public function testThemeWinsWithoutTheTrait(): void
    {
        $html = $this->view(false)->element('Cronyx.common/brand');

        $this->assertStringNotContainsString('APP BRAND', $html);
    }

    public function testAppCopyOfAnElementWins(): void
    {
        $this->assertSame('APP BRAND', $this->view(true)->element('Cronyx.common/brand'));
    }

    public function testAppCopyOfALayoutWins(): void
    {
        $view = $this->view(true);
        $view->setTemplatePath('Pages');
        $view->setLayout('default');

        $this->assertSame('APP LAYOUT HOME', $view->render('home'));
    }

    public function testOtherThemeFilesStillComeFromTheTheme(): void
    {
        $html = $this->view(true)->element('Cronyx.components/empty_state', ['title' => 'Leer']);

        $this->assertStringContainsString('Leer', $html);
    }
}
