<?php

namespace DanieleDeSantis\LaravelTurnstile\Http\Middleware;

use DanieleDeSantis\LaravelTurnstile\Facades\Turnstile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyTurnstile
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $tokenField = 'cf-turnstile-response'): Response
    {
        if (! Turnstile::isEnabled()) {
            return $next($request);
        }

        $token = $request->input($tokenField);
        $remoteIp = $request->ip();

        try {
            Turnstile::verify($token, $remoteIp);
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => [
                        $tokenField => [$e->getMessage()],
                    ],
                ], 422);
            }

            return back()->withErrors([
                $tokenField => $e->getMessage(),
            ])->withInput();
        }

        return $next($request);
    }
}
