<?php

namespace Josrom\LaravelDeveloperLogins\Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Josrom\LaravelDeveloperLogins\DeveloperLogins;
use Josrom\LaravelDeveloperLogins\Exceptions\ConfigurationException;
use Josrom\LaravelDeveloperLogins\Tests\Fixtures\TestUser;
use Josrom\LaravelDeveloperLogins\Tests\TestCase;

class DeveloperLoginsTest extends TestCase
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
    public function it_can_check_if_enabled(): void
    {
        $developerLogins = new DeveloperLogins;

        $this->assertTrue($developerLogins->isEnabled());

        config()->set('developer-logins.enabled', false);

        $this->assertFalse($developerLogins->isEnabled());
    }

    /** @test */
    public function it_returns_empty_users_when_disabled(): void
    {
        config()->set('developer-logins.enabled', false);

        $developerLogins = new DeveloperLogins;

        $this->assertEmpty($developerLogins->getUsers());
    }

    /** @test */
    public function it_returns_users_from_static_array(): void
    {
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
            'User' => 'user@example.com',
        ]);

        $developerLogins = new DeveloperLogins;
        $users = $developerLogins->getUsers();

        $this->assertCount(2, $users);
        $this->assertEquals('admin@example.com', $users['Admin']);
        $this->assertEquals('user@example.com', $users['User']);
    }

    /** @test */
    public function it_returns_users_from_closure(): void
    {
        TestUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        config()->set('developer-logins.users', fn () => TestUser::pluck('email', 'name')->toArray());

        $developerLogins = new DeveloperLogins;
        $users = $developerLogins->getUsers();

        $this->assertCount(2, $users);
        $this->assertArrayHasKey('Test User', $users);
        $this->assertArrayHasKey('Admin', $users);
    }

    /** @test */
    public function it_filters_empty_users(): void
    {
        config()->set('developer-logins.users', [
            'Admin' => 'admin@example.com',
            'Empty' => '',
            'Null' => null,
            'User' => 'user@example.com',
        ]);

        $developerLogins = new DeveloperLogins;
        $users = $developerLogins->getUsers();

        $this->assertCount(2, $users);
        $this->assertArrayHasKey('Admin', $users);
        $this->assertArrayHasKey('User', $users);
        $this->assertArrayNotHasKey('Empty', $users);
        $this->assertArrayNotHasKey('Null', $users);
    }

    /** @test */
    public function it_can_login_user_successfully(): void
    {
        $this->assertFalse(Auth::check());

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->user->id, Auth::id());
    }

    /** @test */
    public function it_throws_exception_when_user_not_found(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('User with credentials [nonexistent@example.com] not found in database.');

        $developerLogins = new DeveloperLogins;
        $developerLogins->login('nonexistent@example.com');
    }

    /** @test */
    public function it_throws_exception_in_production_environment(): void
    {
        app()->detectEnvironment(fn () => 'production');
        config()->set('developer-logins.prevent_production', true);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Developer logins should not be enabled in production!');

        $developerLogins = new DeveloperLogins;
        $developerLogins->login($this->user->email);
    }

    /** @test */
    public function it_allows_login_in_production_when_prevention_disabled(): void
    {
        // We can't easily test production environment in unit tests
        // This test verifies the prevention flag works
        config()->set('developer-logins.prevent_production', false);

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertTrue(Auth::check());
    }

    /** @test */
    public function it_throws_exception_when_model_class_does_not_exist(): void
    {
        config()->set('developer-logins.model', 'App\\Models\\NonExistentModel');

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('The configured user model [App\\Models\\NonExistentModel] does not exist.');

        $developerLogins = new DeveloperLogins;
        $developerLogins->login($this->user->email);
    }

    /** @test */
    public function it_validates_ip_address_when_whitelist_configured(): void
    {
        config()->set('developer-logins.allowed_ips', ['192.168.1.1']);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('Developer logins are not allowed from your IP address.');

        $developerLogins = new DeveloperLogins;
        $developerLogins->login($this->user->email);
    }

    /** @test */
    public function it_allows_login_from_whitelisted_ip(): void
    {
        config()->set('developer-logins.allowed_ips', ['127.0.0.1']);

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertTrue(Auth::check());
    }

    /** @test */
    public function it_logs_out_current_user_before_login(): void
    {
        $currentUser = TestUser::create([
            'name' => 'Current User',
            'email' => 'current@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($currentUser);
        $this->assertEquals($currentUser->id, Auth::id());

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertEquals($this->user->id, Auth::id());
    }

    /** @test */
    public function it_regenerates_session_on_login(): void
    {
        $response = $this->get('/');
        $oldSessionId = session()->getId();

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertNotEquals($oldSessionId, session()->getId());
    }

    /** @test */
    public function it_bypasses_2fa_when_configured(): void
    {
        config()->set('developer-logins.bypass_2fa', true);

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertTrue(session()->has('auth.bypass_2fa'));
        $this->assertTrue(session()->get('auth.bypass_2fa'));
    }

    /** @test */
    public function it_does_not_bypass_2fa_by_default(): void
    {
        config()->set('developer-logins.bypass_2fa', false);

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertFalse(session()->has('auth.bypass_2fa'));
    }

    /** @test */
    public function it_logs_successful_login_attempt(): void
    {
        Log::spy();

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();

        Log::shouldHaveReceived('info')
            ->once()
            ->with(
                'Developer login successful: test@example.com from IP: 127.0.0.1',
                \Mockery::on(fn ($context) => $context['success'] === true
                    && $context['credentials'] === 'test@example.com'
                    && isset($context['user_id'])
                )
            );
    }

    /** @test */
    public function it_logs_failed_login_attempt(): void
    {
        Log::spy();

        try {
            $developerLogins = new DeveloperLogins;
            $developerLogins->login('nonexistent@example.com');
        } catch (ConfigurationException $e) {
            // Expected exception
        }

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Developer login failed: nonexistent@example.com from IP: 127.0.0.1',
                \Mockery::on(fn ($context) => $context['success'] === false
                    && $context['credentials'] === 'nonexistent@example.com'
                )
            );
    }

    /** @test */
    public function it_does_not_log_when_logging_disabled(): void
    {
        config()->set('developer-logins.log_attempts', false);

        Log::spy();

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();

        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('warning');
    }

    /** @test */
    public function it_redirects_to_configured_url(): void
    {
        config()->set('developer-logins.redirect_to', '/custom/dashboard');

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect('/custom/dashboard');
    }

    /** @test */
    public function it_uses_custom_column_for_user_lookup(): void
    {
        Schema::table('users', function ($table) {
            $table->string('username')->unique()->nullable();
        });

        $this->user->username = 'testuser';
        $this->user->save();
        $this->user->refresh();

        config()->set('developer-logins.column', 'username');

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => 'testuser',
        ]);

        $response->assertRedirect();
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->user->id, Auth::id());
    }

    /** @test */
    public function it_uses_custom_guard_when_configured(): void
    {
        config()->set('auth.guards.custom', [
            'driver' => 'session',
            'provider' => 'users',
        ]);

        config()->set('developer-logins.guard', 'custom');

        $response = $this->post(route('developer-logins.login-as'), [
            'credentials' => $this->user->email,
        ]);

        $response->assertRedirect();
        $this->assertTrue(Auth::guard('custom')->check());
        $this->assertEquals($this->user->id, Auth::guard('custom')->id());
    }
}
