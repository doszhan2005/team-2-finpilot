<?php

namespace Tests\Feature;

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_token_without_accept_header_returns_json_401(): void
    {
        $this->get('/api/v1/categories')
            ->assertUnauthorized()
            ->assertJsonPath('status', 401);
    }

    public function test_invalid_token_with_wildcard_accept_returns_json_401(): void
    {
        $this->withToken('invalid-token')
            ->get('/api/v1/categories', ['Accept' => '*/*'])
            ->assertUnauthorized()
            ->assertJsonPath('status', 401);
    }

    public function test_versioned_login_issues_a_revocable_signed_jwt(): void
    {
        $user = User::factory()->create(['password' => 'test-password-2026']);
        $token = $this->postJson('/api/v1/login', [
            'email' => $user->email, 'password' => 'test-password-2026',
        ])->assertOk()->json('token');
        $this->assertCount(3, explode('.', $token));
        $this->assertDatabaseHas('personal_access_tokens', ['token' => hash('sha256', $token), 'name' => 'finpilot-jwt']);
        $this->withToken($token)->getJson('/api/v1/accounts')->assertOk();
        $this->postJson('/api/v1/logout')->assertOk();
        app('auth')->forgetGuards();
        $this->getJson('/api/v1/accounts')->assertUnauthorized();
    }

    public function test_versioned_registration_returns_jwt_and_legacy_login_remains_supported(): void
    {
        $data = ['name' => 'Demo', 'email' => 'jwt@example.com', 'password' => 'test-password-2026'];
        $token = $this->postJson('/api/v1/register', $data)->assertCreated()->json('token');
        $this->assertCount(3, explode('.', $token));
        $legacy = $this->postJson('/api/login', $data)->assertOk()->json('token');
        $this->assertStringContainsString('|', $legacy);
        $this->withToken($legacy)->getJson('/api/v1/accounts')->assertOk();
    }

    public function test_signed_token_is_rejected_if_expired(): void
    {
        $user = User::factory()->create(['password' => 'test-password-2026']);
        $token = $this->postJson('/api/v1/login', [
            'email' => $user->email, 'password' => 'test-password-2026',
        ])->assertOk()->json('token');
        $user->tokens()->update(['expires_at' => now()->subMinute()]);
        $this->withToken($token)->getJson('/api/v1/accounts')->assertUnauthorized();
    }

    public function test_invalid_signature_is_rejected_even_with_registered_hash(): void
    {
        $user = User::factory()->create();
        $token = JWT::encode([
            'iss' => 'finpilot-api', 'aud' => 'finpilot-mobile', 'sub' => (string) $user->id,
            'iat' => time(), 'nbf' => time(), 'exp' => time() + 3600, 'jti' => bin2hex(random_bytes(16)),
        ], random_bytes(32), 'HS256');
        $user->tokens()->create([
            'name' => 'finpilot-jwt', 'token' => hash('sha256', $token),
            'abilities' => ['*'], 'expires_at' => now()->addHour(),
        ]);
        $this->withToken($token)->getJson('/api/v1/accounts')->assertUnauthorized();
    }
}
