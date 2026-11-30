<?php

namespace App\Domain\Auth;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use LogicException;
use UnexpectedValueException;

final class JwtSession
{
    public function issue(User $user): string
    {
        $now = time();
        $expires = $now + 3600;
        $jwt = JWT::encode([
            'iss' => 'finpilot-api',
            'aud' => 'finpilot-mobile',
            'sub' => (string) $user->id,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $expires,
            'jti' => bin2hex(random_bytes(16)),
        ], $this->key(), 'HS256');

        $user->tokens()->create([
            'name' => 'finpilot-jwt',
            'token' => hash('sha256', $jwt),
            'abilities' => ['*'],
            'expires_at' => now()->setTimestamp($expires),
        ]);

        return $jwt;
    }

    public function validFor(string $token, User $user): bool
    {
        try {
            $claims = JWT::decode($token, new Key($this->key(), 'HS256'));
        } catch (UnexpectedValueException) {
            return false;
        }

        return ($claims->iss ?? null) === 'finpilot-api'
            && ($claims->aud ?? null) === 'finpilot-mobile'
            && ($claims->sub ?? null) === (string) $user->id
            && is_int($claims->exp ?? null)
            && is_int($claims->iat ?? null)
            && is_int($claims->nbf ?? null)
            && is_string($claims->jti ?? null)
            && preg_match('/^[a-f0-9]{32}$/D', $claims->jti) === 1;
    }

    private function key(): string
    {
        $key = config('app.key');
        if (is_string($key) && str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }
        if (! is_string($key) || strlen($key) < 32) {
            throw new LogicException('JWT signing key is not configured.');
        }

        return hash_hkdf('sha256', $key, 32, 'finpilot-api-jwt-v1');
    }
}
