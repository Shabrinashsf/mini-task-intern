<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_endpoints_require_a_token(): void
    {
        foreach (['/api/admin/dashboard', '/api/admin/products', '/api/admin/categories', '/api/auth/me'] as $uri) {
            $this->getJson($uri)
                ->assertUnauthorized()
                ->assertJsonStructure(['message']);
        }
    }

    public function test_catalog_is_public(): void
    {
        $this->getJson('/api/catalog/products')->assertOk();
        $this->getJson('/api/catalog/categories')->assertOk();
    }

    public function test_login_rejects_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_login_returns_token_that_grants_admin_access_until_logout(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->json('token');

        $this->withToken($token)->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['total_products', 'total_categories', 'products_by_status', 'latest_products']]);

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/admin/dashboard')->assertUnauthorized();
    }
}
