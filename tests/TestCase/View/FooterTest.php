<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View;

use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Cronyx\CronyxPlugin;

/**
 * The frontend footer.
 */
class FooterTest extends TestCase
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
     * @param array<string, mixed> $footer Footer settings
     * @return string
     */
    protected function render(array $footer = []): string
    {
        Configure::write('Cronyx', ['name' => 'Acme', 'footer' => $footer]);
        CronyxPlugin::loadConfig();
        $view = new View(new ServerRequest());
        $view->loadHelper('Cronyx.Theme');
        $view->loadHelper('Cronyx.Menu');

        return $view->element('Cronyx.frontend/footer');
    }

    public function testWithoutContentOnlyTheBottomBarIsShown(): void
    {
        $html = $this->render();

        $this->assertStringNotContainsString('cronyx-brand', $html);
        $this->assertStringContainsString('cronyx-footer-bottom', $html);
        $this->assertStringContainsString('Acme', $html);
    }

    public function testDescriptionShowsTheBrand(): void
    {
        $html = $this->render(['description' => 'Fresh <greens>']);

        $this->assertStringContainsString('cronyx-brand', $html);
        $this->assertStringContainsString('Fresh &lt;greens&gt;', $html);
    }

    public function testColumnsShowTheBrand(): void
    {
        $html = $this->render(['columns' => [['title' => 'Contact', 'lines' => ['Street 1']]]]);

        $this->assertStringContainsString('cronyx-brand', $html);
        $this->assertStringContainsString('Street 1', $html);
    }
}
