<?php

namespace App\Http\Middleware;

use App\Domain\Auth\JwtSession;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

final class VerifyJwtSession
{
    public function __construct(private JwtSession $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $session = $request->user()?->currentAccessToken();

        if ($session instanceof PersonalAccessToken && $session->name === 'finpilot-jwt') {
            abort_unless($token && $this->sessions->validFor($token, $request->user()), 401, 'Invalid or expired token.');
        }

        return $next($request);
    }
}
