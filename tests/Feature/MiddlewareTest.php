<?php

namespace DanieleDeSantis\LaravelTurnstile\Tests\Feature;

use DanieleDeSantis\LaravelTurnstile\Http\Middleware\VerifyTurnstile;
use DanieleDeSantis\LaravelTurnstile\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;

class MiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::post('/test', function () {
            return response()->json(['success' => true]);
        })->middleware(VerifyTurnstile::class);
    }

    #[Test]
    public function it_allows_request_when_turnstile_is_disabled()
    {
        config(['turnstile.enabled' => false]);

        $response = $this->postJson('/test', [
            'cf-turnstile-response' => 'test-token',
        ]);

        $response->assertOk();
    }

    #[Test]
    public function it_blocks_request_with_missing_token()
    {
        Http::fake();

        $response = $this->postJson('/test', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('cf-turnstile-response');
    }

    #[Test]
    public function it_allows_request_with_valid_token()
    {
        Http::fake([
            '*' => Http::response([
                'success' => true,
            ]),
        ]);

        $response = $this->postJson('/test', [
            'cf-turnstile-response' => 'valid-token',
        ]);

        $response->assertOk();
    }

    #[Test]
    public function it_blocks_request_with_invalid_token()
    {
        Http::fake([
            '*' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ]),
        ]);

        $response = $this->postJson('/test', [
            'cf-turnstile-response' => 'invalid-token',
        ]);

        $response->assertStatus(422);
    }
}
