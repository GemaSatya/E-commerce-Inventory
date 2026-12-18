<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class JwtAuthenticationTest extends TestCase
{
    public function test_login_returns_bearer_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'jwt-login-'.fake()->uuid().'@example.com',
            'password' => 'correct-password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonPath('data.expires_in', config('jwt.ttl') * 60)
            ->assertJsonStructure(['data' => ['access_token']]);
    }

    public function test_invalid_credentials_return_401(): void
    {
        $user = User::factory()->create([
            'email' => 'jwt-invalid-'.fake()->uuid().'@example.com',
            'password' => 'correct-password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_write_endpoint_requires_a_token(): void
    {
        $this->postJson('/api/categories', ['name' => 'Unauthorized category'])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_invalid_token_returns_json_401(): void
    {
        $this->withToken('invalid.jwt.token')
            ->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_expired_token_returns_json_401(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);
        Carbon::setTestNow(Carbon::now()->addMinutes(config('jwt.ttl') + 1));

        try {
            $this->withToken($token)
                ->getJson('/api/auth/me')
                ->assertUnauthorized()
                ->assertJsonPath('success', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_customer_cannot_write_categories(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $token = JWTAuth::fromUser($customer);

        $this->withToken($token)
            ->postJson('/api/categories', ['name' => 'Customer category'])
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_admin_can_create_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = JWTAuth::fromUser($admin);

        $this->withToken($token)
            ->postJson('/api/categories', ['name' => 'Admin '.fake()->uuid()])
            ->assertCreated()
            ->assertJsonPath('success', true);
    }

    public function test_read_endpoints_remain_public(): void
    {
        $this->getJson('/api/categories')->assertOk();
    }

    public function test_authenticated_user_can_read_profile_refresh_and_logout(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $token = JWTAuth::fromUser($user);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'customer');

        $this->withToken($token)
            ->postJson('/api/auth/refresh')
            ->assertOk()
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonStructure(['data' => ['access_token']]);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');
    }
}
