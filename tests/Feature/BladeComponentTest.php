<?php

namespace Josrom\LaravelDeveloperLogins\Tests\Feature;

use Josrom\LaravelDeveloperLogins\DeveloperLogins;
use Josrom\LaravelDeveloperLogins\Tests\Fixtures\TestUser;
use Josrom\LaravelDeveloperLogins\Tests\TestCase;
use Josrom\LaravelDeveloperLogins\View\Components\LoginButtons;

class BladeComponentTest extends TestCase
{
    /** @test */
    public function it_renders_login_buttons(): void
    {
        TestUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
        ]);

        $view = $this->blade('<x-developer-logins::login-buttons />');

        $this->assertStringContainsString('developer-logins-container', $view);
        $this->assertStringContainsString('Login as Admin', $view);
        $this->assertStringContainsString('admin@example.com', $view);
        $this->assertStringContainsString(route('developer-logins.login-as'), $view);
    }

    /** @test */
    public function it_shows_warning_message_when_enabled(): void
    {
        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.show_warning', true);
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
        ]);

        $view = $this->blade('<x-developer-logins::login-buttons />');

        $this->assertStringContainsString('Developer Logins Enabled', $view);
        $this->assertStringContainsString('Quick authentication is available for development', $view);
    }

    /** @test */
    public function it_hides_warning_message_when_disabled(): void
    {
        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.show_warning', false);
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
        ]);

        $view = $this->blade('<x-developer-logins::login-buttons />');

        $this->assertStringNotContainsString('Developer Logins Enabled', $view);
    }

    /** @test */
    public function it_does_not_render_when_disabled(): void
    {
        config()->set('developer-logins.enabled', false);

        $component = new LoginButtons(app(DeveloperLogins::class));

        $this->assertFalse($component->shouldRender());
    }

    /** @test */
    public function it_does_not_render_when_no_users(): void
    {
        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.users', []);

        $component = new LoginButtons(app(DeveloperLogins::class));

        $this->assertFalse($component->shouldRender());
    }

    /** @test */
    public function it_renders_multiple_user_buttons(): void
    {
        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
            'User' => 'user@example.com',
            'Editor' => 'editor@example.com',
        ]);

        $view = $this->blade('<x-developer-logins::login-buttons />');

        $this->assertStringContainsString('Login as Admin', $view);
        $this->assertStringContainsString('Login as User', $view);
        $this->assertStringContainsString('Login as Editor', $view);
        $this->assertStringContainsString('admin@example.com', $view);
        $this->assertStringContainsString('user@example.com', $view);
        $this->assertStringContainsString('editor@example.com', $view);
    }

    /** @test */
    public function it_includes_csrf_token_in_forms(): void
    {
        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
        ]);

        $view = $this->blade('<x-developer-logins::login-buttons />');

        $this->assertStringContainsString('_token', $view);
    }

    /** @test */
    public function it_displays_error_message_from_session(): void
    {
        config()->set('developer-logins.enabled', true);
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
        ]);

        session()->flash('error', 'Test error message');

        $view = $this->blade('<x-developer-logins::login-buttons />');

        $this->assertStringContainsString('Test error message', $view);
    }
}
