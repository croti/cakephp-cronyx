<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase;

use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use Cronyx\CronyxPlugin;

class CronyxPluginTest extends TestCase
{
    public function testLoadConfigWritesDefaults(): void
    {
        Configure::delete('Cronyx');
        CronyxPlugin::loadConfig();

        $this->assertSame('dark', Configure::read('Cronyx.colorMode.admin'));
        $this->assertSame('auto', Configure::read('Cronyx.colorMode.frontend'));
        $this->assertSame('#2f6fed', Configure::read('Cronyx.colors.primary'));
        $this->assertSame('xxl', Configure::read('Cronyx.container.admin'));
    }

    public function testAppValuesWinOverDefaults(): void
    {
        Configure::write('Cronyx', [
            'name' => 'Meine App',
            'colors' => ['primary' => '#7c5cff'],
            'colorMode' => ['frontend' => 'light'],
        ]);
        CronyxPlugin::loadConfig();

        $this->assertSame('Meine App', Configure::read('Cronyx.name'));
        $this->assertSame('#7c5cff', Configure::read('Cronyx.colors.primary'));
        // untouched siblings keep their defaults
        $this->assertSame('#7aa7ff', Configure::read('Cronyx.colors.linkDark'));
        $this->assertSame('light', Configure::read('Cronyx.colorMode.frontend'));
        $this->assertSame('dark', Configure::read('Cronyx.colorMode.admin'));
    }

    public function testListsAreReplacedNotMerged(): void
    {
        $merged = CronyxPlugin::merge(
            ['adminLayouts' => ['admin', 'login'], 'menus' => ['admin' => [['label' => 'A'], ['label' => 'B']]]],
            ['adminLayouts' => ['backend'], 'menus' => ['admin' => [['label' => 'C']]]],
        );

        $this->assertSame(['backend'], $merged['adminLayouts']);
        $this->assertSame([['label' => 'C']], $merged['menus']['admin']);
    }

    public function testCallableOverridesNull(): void
    {
        $callback = fn(): string => 'dark';
        $merged = CronyxPlugin::merge(['colorMode' => ['userPreference' => null]], ['colorMode' => ['userPreference' => $callback]]);

        $this->assertSame($callback, $merged['colorMode']['userPreference']);
    }

    public function tearDown(): void
    {
        Configure::delete('Cronyx');
        parent::tearDown();
    }
}
