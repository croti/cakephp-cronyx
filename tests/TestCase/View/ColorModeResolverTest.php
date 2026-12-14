<?php
declare(strict_types=1);

namespace Cronyx\Test\TestCase\View;

use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Cronyx\View\ColorModeResolver;

class ColorModeResolverTest extends TestCase
{
    /**
     * @param array<string, mixed> $config Overrides
     * @return \Cronyx\View\ColorModeResolver
     */
    protected function resolver(array $config = []): ColorModeResolver
    {
        return new ColorModeResolver($config + [
            'frontend' => 'auto',
            'admin' => 'dark',
            'cookie' => 'cronyx-mode',
            'userPreference' => null,
        ]);
    }

    public function testDefaultsPerArea(): void
    {
        $request = new ServerRequest();

        $this->assertSame('auto', $this->resolver()->resolve($request, 'frontend'));
        $this->assertSame('dark', $this->resolver()->resolve($request, 'admin'));
    }

    public function testWithoutRequestUsesDefault(): void
    {
        $this->assertSame('dark', $this->resolver()->resolve(null, 'admin'));
    }

    public function testCookieOverridesDefault(): void
    {
        $request = new ServerRequest(['cookies' => ['cronyx-mode-admin' => 'light']]);

        $this->assertSame('light', $this->resolver()->resolve($request, 'admin'));
    }

    public function testCookieIsPerArea(): void
    {
        $request = new ServerRequest(['cookies' => ['cronyx-mode-admin' => 'light']]);

        $this->assertSame('auto', $this->resolver()->resolve($request, 'frontend'));
    }

    public function testInvalidCookieIsIgnored(): void
    {
        $request = new ServerRequest(['cookies' => ['cronyx-mode-admin' => '"><script>']]);

        $this->assertSame('dark', $this->resolver()->resolve($request, 'admin'));
    }

    public function testUserPreferenceWinsOverCookie(): void
    {
        $request = new ServerRequest(['cookies' => ['cronyx-mode-admin' => 'light']]);
        $resolver = $this->resolver([
            'userPreference' => fn(ServerRequest $request, string $area): ?string => $area === 'admin' ? 'auto' : null,
        ]);

        $this->assertSame('auto', $resolver->resolve($request, 'admin'));
    }

    public function testUserPreferenceNullFallsThrough(): void
    {
        $request = new ServerRequest(['cookies' => ['cronyx-mode-admin' => 'light']]);
        $resolver = $this->resolver(['userPreference' => fn(): ?string => null]);

        $this->assertSame('light', $resolver->resolve($request, 'admin'));
    }

    public function testInvalidUserPreferenceIsIgnored(): void
    {
        $resolver = $this->resolver(['userPreference' => fn(): string => 'purple']);

        $this->assertSame('dark', $resolver->resolve(new ServerRequest(), 'admin'));
    }

    public function testInvalidDefaultFallsBackToAuto(): void
    {
        $resolver = $this->resolver(['admin' => 'neon']);

        $this->assertSame('auto', $resolver->resolve(new ServerRequest(), 'admin'));
    }

    public function testCookieName(): void
    {
        $this->assertSame('cronyx-mode-admin', $this->resolver()->cookieName('admin'));
        $this->assertSame('app-theme-frontend', $this->resolver(['cookie' => 'app-theme'])->cookieName('frontend'));
        $this->assertSame('cronyx-mode-admin', $this->resolver(['cookie' => ''])->cookieName('admin'));
    }
}
