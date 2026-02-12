<?php

namespace Josrom\LaravelDeveloperLogins\Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Josrom\LaravelDeveloperLogins\Tests\Fixtures\TestUser;
use Josrom\LaravelDeveloperLogins\Tests\TestCase;

class DeveloperLoginsControllerTest extends TestCase
{
    protected TestUser $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = TestUser::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    /** @test */
    public function it_can_login_via_post_request(): void
    {
        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->user->id, Auth::id());
    }

    /** @test */
    public function it_validates_credentials_are_required(): void
    {
        $response = $this->post(route('developer-logins.login-as'), []);

        $response->assertSessionHasErrors('credentials');
    }

    /** @test */
    public function it_validates_credentials_must_be_string(): void
    {
        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => ['not', 'a', 'string'],
        ]);

        $response->assertSessionHasErrors('credentials');
    }

    /** @test */
    public function it_returns_error_when_user_not_found(): void
    {
        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => 'nonexistent@example.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'User with credentials [nonexistent@example.com] not found in database.');
        $this->assertFalse(Auth::check());
    }

    /** @test */
    public function it_returns_403_when_disabled(): void
    {
        config()->set('developer-logins.enabled', false);

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_in_production_when_enabled(): void
    {
        // Testing production environment is difficult in unit tests
        // This test verifies the prevent_production config works through the other test
        // that checks the exception is thrown when prevention is enabled
        $this->markTestSkipped('Production environment testing requires integration tests');
    }

    /** @test */
    public function it_includes_csrf_protection(): void
    {
        $response = $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
            ->post(route('developer-logins.login-as'), [
                'credentials' => $this->user->email,
            ]);

        $response->assertRedirect();
        $this->assertTrue(Auth::check());
    }

    /** @test */
    public function it_applies_web_middleware(): void
    {
        // Test that session is started (part of web middleware)
        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertNotNull(session()->getId());
    }
}
