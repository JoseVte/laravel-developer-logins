<?php

namespace Josrom\LaravelDeveloperLogins;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Josrom\LaravelDeveloperLogins\Exceptions\ConfigurationException;

class DeveloperLogins
{
    public function isEnabled(): bool
    {
        return (bool) config('developer-logins.enabled', false);
    }

    public function getUsers(): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $users = config('developer-logins.users', []);

        // Evaluate closure if provided
        if ($users instanceof Closure) {
            $users = $users();
        }

        // Ensure we have an array
        if (! is_array($users)) {
            $users = [];
        }

        return array_filter($users, fn ($credentials) => ! empty($credentials));
    }

    /**
     * @throws ConfigurationException
     */
    public function login(string $credentials): RedirectResponse
    {
        $this->validateConfiguration();
        $this->validateIpAddress();

        $user = $this->findUser($credentials);

        if (! $user) {
            $this->logAttempt($credentials, false);

            throw ConfigurationException::userNotFound($credentials);
        }

        $this->authenticateUser($user);
        $this->logAttempt($credentials, true, $user);

        return redirect()->intended(config('developer-logins.redirect_to', '/'));
    }

    /**
     * @throws ConfigurationException
     */
    protected function validateConfiguration(): void
    {
        if (config('developer-logins.prevent_production', true) && app()->isProduction()) {
            throw ConfigurationException::productionEnvironment();
        }

        $model = config('developer-logins.model');

        if (! class_exists($model)) {
            throw ConfigurationException::invalidModel($model);
        }
    }

    protected function validateIpAddress(): void
    {
        $allowedIps = config('developer-logins.allowed_ips', []);

        if (empty($allowedIps)) {
            return;
        }

        $currentIp = request()->ip();

        if (!in_array($currentIp, $allowedIps, true)) {
            abort(403, 'Developer logins are not allowed from your IP address.');
        }
    }

    protected function findUser(string $credentials): ?Authenticatable
    {
        $model = config('developer-logins.model');
        $column = config('developer-logins.column', 'email');

        return $model::where($column, $credentials)->first();
    }

    protected function authenticateUser(Authenticatable $user): void
    {
        $guard = config('developer-logins.guard');

        // Logout current user if any
        Auth::guard($guard)->logout();

        // Regenerate session
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        // Login as the developer user
        Auth::guard($guard)->login($user, true);

        // Bypass 2FA if configured
        if (config('developer-logins.bypass_2fa', false)) {
            request()->session()->put('auth.bypass_2fa', true);
        }

        request()->session()->regenerate();
    }

    protected function logAttempt(string $credentials, bool $success, ?Authenticatable $user = null): void
    {
        if (! config('developer-logins.log_attempts', true)) {
            return;
        }

        $ip = request()->ip();
        $userAgent = request()->userAgent();

        $message = sprintf(
            'Developer login %s: %s from IP: %s',
            $success ? 'successful' : 'failed',
            $credentials,
            $ip
        );

        $context = [
            'credentials' => $credentials,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'success' => $success,
        ];

        if ($user) {
            $context['user_id'] = $user->getAuthIdentifier();
        }

        if ($success) {
            Log::info($message, $context);
        } else {
            Log::warning($message, $context);
        }
    }
}
