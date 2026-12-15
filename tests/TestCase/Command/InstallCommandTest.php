<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\Command;

use Cake\Console\ConsoleIo;
use Cake\Console\TestSuite\StubConsoleInput;
use Cake\Console\TestSuite\StubConsoleOutput;
use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use Cronyx\Command\InstallCommand;
use Cronyx\CronyxPlugin;
use Cronyx\Install\AppConfigFile;

/**
 * bin/cake cronyx install
 */
class InstallCommandTest extends TestCase
{
    protected string $dir;

    protected StubConsoleOutput $out;

    protected StubConsoleOutput $err;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = TMP . 'cronyx-install' . DS;
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0775, true);
        }
        $this->clean();
        AppConfigFile::$directory = $this->dir;
        AppConfigFile::$appDirectory = $this->dir;
    }

    public function tearDown(): void
    {
        AppConfigFile::$directory = null;
        AppConfigFile::$appDirectory = null;
        $this->clean();
        Configure::delete('Cronyx');
        CronyxPlugin::loadConfig();
        parent::tearDown();
    }

    protected function clean(): void
    {
        if (is_file($this->dir . 'cronyx.php')) {
            unlink($this->dir . 'cronyx.php');
        }
    }

    /**
     * @param list<string> $args Arguments
     * @param list<string> $answers Answers
     * @return int|null
     */
    protected function exec(array $args, array $answers = []): ?int
    {
        $this->out = new StubConsoleOutput();
        $this->err = new StubConsoleOutput();
        $io = new ConsoleIo($this->out, $this->err, new StubConsoleInput($answers));

        return (new InstallCommand())->run($args, $io);
    }

    public function testInstall(): void
    {
        $this->assertSame(0, $this->exec(['--yes', '--name', 'Shop', '--color', '#7C5CFF', '--admin-prefixes', 'Admin, Manage']));

        $this->assertSame('Shop', Configure::read('Cronyx.name'));
        $this->assertSame('#7c5cff', Configure::read('Cronyx.colors.primary'));
        $this->assertSame(['Admin', 'Manage'], Configure::read('Cronyx.adminPrefixes'));
        $this->assertStringContainsString('Cronyx is set up.', $this->out->output());
        // The test app has no AppView with the helpers: the command says what to add.
        $this->assertStringContainsString("addHelper('Cronyx.Theme')", $this->err->output());

        Configure::delete('Cronyx');
        CronyxPlugin::loadConfig();
        $this->assertSame('Shop', Configure::read('Cronyx.name'));
        $this->assertSame('#7c5cff', Configure::read('Cronyx.colors.primary'));
        $this->assertSame('#1f56cf', Configure::read('Cronyx.colors.linkLight'), 'the other colours stay');
    }

    public function testQuestionsAndInvalidColour(): void
    {
        $this->assertSame(0, $this->exec([], ['My App', '#112233', 'Admin']));
        $this->assertSame('My App', Configure::read('Cronyx.name'));
        $this->assertSame(['Admin'], Configure::read('Cronyx.adminPrefixes'));

        $this->assertSame(1, $this->exec(['--yes', '--color', 'blue']));
        $this->assertStringContainsString('Not a colour: blue', $this->err->output());
    }
}
