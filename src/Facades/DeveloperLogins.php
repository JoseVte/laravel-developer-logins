<?php

namespace Josrom\LaravelDeveloperLogins\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool isEnabled()
 * @method static array getUsers()
 * @method static \Illuminate\Http\RedirectResponse login(string $credentials)
 *
 * @see \Josrom\LaravelDeveloperLogins\DeveloperLogins
 */
class DeveloperLogins extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Josrom\LaravelDeveloperLogins\DeveloperLogins::class;
    }
}
