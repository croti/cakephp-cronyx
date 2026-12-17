<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View;

use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Cronyx\CronyxPlugin;

/**
 * The frontend navbar: dropdowns and mega menus.
 */
class NavbarTest extends TestCase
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
     * @param array<array<string, mixed>> $menu Frontend menu
     * @param string $url Current URL
     * @param array<string, mixed>|null $user Signed-in user (`cronyxUser`)
     * @param array<string, mixed> $config More Cronyx settings
     * @return string Rendered navbar, white space between tags removed
     */
    protected function render(array $menu, string $url = '/', ?array $user = null, array $config = []): string
    {
        Configure::write('Cronyx', ['name' => 'Acme', 'menus' => ['frontend' => $menu]] + $config);
        CronyxPlugin::loadConfig();
        $request = new ServerRequest(['url' => $url]);
        Router::setRequest($request);
        $view = new View($request);
        $view->loadHelper('Cronyx.Theme');
        $view->loadHelper('Cronyx.Menu');
        if ($user !== null) {
            $view->set('cronyxUser', $user);
        }

        return (string)preg_replace('/>\s+</', '><', $view->element('Cronyx.frontend/navbar'));
    }

    /**
     * @return array<array<string, mixed>>
     */
    protected function shop(array $extra = []): array
    {
        return [
            ['label' => 'Home', 'url' => '/'],
            $extra + ['label' => 'Shop', 'url' => '/shop', 'mega' => true, 'children' => [
                ['label' => 'Clothes', 'url' => '/clothes', 'children' => [
                    ['label' => 'Shirts', 'url' => '/clothes/shirts', 'icon' => 'tag', 'tone' => 'success', 'description' => 'All <shirts>'],
                    ['divider' => true],
                    ['label' => 'Shoes', 'url' => '/clothes/shoes'],
                ]],
                ['label' => 'Sale', 'url' => '/sale', 'badge' => '-20%', 'badgeVariant' => 'danger'],
                ['label' => 'Outlet', 'url' => '/outlet'],
                ['label' => 'Lonely heading'],
            ]],
        ];
    }

    public function testMegaMenu(): void
    {
        $html = $this->render($this->shop(), '/clothes/shirts');

        $this->assertStringContainsString('<li class="nav-item dropdown cronyx-mega-item position-static">', $html);
        $this->assertStringContainsString('data-bs-auto-close="outside"', $html);
        $this->assertStringContainsString('<div class="dropdown-menu cronyx-mega">', $html);
        $this->assertStringContainsString('cronyx-mega-overview active', $html, 'The top item links to itself');
        $this->assertStringContainsString('<div class="cronyx-mega-columns row row-cols-1 g-3 row-cols-md-2">', $html, 'Two columns found');
        $this->assertStringContainsString('<p class="cronyx-mega-heading"><a href="/clothes" class="active">Clothes</a></p>', $html);
        $this->assertStringContainsString(
            '<span class="cronyx-icon-tile cronyx-icon-tile-sm bg-success-subtle text-success-emphasis" aria-hidden="true"><i class="bi bi-tag"></i></span>',
            $html,
        );
        $this->assertStringContainsString('<span class="cronyx-rich-menu-description">All &lt;shirts&gt;</span>', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('Sale <span class="badge bg-danger-subtle text-danger-emphasis">-20%</span>', $html);
        $this->assertStringNotContainsString('Lonely heading', $html);
        $this->assertStringNotContainsString('dropdown-divider', $html);
    }

    public function testMegaMenuOptions(): void
    {
        $html = $this->render($this->shop(['columns' => 4, 'megaWidth' => 'full']));

        $this->assertStringContainsString('<li class="nav-item dropdown cronyx-mega-item position-static">', $html);
        $this->assertStringContainsString('<div class="dropdown-menu cronyx-mega cronyx-mega-full">', $html);
        $this->assertStringContainsString('row row-cols-1 g-3 row-cols-md-2 row-cols-lg-4', $html);
    }

    public function testMegaMenuTeaser(): void
    {
        $menu = $this->shop();
        $menu[1]['children'][] = [
            'label' => 'Summer', 'url' => '/summer', 'teaser' => true, 'image' => '/img/summer.jpg',
            'description' => 'New <colours>', 'badge' => 'new',
        ];
        $html = $this->render($menu, '/summer');

        $this->assertStringContainsString('<div class="dropdown-menu cronyx-mega cronyx-mega-has-teaser">', $html);
        $this->assertStringContainsString(
            '<aside class="cronyx-mega-teaser"><a class="dropdown-item cronyx-mega-teaser-card active" href="/summer" aria-current="page">'
            . '<img class="cronyx-mega-teaser-image" src="/img/summer.jpg" alt="" loading="lazy">'
            . '<span class="cronyx-mega-teaser-body"><span class="cronyx-mega-teaser-title">Summer'
            . ' <span class="badge bg-primary-subtle text-primary-emphasis">new</span></span>'
            . '<span class="cronyx-mega-teaser-text">New &lt;colours&gt;</span></span></a></aside>',
            $html,
        );
        $this->assertSame(1, substr_count($html, '>Summer'), 'The teaser is no column link');

        $menu[1]['children'][4]['image'] = 'javascript:alert(1)';
        $html = $this->render($menu);
        $this->assertStringNotContainsString('<img', $html, 'Other schemes are dropped');
        $this->assertStringContainsString('cronyx-mega-teaser-card', $html);
    }

    public function testPlainDropdownStays(): void
    {
        $html = $this->render($this->shop(['mega' => false]));

        $this->assertStringNotContainsString('cronyx-mega', $html);
        $this->assertStringContainsString('<ul class="dropdown-menu">', $html);
    }

    public function testUserMenuForSignedInUser(): void
    {
        $html = $this->render([['label' => 'Home', 'url' => '/']], '/', ['name' => 'Ann <A>', 'email' => 'ann@example.org', 'role' => 'Editor'], [
            'admin' => ['user' => [
                'links' => [['label' => 'Profile', 'url' => '/profile', 'icon' => 'person']],
                'logout' => '/logout',
            ]],
        ]);

        $this->assertStringContainsString('class="btn cronyx-user-btn"', $html);
        $this->assertStringContainsString('<span class="cronyx-user-text d-none d-xl-flex">', $html, 'Name beside the avatar from xl on');
        $this->assertStringContainsString('<span class="cronyx-user-name">Ann &lt;A&gt;</span>', $html);
        $this->assertStringContainsString('href="/profile"', $html);
        $this->assertMatchesRegularExpression('#<form[^>]+action="/logout"#', $html, 'Sign out is a POST');
    }

    public function testUserMenuInOffcanvasIsAList(): void
    {
        $html = $this->render([['label' => 'Home', 'url' => '/']], '/', ['name' => 'Ann', 'email' => 'ann@example.org', 'role' => 'Editor'], [
            'admin' => ['user' => [
                'links' => [['label' => 'Profile', 'url' => '/profile', 'icon' => 'person'], ['divider' => true]],
                'logout' => '/logout',
            ]],
        ]);

        // Dropdown only from lg on; below that a plain list in the offcanvas (the dropdown opened off screen).
        $this->assertStringContainsString('<div class="d-none d-lg-block">', $html);
        $this->assertStringContainsString('<div class="d-lg-none mt-4 pt-3 border-top">', $html);
        $inline = substr($html, (int)strpos($html, 'cronyx-user-inline'));
        $this->assertStringNotContainsString('dropdown', substr($inline, 0, (int)strpos($inline, '</ul>')));
        $this->assertStringContainsString('<strong class="text-truncate">Ann</strong>', $inline);
        $this->assertStringContainsString('ann@example.org', $inline);
        $this->assertMatchesRegularExpression('#<a class="nav-link d-flex align-items-center gap-2" href="/profile">#', $inline);
        $this->assertSame(2, preg_match_all('#<form[^>]+action="/logout"#', $html), 'Sign out in the dropdown and in the list');
        $this->assertMatchesRegularExpression('#class="nav-link d-flex align-items-center gap-2 text-danger-emphasis"#', $inline);
    }

    public function testNoUserMenuForGuests(): void
    {
        $html = $this->render([['label' => 'Home', 'url' => '/']], '/', null, [
            'navbar' => ['cta' => ['label' => 'Sign in', 'url' => '/login']],
        ]);

        $this->assertStringNotContainsString('cronyx-user-btn', $html);
        $this->assertStringContainsString('>Sign in</a>', $html);
    }

    public function testUserMenuCanBeHidden(): void
    {
        $html = $this->render([['label' => 'Home', 'url' => '/']], '/', ['name' => 'Ann'], ['navbar' => ['userMenu' => false]]);

        $this->assertStringNotContainsString('cronyx-user-btn', $html);
    }

    public function testAdminHeaderKeepsUserMenu(): void
    {
        Configure::write('Cronyx', ['name' => 'Acme']);
        CronyxPlugin::loadConfig();
        $request = new ServerRequest(['url' => '/admin']);
        Router::setRequest($request);
        $view = new View($request);
        $view->loadHelper('Cronyx.Theme');
        $view->loadHelper('Cronyx.Menu');
        $view->set('cronyxUser', ['name' => 'Ann']);

        $html = $view->element('Cronyx.admin/user_menu');

        $this->assertStringContainsString('<span class="cronyx-user-text d-none d-xxl-flex">', $html);
    }
}
