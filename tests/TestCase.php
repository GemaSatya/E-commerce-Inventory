<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function withAdminToken(): static
    {
        $admin = User::factory()->create(['role' => 'admin']);

        return $this->withToken(JWTAuth::fromUser($admin));
    }
}
