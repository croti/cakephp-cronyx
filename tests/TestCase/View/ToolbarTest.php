<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View;

use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Cronyx\CronyxPlugin;

/**
 * The admin toolbar and its sticky option.
 */
class ToolbarTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Configure::delete('Cronyx');
    }

    public function tearDown(): void
    {
        Configure::delete('Cronyx');
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $admin Admin settings
     * @param array<string, mixed> $vars View variables
     * @return string
     */
    protected function render(array $admin = [], array $vars = []): string
    {
        Configure::write('Cronyx', ['name' => 'Acme', 'admin' => $admin]);
        CronyxPlugin::loadConfig();
        $view = new View(new ServerRequest());
        $view->loadHelper('Cronyx.Theme');
        $view->set($vars);
        $view->assign('title', 'Posts');

        return $view->element('Cronyx.admin/toolbar');
    }

    public function testNotStickyByDefault(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('cronyx-toolbar', $html);
        $this->assertStringNotContainsString('cronyx-toolbar-sticky', $html);
        $this->assertStringNotContainsString('data-cronyx-sticky', $html);
    }

    public function testViewVariableMakesItSticky(): void
    {
        $html = $this->render([], ['cronyxToolbarSticky' => true]);

        $this->assertStringContainsString('cronyx-toolbar cronyx-toolbar-sticky', $html);
        $this->assertStringContainsString('data-cronyx-sticky', $html);
    }

    public function testSettingMakesItStickyAndViewVariableWins(): void
    {
        $this->assertStringContainsString('cronyx-toolbar-sticky', $this->render(['stickyToolbar' => true]));
        $this->assertStringNotContainsString(
            'cronyx-toolbar-sticky',
            $this->render(['stickyToolbar' => true], ['cronyxToolbarSticky' => false]),
        );
    }

    public function testEmptyToolbarRendersNothing(): void
    {
        Configure::write('Cronyx', ['admin' => ['stickyToolbar' => true]]);
        CronyxPlugin::loadConfig();
        $view = new View(new ServerRequest());
        $view->loadHelper('Cronyx.Theme');

        $this->assertSame('', trim($view->element('Cronyx.admin/toolbar')));
    }
}
