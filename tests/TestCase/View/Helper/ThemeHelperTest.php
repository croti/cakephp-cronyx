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
        $this->assertStringContainsString('prefers-color-scheme: dark', $head);
        $this->assertStringContainsString('cronyx/vendor/bootstrap/bootstrap.min.css', $head);
        $this->assertStringContainsString('cronyx/vendor/bootstrap-icons/bootstrap-icons.min.css', $head);
        $this->assertStringContainsString('cronyx/css/cronyx.css', $head);
    }

    public function testScripts(): void
    {
        $scripts = $this->Theme->scripts();

        $this->assertStringContainsString('cronyx/vendor/bootstrap/bootstrap.bundle.min.js', $scripts);
        $this->assertStringContainsString('cronyx/js/cronyx.js', $scripts);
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
        ], $this->Theme->user());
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
}
