<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\Command;

use Cake\Console\ConsoleIo;
use Cake\Console\TestSuite\StubConsoleInput;
use Cake\Console\TestSuite\StubConsoleOutput;
use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use Cronyx\Command\CopyCommand;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * bin/cake cronyx copy
 */
class CopyCommandTest extends TestCase
{
    protected string $app;

    protected StubConsoleOutput $out;

    protected StubConsoleOutput $err;

    public function setUp(): void
    {
        parent::setUp();
        $this->app = TMP . 'copy-app' . DS . 'templates' . DS;
        mkdir($this->app, 0777, true);
        Configure::write('App.paths.templates', [$this->app]);
    }

    public function tearDown(): void
    {
        Configure::write('App.paths.templates', [ROOT . DS . 'templates' . DS]);
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(TMP . 'copy-app', FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            /** @var \SplFileInfo $item */
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir(TMP . 'copy-app');
        parent::tearDown();
    }

    /**
     * @param list<string> $args Arguments
     * @return int|null
     */
    protected function exec(array $args): ?int
    {
        $this->out = new StubConsoleOutput();
        $this->err = new StubConsoleOutput();
        $io = new ConsoleIo($this->out, $this->err, new StubConsoleInput([]));

        return (new CopyCommand())->run($args, $io);
    }

    protected function target(string $file): string
    {
        return $this->app . str_replace('/', DS, $file);
    }

    public function testListsTheTemplates(): void
    {
        $this->assertSame(0, $this->exec([]));
        $output = $this->out->output();
        $this->assertStringContainsString('element/frontend/footer', $output);
        $this->assertStringContainsString('layout/admin', $output);
        $this->assertStringNotContainsString('bake/', $output);
        $this->assertStringNotContainsString('(the app\'s file is used)', $output);
    }

    public function testMarksFilesTheAppHasAlready(): void
    {
        mkdir($this->app . 'layout');
        file_put_contents($this->app . 'layout' . DS . 'default.php', 'SKELETON');

        $this->exec([]);

        $this->assertStringContainsString("layout/default  (the app's file is used)", $this->out->output());
        $this->assertStringNotContainsString("layout/admin  (the app's file is used)", $this->out->output());
    }

    public function testCopiesAFile(): void
    {
        $this->assertSame(0, $this->exec(['element/frontend/footer']));
        $this->assertFileEquals(ROOT . DS . 'templates' . DS . 'element' . DS . 'frontend' . DS . 'footer.php', $this->target('element/frontend/footer.php'));
    }

    public function testCopiesAFolder(): void
    {
        $this->exec(['element/components']);

        $this->assertFileExists($this->target('element/components/card.php'));
        $this->assertFileExists($this->target('element/components/stat_card.php'));
        $this->assertFileDoesNotExist($this->target('element/admin/header.php'));
    }

    public function testCopiesEverything(): void
    {
        mkdir($this->app . 'layout');
        file_put_contents($this->app . 'layout' . DS . 'default.php', 'MINE');

        $this->assertSame(0, $this->exec(['all']));

        $this->assertFileExists($this->target('layout/admin.php'));
        $this->assertFileExists($this->target('element/frontend/footer.php'));
        $this->assertFileExists($this->target('Error/error400.php'));
        $this->assertFileDoesNotExist($this->target('bake/Template/index.twig'));
        $this->assertStringEqualsFile($this->target('layout/default.php'), 'MINE');
    }

    public function testNeverOverwritesFilesOfTheApp(): void
    {
        mkdir(dirname($this->target('layout/default.php')), 0777, true);
        file_put_contents($this->target('layout/default.php'), 'MINE');

        $this->exec(['layout/default']);
        $this->assertStringEqualsFile($this->target('layout/default.php'), 'MINE');
        $this->assertStringContainsString('Skipped', $this->out->output() . $this->err->output());

        $this->exec(['layout']);
        $this->assertStringEqualsFile($this->target('layout/default.php'), 'MINE');
        $this->assertFileExists($this->target('layout/admin.php'));
    }

    public function testUnknownTemplate(): void
    {
        $this->assertSame(1, $this->exec(['element/nothing']));
        $this->assertStringContainsString('No template', $this->err->output());
    }
}
