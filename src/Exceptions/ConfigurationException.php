<?php

namespace Josrom\LaravelDeveloperLogins\Exceptions;

use Exception;

class ConfigurationException extends Exception
{
    public static function productionEnvironment(): self
    {
        return new self('Developer logins should not be enabled in production!');
    }

    public static function invalidModel(string $model): self
    {
        return new self("The configured user model [{$model}] does not exist.");
    }

    public static function invalidColumn(string $column): self
    {
        return new self("The configured column [{$column}] does not exist on the user model.");
    }

    public static function userNotFound(string $credentials): self
    {
        return new self("User with credentials [{$credentials}] not found in database.");
    }
}
