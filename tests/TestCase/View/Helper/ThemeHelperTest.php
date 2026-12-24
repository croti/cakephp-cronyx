<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View\Helper;

use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\I18n\I18n;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Cronyx\CronyxPlugin;
use Cronyx\View\Helper\ThemeHelper;
use InvalidArgumentException;

class ThemeHelperTest extends TestCase
{
    protected View $view;

    protected ThemeHelper $Theme;

    protected string $locale;

    public function setUp(): void
    {
        parent::setUp();
        $this->locale = I18n::getLocale();
        Configure::delete('Cronyx');
        CronyxPlugin::loadConfig();
        $this->makeHelper(new ServerRequest());
    }

    public function tearDown(): void
    {
        Configure::delete('Cronyx');
        I18n::setLocale($this->locale);
        parent::tearDown();
    }

    protected function makeHelper(ServerRequest $request, string $layout = 'default'): void
    {
        $this->view = new View($request);
        $this->view->setLayout($layout);
        $this->Theme = new ThemeHelper($this->view);
    }

    public function testAreaFollowsLayout(): void
    {
        $this->assertSame('frontend', $this->Theme->area());

        $this->makeHelper(new ServerRequest(), 'admin');
        $this->assertSame('admin', $this->Theme->area());

        $this->makeHelper(new ServerRequest(), 'login');
        $this->assertSame('admin', $this->Theme->area());
    }

    public function testAreaKnowsTheLayoutsInPluginSyntax(): void
    {
        $this->makeHelper(new ServerRequest(), 'Cronyx.admin');
        $this->assertSame('admin', $this->Theme->area());

        $this->makeHelper(new ServerRequest(), 'Cronyx.login');
        $this->assertSame('admin', $this->Theme->area());

        $this->makeHelper(new ServerRequest(), 'Cronyx.default');
        $this->assertSame('frontend', $this->Theme->area());

        // Only Cronyx's own: another plugin's "admin" layout is not taken for it.
        $this->makeHelper(new ServerRequest(), 'Shop.admin');
        $this->assertSame('frontend', $this->Theme->area());
    }

    public function testAreaCanBeForcedByViewVar(): void
    {
        $this->view->set('cronyxArea', 'admin');
        $this->assertSame('admin', $this->Theme->area());

        $this->view->set('cronyxArea', 'nonsense');
        $this->assertSame('frontend', $this->Theme->area());
    }

    public function testHtmlAttributesForAdminAreDark(): void
    {
        $this->makeHelper(new ServerRequest(), 'admin');
        $attributes = $this->Theme->htmlAttributes();

        $this->assertStringContainsString('data-cronyx-area="admin"', $attributes);
        $this->assertStringContainsString('data-cronyx-mode="dark"', $attributes);
        $this->assertStringContainsString('data-bs-theme="dark"', $attributes);
        $this->assertStringContainsString('data-cronyx-cookie="cronyx-mode-admin"', $attributes);
    }

    public function testHtmlAttributesForAutoLeaveThemeToScript(): void
    {
        $attributes = $this->Theme->htmlAttributes();

        $this->assertStringContainsString('data-cronyx-mode="auto"', $attributes);
        $this->assertStringNotContainsString('data-bs-theme', $attributes);
    }

    public function testCookieChangesMode(): void
    {
        $this->makeHelper(new ServerRequest(['cookies' => ['cronyx-mode-admin' => 'light']]), 'admin');

        $this->assertSame('light', $this->Theme->colorMode());
        $this->assertStringContainsString('data-bs-theme="light"', $this->Theme->htmlAttributes());
    }

    public function testLanguage(): void
    {
        I18n::setLocale('de_DE');
        $this->assertSame('de', $this->Theme->language());

        I18n::setLocale('en-US');
        $this->assertSame('en', $this->Theme->language());
    }

    public function testStyleVariablesUseConfiguredPrimary(): void
    {
        Configure::write('Cronyx.colors.primary', '#7C5CFF');
        $css = $this->Theme->styleVariables();

        $this->assertStringContainsString('--cronyx-primary:#7c5cff;', $css);
        $this->assertStringContainsString('--cronyx-primary-rgb:124,92,255;', $css);
        $this->assertStringContainsString('--cronyx-primary-hover:#6d51e0;', $css);
    }

    public function testStyleVariablesExpandShortHex(): void
    {
        Configure::write('Cronyx.colors.primary', '#0af');

        $this->assertStringContainsString('--cronyx-primary:#00aaff;', $this->Theme->styleVariables());
    }

    public function testStyleVariablesRejectInvalidValues(): void
    {
        Configure::write('Cronyx.colors.primary', 'red;}body{display:none');
        Configure::write('Cronyx.radius', '1rem;}*{');
        $css = $this->Theme->styleVariables();

        $this->assertStringContainsString('--cronyx-primary:#2f6fed;', $css);
        $this->assertStringContainsString('--cronyx-radius:0.5rem;', $css);
        $this->assertStringNotContainsString('display:none', $css);
    }

    public function testSystemFont(): void
    {
        $this->assertStringNotContainsString('--cronyx-font', $this->Theme->styleVariables());

        Configure::write('Cronyx.font', 'system');
        $this->assertStringContainsString('--cronyx-font:system-ui', $this->Theme->styleVariables());
    }

    public function testContainerClass(): void
    {
        $this->assertSame('container-fluid cronyx-container-xl', $this->Theme->containerClass());

        $this->makeHelper(new ServerRequest(), 'admin');
        $this->assertSame('container-fluid cronyx-container-xxl', $this->Theme->containerClass());

        Configure::write('Cronyx.container.admin', 'fluid');
        $this->assertSame('container-fluid', $this->Theme->containerClass());

        Configure::write('Cronyx.container.admin', 'huge');
        $this->assertSame('container-fluid cronyx-container-xxl', $this->Theme->containerClass());
    }

    public function testHeadContainsAssetsAndScript(): void
    {
        $head = $this->Theme->head();

        $this->assertStringContainsString('<meta name="color-scheme" content="light dark">', $head);
        $this->assertStringContainsString('<script src="/cronyx/js/cronyx-mode.js"></script>', $head);
        $this->assertStringContainsString('cronyx/vendor/bootstrap/bootstrap.min.css', $head);
        $this->assertStringContainsString('cronyx/vendor/bootstrap-icons/bootstrap-icons.min.css', $head);
        $this->assertStringContainsString('cronyx/css/cronyx.css', $head);
        $this->assertLessThan(
            strpos($head, 'cronyx-mode.js'),
            strpos($head, 'name="cronyx-vars"'),
            'The mode script reads the variables',
        );
    }

    public function testHeadWorksUnderAStrictContentSecurityPolicy(): void
    {
        $head = $this->Theme->head();
        // the only inline block is the style, which also goes by the CSSOM
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/', $head);
        $this->assertStringContainsString('<style>:root{', $head);
        preg_match('/<meta name="cronyx-vars" content="([^"]*)">/', $head, $match);
        $vars = json_decode(html_entity_decode($match[1]), true);
        $this->assertSame('#2f6fed', $vars['--cronyx-primary']);
        $this->assertSame('0.5rem', $vars['--cronyx-radius']);
    }

    public function testHeadUsesTheRequestNonces(): void
    {
        $request = (new ServerRequest())
            ->withAttribute('cspScriptNonce', 'scr"1')
            ->withAttribute('cspStyleNonce', 'sty"2');
        $this->makeHelper($request);
        $head = $this->Theme->head();

        $this->assertStringContainsString('<style nonce="sty&quot;2">:root{', $head);
        $this->assertMatchesRegularExpression('/<script src="\/cronyx\/js\/cronyx-mode\.js" nonce="scr&quot;1">/', $head);
    }

    public function testScripts(): void
    {
        $scripts = $this->Theme->scripts();

        $this->assertStringContainsString('cronyx/vendor/bootstrap/bootstrap.bundle.min.js', $scripts);
        $this->assertStringContainsString('cronyx/js/cronyx.js', $scripts);
    }

    /**
     * CakePHP's own handlers for required fields are blocked by a strict
     * policy: cronyx.js sets the message from the same attribute.
     */
    public function testScriptSetsTheRequiredFieldMessage(): void
    {
        $this->view->loadHelper('Form');
        $this->view->Form->create([
            'schema' => ['title' => ['type' => 'string']],
            'required' => ['title' => 'Bitte ausfüllen'],
        ]);
        $control = $this->view->Form->control('title');
        $script = (string)file_get_contents(dirname(__DIR__, 4) . '/webroot/js/cronyx.js');

        $this->assertStringContainsString('data-validity-message="Bitte ausfüllen"', $control);
        $this->assertStringContainsString("document.addEventListener('invalid'", $script);
        $this->assertStringContainsString("field.getAttribute('data-validity-message')", $script);
    }

    public function testUserIsNullWithoutData(): void
    {
        $this->assertNull($this->Theme->user());
    }

    public function testUserFromViewVar(): void
    {
        $this->view->set('cronyxUser', ['name' => 'Max Mustermann', 'email' => 'max@example.org', 'role' => 'Admin']);

        $this->assertSame([
            'name' => 'Max Mustermann',
            'email' => 'max@example.org',
            'role' => 'Admin',
            'initials' => 'MM',
            'avatar' => null,
        ], $this->Theme->user());
    }

    public function testUserAvatar(): void
    {
        $this->view->set('cronyxUser', ['name' => 'Max', 'avatar' => '/files/max.jpg']);
        $this->assertSame('/files/max.jpg', $this->Theme->user()['avatar'] ?? null);

        Configure::write('Cronyx.admin.user.avatarField', 'picture');
        $identity = new Entity(['name' => 'Erika', 'picture' => '/files/erika.png']);
        $this->makeHelper((new ServerRequest())->withAttribute('identity', $identity), 'admin');
        $this->assertSame('/files/erika.png', $this->Theme->user()['avatar'] ?? null);
    }

    public function testUserFromIdentityUsesConfiguredFields(): void
    {
        Configure::write('Cronyx.admin.user.nameField', 'full_name');
        $identity = new Entity(['full_name' => 'erika musterfrau', 'email' => 'erika@example.org']);
        $this->makeHelper((new ServerRequest())->withAttribute('identity', $identity), 'admin');

        $user = $this->Theme->user();
        $this->assertNotNull($user);
        $this->assertSame('erika musterfrau', $user['name']);
        $this->assertNull($user['role']);
        $this->assertSame('EM', $user['initials']);
    }

    public function testUserFallsBackToEmail(): void
    {
        $this->view->set('cronyxUser', ['email' => 'jo.doe@example.org']);

        $user = $this->Theme->user();
        $this->assertNotNull($user);
        $this->assertSame('jo.doe@example.org', $user['name']);
        $this->assertSame('JD', $user['initials']);
    }

    public function testInitials(): void
    {
        $this->assertSame('M', $this->Theme->initials('Max'));
        $this->assertSame('ÄÖ', $this->Theme->initials('  ärger öde  '));
        $this->assertSame('AB', $this->Theme->initials('Anna Berta Clara'));
        $this->assertSame('?', $this->Theme->initials('   '));
    }

    public function testAreaFollowsAdminPrefix(): void
    {
        $this->makeHelper((new ServerRequest())->withParam('prefix', 'Admin'), 'error');
        $this->assertSame('admin', $this->Theme->area());

        $this->makeHelper((new ServerRequest())->withParam('prefix', 'Api'), 'error');
        $this->assertSame('frontend', $this->Theme->area());

        Configure::write('Cronyx.adminPrefixes', ['Api']);
        $this->assertSame('admin', $this->Theme->area());
    }

    public function testBadge(): void
    {
        $this->assertSame(
            '<span class="badge bg-success-subtle text-success-emphasis">Live</span>',
            $this->Theme->badge('Live', 'success'),
        );
        $this->assertSame(
            '<span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill x">'
            . '<i class="bi bi-star me-1" aria-hidden="true"></i>&lt;b&gt;</span>',
            $this->Theme->badge('<b>', 'nonsense', ['pill' => true, 'icon' => 'star', 'class' => 'x']),
        );
    }

    public function testTone(): void
    {
        $this->assertSame('danger', $this->Theme->tone('danger'));
        $this->assertSame('primary', $this->Theme->tone('red'));
        $this->assertSame('info', $this->Theme->tone(null, 'info'));
    }

    public function testComponentRendersStatCard(): void
    {
        $theme = $this->view->loadHelper('Cronyx.Theme');
        $html = $theme->component('stat_card', [
            'label' => 'Orders', 'value' => '1,284', 'icon' => 'cart', 'tone' => 'success',
            'trend' => '-4 %', 'progress' => 140,
        ]);

        $this->assertStringContainsString('cronyx-stat-value">1,284<', $html);
        $this->assertStringContainsString('bi-cart', $html);
        $this->assertStringContainsString('bi-arrow-down-right', $html);
        $this->assertStringContainsString('text-danger', $html);
        $this->assertStringContainsString('width: 100%', $html);
    }

    public function testComponentIgnoresViewVariables(): void
    {
        $theme = $this->view->loadHelper('Cronyx.Theme');
        $this->view->set(['subtitle' => 'LEAKED', 'url' => '/leaked']);

        $card = $theme->component('card', ['title' => 'Box', 'body' => '<p>x</p>']);
        $this->assertStringNotContainsString('LEAKED', $card);
        $this->assertStringContainsString('<div class="card-body"><p>x</p></div>', $card);

        $stat = $theme->component('stat_card', ['label' => 'A', 'value' => 1]);
        $this->assertStringNotContainsString('leaked', $stat);
    }

    public function testComponentEscapesText(): void
    {
        $theme = $this->view->loadHelper('Cronyx.Theme');
        $html = $theme->component('empty_state', [
            'title' => '<script>',
            'action' => ['label' => 'New', 'url' => '/posts/add'],
        ]);

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('href="/posts/add"', $html);
        $this->assertStringContainsString('bi-inbox', $html);
    }

    public function testUnknownComponent(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->Theme->component('nope');
    }
}
