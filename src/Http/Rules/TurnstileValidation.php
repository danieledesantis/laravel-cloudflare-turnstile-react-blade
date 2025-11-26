<?php

namespace DanieleDeSantis\LaravelTurnstile\Http\Rules;

use DanieleDeSantis\LaravelTurnstile\Facades\Turnstile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TurnstileValidation implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Turnstile::isEnabled()) {
            return;
        }

        try {
            $remoteIp = request()->ip();
            Turnstile::verify($value, $remoteIp);
        } catch (\Exception $e) {
            $fail($e->getMessage());
        }
    }
}
