<?php

namespace DanieleDeSantis\LaravelTurnstile\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool verify(?string $token, ?string $remoteIp = null)
 * @method static bool isEnabled()
 * @method static string getSiteKey()
 * @method static void enableTesting()
 * @method static void disableTesting()
 *
 * @see \DanieleDeSantis\LaravelTurnstile\Services\TurnstileService
 */
class Turnstile extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'turnstile';
    }
}
