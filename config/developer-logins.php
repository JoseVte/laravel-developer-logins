<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable Developer Logins
    |--------------------------------------------------------------------------
    |
    | Enable or disable the developer logins feature globally. By default,
    | it's only enabled in the local environment. Set to false to disable
    | completely or true to enable in all environments.
    |
    */
    'enabled' => env('DEVELOPER_LOGINS_ENABLED', env('APP_ENV') === 'local'),

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | The Eloquent model class used for authentication. This should be your
    | User model or any model that implements Authenticatable contract.
    |
    */
    'model' => App\Models\User::class,

    /*
    |--------------------------------------------------------------------------
    | Identifier Column
    |--------------------------------------------------------------------------
    |
    | The column name used to match against the credentials. Common values
    | are 'email', 'username', or any unique identifier on your user model.
    |
    */
    'column' => 'email',

    /*
    |--------------------------------------------------------------------------
    | Authentication Guard
    |--------------------------------------------------------------------------
    |
    | The authentication guard to use for developer logins. Set to null to
    | use the default guard. You can specify 'web', 'admin', or any custom
    | guard defined in your auth configuration.
    |
    */
    'guard' => null,

    /*
    |--------------------------------------------------------------------------
    | Predefined Users
    |--------------------------------------------------------------------------
    |
    | Define the users that can be quickly logged into via the developer
    | login buttons. The key is the button label, and the value should
    | match the identifier column (email, username, etc.).
    |
    | You can use a static array:
    |     'users' => [
    |         'Admin' => 'admin@example.com',
    |         'User' => 'user@example.com',
    |     ]
    |
    | Or a closure to fetch users from the database dynamically:
    |     'users' => fn () => App\Models\User::pluck('email', 'name')->toArray()
    |
    | The closure approach is recommended as it fetches users directly from
    | the database, ensuring buttons only appear for existing users.
    |
    */
    'users' => fn () => App\Models\User::limit(10)->pluck(
        config('developer-logins.column', 'email'),
        'name'
    )->toArray(),

    /*
    |--------------------------------------------------------------------------
    | Redirect After Login
    |--------------------------------------------------------------------------
    |
    | The URL to redirect to after a successful developer login. You can
    | use a full URL or a relative path. Uses redirect()->intended() by
    | default, falling back to this URL.
    |
    */
    'redirect_to' => '/admin/dashboard',

    /*
    |--------------------------------------------------------------------------
    | Bypass Two-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | When enabled, developer logins will bypass two-factor authentication
    | checks. This should only be enabled in trusted local environments.
    | Default is false for security reasons.
    |
    | WARNING: Only enable this in development environments!
    |
    */
    'bypass_2fa' => env('DEVELOPER_LOGINS_BYPASS_2FA', false),

    /*
    |--------------------------------------------------------------------------
    | IP Whitelist
    |--------------------------------------------------------------------------
    |
    | Restrict developer logins to specific IP addresses. Leave empty to
    | allow all IPs. Provide a comma-separated list in your .env file:
    | DEVELOPER_LOGINS_ALLOWED_IPS=127.0.0.1,::1,192.168.1.100
    |
    */
    'allowed_ips' => array_filter(
        array_map('trim', explode(',', env('DEVELOPER_LOGINS_ALLOWED_IPS', '')))
    ),

    /*
    |--------------------------------------------------------------------------
    | Log Attempts
    |--------------------------------------------------------------------------
    |
    | Enable logging of all developer login attempts (successful and failed).
    | Logs include credentials, IP address, user agent, and outcome. This
    | is useful for security auditing.
    |
    */
    'log_attempts' => env('DEVELOPER_LOGINS_LOG', true),

    /*
    |--------------------------------------------------------------------------
    | Show Warning Message
    |--------------------------------------------------------------------------
    |
    | Display a warning message on the login page when developer logins are
    | enabled. This helps prevent accidentally leaving them enabled in
    | non-local environments.
    |
    */
    'show_warning' => true,

    /*
    |--------------------------------------------------------------------------
    | Prevent Production
    |--------------------------------------------------------------------------
    |
    | When enabled, throws an exception if developer logins are enabled in
    | a production environment. This is a safety feature to prevent
    | accidentally enabling developer logins in production.
    |
    */
    'prevent_production' => true,

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | The middleware to apply to the developer login route. By default, only
    | the 'web' middleware is applied for CSRF protection and sessions.
    |
    */
    'middleware' => ['web'],
];
