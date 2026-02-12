<?php

namespace Josrom\LaravelDeveloperLogins\Tests\Feature;

use Josrom\LaravelDeveloperLogins\Exceptions\ConfigurationException;
use Josrom\LaravelDeveloperLogins\Tests\TestCase;

class ExceptionsTest extends TestCase
{
    /** @test */
    public function it_creates_production_environment_exception(): void
    {
        $exception = ConfigurationException::productionEnvironment();

        $this->assertInstanceOf(ConfigurationException::class, $exception);
        $this->assertEquals('Developer logins should not be enabled in production!', $exception->getMessage());
    }

    /** @test */
    public function it_creates_invalid_model_exception(): void
    {
        $exception = ConfigurationException::invalidModel('App\\Models\\InvalidModel');

        $this->assertInstanceOf(ConfigurationException::class, $exception);
        $this->assertEquals('The configured user model [App\\Models\\InvalidModel] does not exist.', $exception->getMessage());
    }

    /** @test */
    public function it_creates_invalid_column_exception(): void
    {
        $exception = ConfigurationException::invalidColumn('invalid_column');

        $this->assertInstanceOf(ConfigurationException::class, $exception);
        $this->assertEquals('The configured column [invalid_column] does not exist on the user model.', $exception->getMessage());
    }

    /** @test */
    public function it_creates_user_not_found_exception(): void
    {
        $exception = ConfigurationException::userNotFound('test@example.com');

        $this->assertInstanceOf(ConfigurationException::class, $exception);
        $this->assertEquals('User with credentials [test@example.com] not found in database.', $exception->getMessage());
    }
}
