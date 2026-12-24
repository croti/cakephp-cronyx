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

    public function testUnsafeUrlsBecomeNoLink(): void
    {
        $items = $this->helper('/')->normalize([
            ['label' => 'A', 'url' => 'javascript:alert(1)'],
            ['label' => 'B', 'url' => "java\tscript:alert(1)"],
            ['label' => 'C', 'url' => 'data:text/html,x'],
            ['label' => 'D', 'href' => "\x01javascript:alert(1)"],
            ['label' => 'E', 'url' => '/\\evil.example/x'],
            ['label' => 'F', 'url' => 'mailto:info@example.org'],
            ['label' => 'G', 'url' => 'tel:+491234'],
            ['label' => 'H', 'url' => '/pages/about'],
        ]);

        $this->assertSame(
            [null, null, null, null, null, 'mailto:info@example.org', 'tel:+491234', '/pages/about'],
            array_column($items, 'url'),
        );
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
        $this->assertTrue($items[0]['children'][1]['divider']);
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

    public function testMenuProvider(): void
    {
        Configure::write('Cronyx.menus.frontend', [['label' => 'From config', 'url' => '/']]);
        Configure::write('Cronyx.menuProvider', function (string $menu, View $view): ?array {
            return $menu === 'frontend'
                ? [['label' => 'From provider', 'href' => '/app/blog', 'active' => true]]
                : null;
        });
        $helper = $this->helper('/blog', '/app');

        $items = $helper->items('frontend');
        $this->assertSame(['From provider'], array_column($items, 'label'));
        $this->assertSame('/app/blog', $items[0]['url'], 'A ready href is used as is');
        $this->assertTrue($items[0]['active']);

        Configure::write('Cronyx.menus.admin', [['label' => 'Admin config', 'url' => '/x']]);
        $this->assertSame(['Admin config'], array_column($helper->items('admin'), 'label'), 'null falls back to config');
    }

    public function testReadyHrefWithBaseCanBeCurrent(): void
    {
        $helper = $this->helper('/blog', '/app');

        $this->assertTrue($helper->isCurrent('/app/blog'));
        $this->assertTrue($helper->isCurrent('/blog'));
        $this->assertFalse($helper->isCurrent('/application'));
    }

    public function testHeadersAndDeepChildren(): void
    {
        $items = $this->helper('/a/b/c')->normalize([
            ['label' => 'Group', 'children' => [
                ['label' => 'Section'],
                ['label' => 'Level 1', 'url' => '/a', 'children' => [
                    ['label' => 'Level 2', 'url' => '/a/b', 'children' => [
                        ['label' => 'Level 3', 'url' => '/a/b/c'],
                    ]],
                ]],
            ]],
        ]);

        $group = $items[0];
        $this->assertFalse($group['header'], 'Items with children are no headings');
        $this->assertTrue($group['children'][0]['header']);
        $this->assertNull($group['children'][0]['url']);
        $this->assertSame('Level 3', $group['children'][1]['children'][0]['children'][0]['label']);
        $this->assertTrue($group['active']);
    }

    public function testMegaOptions(): void
    {
        $items = $this->helper('/x')->normalize([
            ['label' => 'Shop', 'mega' => true, 'columns' => '3', 'megaWidth' => 'full', 'children' => [['label' => 'A', 'url' => '/a']]],
            ['label' => 'Empty', 'mega' => true, 'columns' => 9, 'megaWidth' => 'huge'],
            ['label' => 'Plain', 'url' => '/p'],
        ]);

        $this->assertTrue($items[0]['mega']);
        $this->assertSame(3, $items[0]['columns']);
        $this->assertSame('full', $items[0]['megaWidth']);
        $this->assertFalse($items[1]['mega'], 'A mega menu needs children');
        $this->assertNull($items[1]['columns']);
        $this->assertNull($items[1]['megaWidth']);
        $this->assertFalse($items[2]['mega']);
        $this->assertFalse($items[2]['teaser']);
        $this->assertNull($items[2]['image']);
    }

    public function testTeaserImage(): void
    {
        $items = $this->helper('/x')->normalize([
            ['label' => 'A', 'url' => '/a', 'teaser' => true, 'image' => ' https://cdn.example.org/a.jpg '],
            ['label' => 'B', 'url' => '/b', 'image' => '/img/b.jpg'],
            ['label' => 'C', 'url' => '/c', 'image' => 'javascript:alert(1)'],
            ['label' => 'D', 'url' => '/d', 'image' => 'data:image/png;base64,AAA'],
        ]);

        $this->assertTrue($items[0]['teaser']);
        $this->assertSame('https://cdn.example.org/a.jpg', $items[0]['image']);
        $this->assertSame('/img/b.jpg', $items[1]['image']);
        $this->assertNull($items[2]['image']);
        $this->assertNull($items[3]['image']);
    }
}
