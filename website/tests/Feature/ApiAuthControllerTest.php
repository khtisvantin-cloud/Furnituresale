<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_token_authenticates_api_requests_and_logout_revokes_it(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->getJson('/api/products')->assertUnauthorized();

        $login = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'correct-password',
        ])->assertOk()->assertJsonStructure(['token_type', 'token', 'expires_at', 'abilities']);

        $token = $login->json('token');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/products')
            ->assertOk();

        $this->postJson('/api/products', [
            'name' => 'Api Dining Table',
            'price' => '350.00',
            'stock' => 3,
        ])->assertCreated();

        $this->assertDatabaseHas('products', ['name' => 'Api Dining Table']);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $admin->id]);

        $this->postJson('/api/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_cashier_token_can_read_products_but_cannot_change_them(): void
    {
        $this->postJson('/api/login', [
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
        ])->assertUnauthorized();

        $cashier = User::factory()->create([
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_CASHIER,
        ]);

        $login = $this->postJson('/api/login', [
            'email' => $cashier->email,
            'password' => 'correct-password',
        ])->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$login->json('token'))
            ->getJson('/api/products')
            ->assertOk();

        $this->postJson('/api/products', [
            'name' => 'Unauthorized Product',
            'price' => '10.00',
            'stock' => 1,
        ])->assertForbidden();

        $this->assertDatabaseMissing('products', ['name' => 'Unauthorized Product']);
    }
}
