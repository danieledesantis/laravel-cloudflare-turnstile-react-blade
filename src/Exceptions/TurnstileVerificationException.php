<?php

namespace DanieleDeSantis\LaravelTurnstile\Exceptions;

use Exception;

class TurnstileVerificationException extends Exception
{
    protected array $errorCodes = [];

    public function __construct(string $message = 'Turnstile verification failed', array $errorCodes = [], int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->errorCodes = $errorCodes;
    }

    public function getErrorCodes(): array
    {
        return $this->errorCodes;
    }

    public static function failed(array $errorCodes = []): self
    {
        return new self(config('turnstile.error_messages.verification_failed'), $errorCodes);
    }

    public static function missingToken(): self
    {
        return new self(config('turnstile.error_messages.missing_token'));
    }

    public static function timeout(): self
    {
        return new self(config('turnstile.error_messages.timeout'));
    }
}
