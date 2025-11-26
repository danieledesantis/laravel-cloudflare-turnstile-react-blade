<?php

namespace DanieleDeSantis\LaravelTurnstile\Tests;

use DanieleDeSantis\LaravelTurnstile\TurnstileServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function getPackageProviders($app): array
    {
        return [
            TurnstileServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        // Setup default configuration
        config()->set('turnstile.enabled', true);
        config()->set('turnstile.sitekey', 'test-sitekey');
        config()->set('turnstile.secretkey', 'test-secretkey');
        config()->set('turnstile.testing', false);
    }
}
