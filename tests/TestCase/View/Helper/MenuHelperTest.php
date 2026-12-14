<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View\Helper;

use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Cronyx\View\Helper\MenuHelper;

class MenuHelperTest extends TestCase
{
    public function tearDown(): void
    {
        Configure::delete('Cronyx');
        Router::reload();
        parent::tearDown();
    }

    protected function helper(string $path, string $base = ''): MenuHelper
    {
        $request = new ServerRequest(['url' => $path, 'base' => $base, 'webroot' => $base . '/']);
        Router::setRequest($request);

        return new MenuHelper(new View($request));
    }

    public function testItemsReadConfiguredMenu(): void
    {
        Configure::write('Cronyx.menus.frontend', [
            ['label' => 'Start', 'url' => '/'],
            ['label' => 'Blog', 'url' => '/blog', 'icon' => 'journal'],
        ]);
        $items = $this->helper('/blog')->items('frontend');

        $this->assertCount(2, $items);
        $this->assertSame('Blog', $items[1]['label']);
        $this->assertSame('/blog', $items[1]['url']);
        $this->assertSame('journal', $items[1]['icon']);
        $this->assertFalse($items[0]['active']);
        $this->assertTrue($items[1]['active']);
    }

    public function testUnknownMenuIsEmpty(): void
    {
        $this->assertSame([], $this->helper('/')->items('missing'));
    }

    public function testRootIsOnlyActiveOnRoot(): void
    {
        $this->assertTrue($this->helper('/')->isCurrent('/'));
        $this->assertFalse($this->helper('/blog')->isCurrent('/'));
    }

    public function testPrefixMatchesSubPages(): void
    {
        $menu = $this->helper('/blog/my-post');

        $this->assertTrue($menu->isCurrent('/blog'));
        $this->assertTrue($menu->isCurrent('/blog/'));
        $this->assertFalse($menu->isCurrent('/blo'));
        $this->assertFalse($menu->isCurrent('/blog', true));
    }

    public function testQueryAndFragmentAreIgnoredForMatching(): void
    {
        $menu = $this->helper('/pages/about');

        $this->assertTrue($menu->isCurrent('/pages/about?x=1'));
        $this->assertTrue($menu->isCurrent('/pages/about#kontakt'));
    }

    public function testExternalAndAnchorLinksAreNeverActive(): void
    {
        $menu = $this->helper('/');

        $this->assertFalse($menu->isCurrent('https://book.cakephp.org/5/'));
        $this->assertFalse($menu->isCurrent('mailto:info@example.org'));
        $this->assertFalse($menu->isCurrent('#top'));
        $this->assertFalse($menu->isCurrent(null));
    }

    public function testHrefRespectsBase(): void
    {
        $items = $this->helper('/pages/about', '/CakeTheme')->normalize([
            ['label' => 'About', 'url' => '/pages/about'],
            ['label' => 'Docs', 'url' => 'https://book.cakephp.org/5/'],
        ]);

        $this->assertSame('/CakeTheme/pages/about', $items[0]['url']);
        $this->assertTrue($items[0]['active']);
        $this->assertSame('https://book.cakephp.org/5/', $items[1]['url']);
    }

    public function testParentIsActiveWhenChildIs(): void
    {
        $items = $this->helper('/pages/cronyx')->normalize([
            ['label' => 'Theme', 'children' => [
                ['label' => 'Fundament', 'url' => '/pages/cronyx'],
                ['divider' => true],
                ['label' => 'Docs', 'url' => 'https://book.cakephp.org/5/'],
            ]],
        ]);

        $this->assertTrue($items[0]['active']);
        $this->assertNull($items[0]['url']);
        $this->assertCount(3, $items[0]['children']);
        $this->assertTrue($items[0]['children'][0]['active']);
        $this->assertSame(['divider' => true], $items[0]['children'][1]);
    }

    public function testActiveCanBeForced(): void
    {
        $items = $this->helper('/pages/cronyx')->normalize([
            ['label' => 'Fundament', 'url' => '/pages/cronyx', 'active' => false],
            ['label' => 'Other', 'url' => '/other', 'active' => true],
        ]);

        $this->assertFalse($items[0]['active']);
        $this->assertTrue($items[1]['active']);
    }

    public function testInvalidItemsAreSkippedAndBadgesNormalised(): void
    {
        $items = $this->helper('/')->normalize([
            'not an array',
            ['url' => '/no-label'],
            ['label' => ''],
            ['label' => 'Orders', 'url' => '/orders', 'badge' => 5, 'badgeVariant' => 'neon'],
            ['label' => 'Plain', 'url' => '/plain', 'badge' => ''],
        ]);

        $this->assertCount(2, $items);
        $this->assertSame('5', $items[0]['badge']);
        $this->assertSame('primary', $items[0]['badgeVariant']);
        $this->assertNull($items[1]['badge']);
    }

    public function testAnchorsAndTones(): void
    {
        $items = $this->helper('/', '/CakeTheme')->normalize([
            ['label' => 'Soon', 'url' => '#', 'tone' => 'success'],
            ['label' => 'Other', 'url' => '#x', 'tone' => 'neon'],
        ]);

        $this->assertSame('#', $items[0]['url']);
        $this->assertFalse($items[0]['active']);
        $this->assertSame('success', $items[0]['tone']);
        $this->assertSame('primary', $items[1]['tone']);
    }
}
