<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View;

use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\ServerRequest;
use Cake\I18n\I18n;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Cronyx\CronyxPlugin;
use Cronyx\View\Helper\ThemeHelper;
use InvalidArgumentException;

/**
 * Extensions loaded per page, their assets and the rich-text field.
 */
class ExtensionsTest extends TestCase
{
    protected View $view;

    protected ThemeHelper $Theme;

    public function setUp(): void
    {
        parent::setUp();
        Configure::delete('Cronyx');
        CronyxPlugin::loadConfig();
        I18n::setLocale('en_US');
        $this->view = new View(new ServerRequest());
        $this->Theme = new ThemeHelper($this->view);
    }

    public function tearDown(): void
    {
        Configure::delete('Cronyx');
        I18n::setLocale('en_US');
        parent::tearDown();
    }

    public function testNothingLoadedByDefault(): void
    {
        $this->assertSame([], $this->Theme->loaded());
        $this->assertSame('', $this->Theme->extensionCss());
        $this->assertSame('', $this->Theme->extensionScripts());
        $this->assertStringNotContainsString('cronyx-extensions', $this->Theme->head() . $this->Theme->scripts());
    }

    public function testLoadPrintsCssInHeadAndScriptsAtTheEnd(): void
    {
        $this->Theme->load('tomselect', 'flatpickr')->load('tomselect');

        $this->assertSame(['tomselect', 'flatpickr'], $this->Theme->loaded());
        $head = $this->Theme->head();
        $this->assertStringContainsString('vendor/tom-select/tom-select.bootstrap5.min.css', $head);
        $this->assertStringContainsString('vendor/flatpickr/flatpickr.min.css', $head);
        $this->assertStringContainsString('css/cronyx-extensions.css', $head);

        $scripts = $this->Theme->scripts();
        $this->assertStringNotContainsString('.css', $scripts, 'Stylesheets are printed once');
        $this->assertStringContainsString('vendor/tom-select/tom-select.complete.min.js', $scripts);
        $this->assertStringContainsString('vendor/flatpickr/l10n/de.js', $scripts);
        $this->assertLessThan(
            strpos($scripts, 'js/cronyx-extensions.js'),
            strpos($scripts, 'vendor/bootstrap/bootstrap.bundle.min.js'),
        );
        $this->assertLessThan(
            strpos($scripts, 'js/cronyx-extensions.js'),
            strpos($scripts, 'tom-select.complete.min.js'),
            'Libraries come before the starter script',
        );
        // A JSON data block, no inline script (Content Security Policy)
        $this->assertMatchesRegularExpression(
            '/<script type="application\/json" id="cronyx-config">\{"lang":"en"/',
            $scripts,
        );
        $this->assertStringNotContainsString('window.CronyxConfig', $scripts);
    }

    public function testLateLoadAddsCssAtTheEnd(): void
    {
        $this->Theme->head();
        $this->Theme->load('dropzone');

        $this->assertStringContainsString('vendor/dropzone/dropzone.css', $this->Theme->scripts());
    }

    public function testRequiresAndOwnExtensions(): void
    {
        Configure::write('Cronyx.extensions.maps', [
            'requires' => ['sweetalert2'],
            'css' => ['maps.css'],
            'js' => ['maps.js'],
        ]);

        $this->Theme->load('maps');

        $this->assertSame(['sweetalert2', 'maps'], $this->Theme->loaded());
        $scripts = $this->Theme->extensionScripts();
        $this->assertLessThan(strpos($scripts, 'maps.js'), strpos($scripts, 'sweetalert2.min.js'));
    }

    public function testUnknownExtension(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->Theme->load('nope');
    }

    public function testScriptSettingsAreSafeJson(): void
    {
        Configure::write('Cronyx.richtext.options', ['placeholder' => '</script><b>']);
        $this->Theme->load('quill');

        $scripts = $this->Theme->extensionScripts();
        $this->assertStringNotContainsString('</script><b>', $scripts);
        $this->assertStringContainsString(
            trim((string)json_encode('</script>', JSON_HEX_TAG), '"'),
            $scripts,
            'Escaped as in JSON with JSON_HEX_TAG',
        );
        $this->assertStringContainsString('"table":{"search":"Search:"', $scripts);
    }

    public function testReplaceAlertSetting(): void
    {
        $this->Theme->load('sweetalert2');
        $this->assertStringContainsString('"replaceAlert":false', $this->Theme->extensionScripts(), 'Off by default');

        Configure::write('Cronyx.sweetalert.replaceAlert', true);
        $Theme = new ThemeHelper($this->view);
        $Theme->load('sweetalert2');
        $this->assertStringContainsString('"replaceAlert":true', $Theme->extensionScripts());
    }

    public function testEmptyRichtextOptionsAreAnObject(): void
    {
        $this->Theme->load('quill');

        $this->assertStringContainsString('"options":{}', $this->Theme->extensionScripts());
    }

    public function testRichtextEditor(): void
    {
        $this->assertSame('quill', $this->Theme->richtextEditor());
        $this->assertSame('quill', $this->Theme->richtextEditor('tinymce'), 'TinyMCE needs its script');

        Configure::write('Cronyx.extensions.tinymce.js', ['/js/tinymce/tinymce.min.js']);
        $this->assertSame('tinymce', $this->Theme->richtextEditor('tinymce'));
        $this->assertSame('quill', $this->Theme->richtextEditor());

        Configure::write('Cronyx.richtext.editor', 'tinymce');
        $this->assertSame('tinymce', $this->Theme->richtextEditor());
        $this->assertSame('quill', $this->Theme->richtextEditor('quill'));
    }

    public function testRichtextField(): void
    {
        $this->view->loadHelper('Form');
        $this->Theme->beforeRender(new Event('View.beforeRender', $this->view), 'index.php');

        $html = $this->view->Form->control('body', ['type' => 'richtext', 'value' => '<p>Hi & bye</p>']);

        $this->assertStringContainsString('<textarea name="body"', $html);
        $this->assertStringContainsString('data-cronyx-richtext="quill"', $html);
        $this->assertStringContainsString('&lt;p&gt;Hi &amp; bye&lt;/p&gt;', $html);
        $this->assertStringNotContainsString('editor=', $html);
        /** @var \Cronyx\View\Helper\ThemeHelper $theme */
        $theme = $this->view->helpers()->get('Theme');
        $this->assertSame(['quill'], $theme->loaded(), 'The field loads its editor');
    }

    public function testRichtextFieldWithTinymce(): void
    {
        Configure::write('Cronyx.extensions.tinymce.js', ['/js/tinymce/tinymce.min.js']);
        $this->view->loadHelper('Form');
        $this->Theme->beforeRender(new Event('View.beforeRender', $this->view), 'index.php');

        $html = $this->view->Form->control('body', ['type' => 'richtext', 'editor' => 'tinymce']);

        $this->assertStringContainsString('data-cronyx-richtext="tinymce"', $html);
    }

    public function testCsrfTokenMeta(): void
    {
        $view = new View((new ServerRequest())->withAttribute('csrfToken', 'abc"def'));
        $theme = new ThemeHelper($view);

        $this->assertStringContainsString('<meta name="csrf-token" content="abc&quot;def">', $theme->head());
        $this->assertStringNotContainsString('csrf-token', $this->Theme->head());
    }
}
