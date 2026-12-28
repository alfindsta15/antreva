<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_receives_token_with_customer_role(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);

        $res->assertCreated()->assertJsonPath('data.user.role', 'customer')->assertJsonStructure(['data' => ['token']]);
        $this->assertDatabaseHas('users', ['email' => 'budi@example.com']);
        $this->assertNotSame('rahasia123', \App\Models\User::first()->password);
    }

    public function test_registration_cannot_escalate_role_via_mass_assignment(): void
    {
        $admin = Role::create(['name' => 'super_admin']);
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Evil', 'email' => 'evil@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'role_id' => $admin->id, 'business_id' => 1,
        ])->assertCreated()->assertJsonPath('data.user.role', 'customer');
    }

    public function test_login_success_and_wrong_password(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@example.com', 'password' => 'rahasia123'])
            ->assertOk()->assertJsonStructure(['data' => ['token']]);

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@example.com', 'password' => 'salah'])
            ->assertStatus(401)->assertJsonPath('success', false);
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/queues', [])->assertUnauthorized();
    }

    public function test_me_and_logout_flow(): void
    {
        $token = $this->postJson('/api/v1/auth/register', [
            'name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->json('data.token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'budi@example.com');
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
