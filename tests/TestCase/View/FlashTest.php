<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View;

use BootstrapUI\BootstrapUIPlugin;
use Cake\Core\Configure;
use Cake\Core\Plugin;
use Cake\Http\ServerRequest;
use Cake\Http\Session;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Cronyx\CronyxPlugin;
use Cronyx\View\Helper\ThemeHelper;

/**
 * Flash messages as Bootstrap alerts or handed to SweetAlert2.
 */
class FlashTest extends TestCase
{
    protected View $view;

    protected ThemeHelper $Theme;

    public function setUp(): void
    {
        parent::setUp();
        if (!Plugin::isLoaded('BootstrapUI')) {
            Plugin::getCollection()->add(new BootstrapUIPlugin());
        }
        Configure::delete('Cronyx');
    }

    public function tearDown(): void
    {
        Configure::delete('Cronyx');
        parent::tearDown();
    }

    /**
     * @param bool $sweetalert Cronyx.sweetalert.enabled
     * @param list<array<string, mixed>> $messages Flash messages in the session
     * @param bool $flash Cronyx.sweetalert.flash
     * @return void
     */
    protected function page(bool $sweetalert, array $messages, bool $flash = true): void
    {
        Configure::write('Cronyx.sweetalert.enabled', $sweetalert);
        Configure::write('Cronyx.sweetalert.flash', $flash);
        CronyxPlugin::loadConfig();
        $session = new Session();
        $session->write('Flash.flash', $messages);
        $this->view = new View(new ServerRequest(['session' => $session]));
        $this->view->loadHelper('Html', ['className' => 'BootstrapUI.Html']);
        $this->view->loadHelper('Flash', ['className' => 'BootstrapUI.Flash']);
        $this->Theme = new ThemeHelper($this->view);
    }

    /**
     * @param string $element Flash element
     * @param string $message Message
     * @param array<string, mixed> $params Params
     * @return array<string, mixed>
     */
    protected function message(string $element, string $message, array $params = []): array
    {
        return ['message' => $message, 'key' => 'flash', 'element' => $element, 'params' => $params];
    }

    public function testAlertsByDefault(): void
    {
        $this->page(false, [$this->message('flash/success', 'Saved')]);

        $html = $this->Theme->flash();
        $this->assertStringContainsString('alert-success', $html);
        $this->assertStringNotContainsString('<noscript>', $html);
        $this->assertSame([], $this->Theme->loaded());
    }

    public function testSweetalertLeavesFlashAloneByDefault(): void
    {
        $this->page(true, [$this->message('flash/success', 'Saved')], false);

        $html = $this->Theme->flash();
        $this->assertStringContainsString('alert-success', $html);
        $this->assertStringNotContainsString('<noscript>', $html);
    }

    public function testSweetalertGetsTheMessages(): void
    {
        $this->page(true, [
            $this->message('flash/success', 'Saved <b>'),
            $this->message('flash/error', 'Failed'),
            $this->message('flash/warning', '<em>Careful</em>', ['escape' => false]),
            $this->message('flash/default', 'Note'),
        ]);

        $html = $this->Theme->flash();
        // printed as they are, hidden by the stylesheet once scripts run
        $this->assertStringStartsWith('<div class="cronyx-flash-fallback">', $html);
        $this->assertStringContainsString('alert-success', $html);
        $this->assertSame(['sweetalert2'], $this->Theme->loaded());

        $scripts = $this->Theme->extensionScripts();
        preg_match('/<script type="application\/json" id="cronyx-config">(.*?)<\/script>/', $scripts, $match);
        $config = json_decode($match[1], true);
        $this->assertSame([
            ['type' => 'success', 'message' => 'Saved <b>', 'html' => false],
            ['type' => 'error', 'message' => 'Failed', 'html' => false],
            ['type' => 'warning', 'message' => '<em>Careful</em>', 'html' => true],
            ['type' => 'info', 'message' => 'Note', 'html' => false],
        ], $config['flash']);
        $this->assertSame(['success', 'info'], $config['flashToast']);
        // the message text is not readable as markup inside the page
        $this->assertStringNotContainsString('Saved <b>', $scripts);
    }

    public function testSweetalertWithoutMessages(): void
    {
        $this->page(true, []);

        $this->assertSame('', $this->Theme->flash());
    }
}
