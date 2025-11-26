<?php

namespace DanieleDeSantis\LaravelTurnstile\Tests\Unit;

use DanieleDeSantis\LaravelTurnstile\Exceptions\TurnstileVerificationException;
use DanieleDeSantis\LaravelTurnstile\Services\TurnstileService;
use DanieleDeSantis\LaravelTurnstile\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

class TurnstileServiceTest extends TestCase
{
    protected TurnstileService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TurnstileService;
    }

    #[Test]
    public function it_passes_verification_when_disabled()
    {
        config(['turnstile.enabled' => false]);
        $service = new TurnstileService;

        $result = $service->verify('any-token');

        $this->assertTrue($result);
    }

    #[Test]
    public function it_passes_verification_in_testing_mode()
    {
        config(['turnstile.testing' => true]);
        $service = new TurnstileService;

        $result = $service->verify('any-token');

        $this->assertTrue($result);
    }

    #[Test]
    public function it_throws_exception_for_missing_token()
    {
        $this->expectException(TurnstileVerificationException::class);
        $this->expectExceptionMessage('Security verification is required');

        $this->service->verify(null);
    }

    #[Test]
    public function it_verifies_valid_token()
    {
        Http::fake([
            '*' => Http::response([
                'success' => true,
                'challenge_ts' => '2025-11-26T12:00:00Z',
                'hostname' => 'example.com',
            ]),
        ]);

        $result = $this->service->verify('valid-token', '127.0.0.1');

        $this->assertTrue($result);
    }

    #[Test]
    public function it_throws_exception_for_invalid_token()
    {
        Http::fake([
            '*' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ]),
        ]);

        $this->expectException(TurnstileVerificationException::class);

        $this->service->verify('invalid-token');
    }

    #[Test]
    public function it_skips_verification_for_whitelisted_ips()
    {
        config(['turnstile.skip_ips' => ['192.168.1.1']]);
        $service = new TurnstileService;

        $result = $service->verify('any-token', '192.168.1.1');

        $this->assertTrue($result);
    }

    #[Test]
    public function it_returns_site_key()
    {
        $siteKey = $this->service->getSiteKey();

        $this->assertEquals('test-sitekey', $siteKey);
    }

    #[Test]
    public function it_can_enable_testing_mode()
    {
        $this->service->enableTesting();

        $result = $this->service->verify('any-token');

        $this->assertTrue($result);
    }

    #[Test]
    public function it_can_disable_testing_mode()
    {
        config(['turnstile.testing' => true]);
        $service = new TurnstileService;

        $service->disableTesting();

        Http::fake([
            '*' => Http::response([
                'success' => true,
            ]),
        ]);

        $result = $service->verify('valid-token');

        $this->assertTrue($result);
    }
}
