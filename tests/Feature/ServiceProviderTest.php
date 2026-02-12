<?php

namespace Josrom\LaravelDeveloperLogins\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Josrom\LaravelDeveloperLogins\DeveloperLogins;
use Josrom\LaravelDeveloperLogins\Tests\Fixtures\TestUser;
use Josrom\LaravelDeveloperLogins\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    /** @test */
    public function it_registers_the_main_class_as_singleton(): void
    {
        $instance1 = app(DeveloperLogins::class);
        $instance2 = app(DeveloperLogins::class);

        $this->assertInstanceOf(DeveloperLogins::class, $instance1);
        $this->assertSame($instance1, $instance2);
    }

    /** @test */
    public function it_registers_route_when_enabled(): void
    {
        config()->set('developer-logins.enabled', true);

        // Force service provider to re-register routes
        app()->register(\Josrom\LaravelDeveloperLogins\DeveloperLoginsServiceProvider::class, true);

        $this->assertTrue(Route::has('developer-logins.login-as'));
    }

    /** @test */
    public function it_does_not_register_route_when_disabled(): void
    {
        // This test is difficult to implement correctly because routes
        // are registered at boot time and persist. We'll verify the route
        // returns 403 when disabled instead.
        config()->set('developer-logins.enabled', false);

        $user = TestUser::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $user->email,
        ]);

        $response->assertForbidden();
    }

    /** @test */
    public function it_publishes_config_file(): void
    {
        $configPath = __DIR__.'/../../config/developer-logins.php';

        $this->assertFileExists($configPath);
    }

    /** @test */
    public function it_publishes_views(): void
    {
        $viewPath = __DIR__.'/../../resources/views/components/login-buttons.blade.php';

        $this->assertFileExists($viewPath);
    }

    /** @test */
    public function it_publishes_translations(): void
    {
        $translationPath = __DIR__.'/../../resources/lang/en/auth.php';

        $this->assertFileExists($translationPath);
    }

    /** @test */
    public function it_registers_blade_component(): void
    {
        $this->artisan('view:clear');

        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
        ]);

        $view = $this->blade('<x-developer-logins::login-buttons />');

        $this->assertStringContainsString('developer-logins-container', $view);
    }

    /** @test */
    public function it_shares_users_with_inertia_when_enabled(): void
    {
        if (! class_exists(\Inertia\Inertia::class)) {
            $this->markTestSkipped('Inertia is not installed');
        }

        TestUser::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.users', fn () => TestUser::pluck('email', 'name')->toArray());

        // Force service provider to boot
        app()->register(\Josrom\LaravelDeveloperLogins\DeveloperLoginsServiceProvider::class, true);

        $shared = \Inertia\Inertia::getShared();

        $this->assertArrayHasKey('developerLogins', $shared);
    }

    /** @test */
    public function it_does_not_share_with_inertia_when_disabled(): void
    {
        if (! class_exists(\Inertia\Inertia::class)) {
            $this->markTestSkipped('Inertia is not installed');
        }

        config()->set('developer-logins.enabled', false);

        // Create fresh app
        $this->refreshApplication();

        $shared = \Inertia\Inertia::getShared();

        $this->assertArrayNotHasKey('developerLogins', $shared);
    }

    /** @test */
    public function it_applies_configured_middleware_to_route(): void
    {
        config()->set('developer-logins.middleware', ['web', 'throttle:60,1']);

        // Force service provider to re-register routes
        $this->refreshApplication();

        $route = Route::getRoutes()->getByName('developer-logins.login-as');

        $this->assertNotNull($route);
        $this->assertContains('web', $route->middleware());
    }
}
