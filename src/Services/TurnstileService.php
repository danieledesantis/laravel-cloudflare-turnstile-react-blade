<?php

namespace DanieleDeSantis\LaravelTurnstile\Services;

use DanieleDeSantis\LaravelTurnstile\Exceptions\TurnstileVerificationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    protected bool $enabled;

    protected string $secretKey;

    protected string $endpoint;

    protected int $timeout;

    protected bool $testing;

    protected array $skipIps;

    public function __construct()
    {
        $this->enabled = config('turnstile.enabled', false);
        $this->secretKey = config('turnstile.secretkey', '');
        $this->endpoint = config('turnstile.endpoint');
        $this->timeout = config('turnstile.timeout', 10);
        $this->testing = config('turnstile.testing', false);
        $this->skipIps = config('turnstile.skip_ips', []);
    }

    /**
     * Verify a Turnstile token
     *
     * @throws TurnstileVerificationException
     */
    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        // Skip verification if disabled
        if (! $this->enabled) {
            return true;
        }

        // Skip verification in testing mode
        if ($this->testing) {
            return true;
        }

        // Skip verification for whitelisted IPs
        if ($remoteIp && in_array($remoteIp, $this->skipIps)) {
            return true;
        }

        // Validate token presence
        if (empty($token)) {
            throw TurnstileVerificationException::missingToken();
        }

        try {
            $response = Http::timeout($this->timeout)
                ->asForm()
                ->post($this->endpoint, [
                    'secret' => $this->secretKey,
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ]);

            $result = $response->json();

            // Log the response for debugging
            if (config('app.debug')) {
                Log::debug('Turnstile verification response', [
                    'success' => $result['success'] ?? false,
                    'error-codes' => $result['error-codes'] ?? [],
                    'challenge_ts' => $result['challenge_ts'] ?? null,
                    'hostname' => $result['hostname'] ?? null,
                ]);
            }

            if (! isset($result['success']) || ! $result['success']) {
                $errorCodes = $result['error-codes'] ?? [];
                throw TurnstileVerificationException::failed($errorCodes);
            }

            return true;
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Turnstile verification timeout', ['exception' => $e->getMessage()]);
            throw TurnstileVerificationException::timeout();
        } catch (TurnstileVerificationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Turnstile verification error', ['exception' => $e->getMessage()]);
            throw new TurnstileVerificationException('Turnstile verification error: '.$e->getMessage());
        }
    }

    /**
     * Check if Turnstile is enabled
     */
    public function isEnabled(): bool
    {
        return $this->enabled && ! $this->testing;
    }

    /**
     * Get the site key
     */
    public function getSiteKey(): string
    {
        return config('turnstile.sitekey', '');
    }

    /**
     * Enable testing mode (bypass verification)
     */
    public function enableTesting(): void
    {
        $this->testing = true;
    }

    /**
     * Disable testing mode
     */
    public function disableTesting(): void
    {
        $this->testing = false;
    }
}
