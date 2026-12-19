<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::create([
            'name' => 'Admin Demo',
            'email' => 'admin@demo.sa',
            'section' => 'admin_office',
            'password' => Hash::make('password123'),
        ]);

        User::create([
            'name' => 'Construction Demo',
            'email' => 'construction@demo.sa',
            'section' => 'construction',
            'password' => Hash::make('password123'),
        ]);

        User::create([
            'name' => 'Workshop Demo',
            'email' => 'workshop@demo.sa',
            'section' => 'workshop',
            'password' => Hash::make('password123'),
        ]);

        User::create([
            'name' => 'Sales Demo',
            'email' => 'sales@demo.sa',
            'section' => 'sales',
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_demo_roles_endpoint_lists_all_four_sections(): void
    {
        $response = $this->getJson('/api/v1/auth/demo-roles');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.enabled', true)
            ->assertJsonCount(4, 'data.roles');
    }

    public function test_standard_jwt_login_and_invalid_password_handling(): void
    {
        $bad = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@demo.sa',
            'password' => 'wrong-pass',
        ]);

        $bad->assertStatus(401)->assertJsonPath('success', false);

        $good = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@demo.sa',
            'password' => 'password123',
        ]);

        $good->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.section', 'admin_office')
            ->assertJsonStructure(['data' => ['access_token', 'token_type', 'expires_in', 'user']]);
    }

    public function test_demo_login_and_strict_section_rbac_enforcement(): void
    {
        $this->getJson('/api/v1/portal/dashboard')->assertStatus(401);

        $login = $this->postJson('/api/v1/auth/demo-login', ['section' => 'construction']);
        $login->assertOk()->assertJsonPath('data.user.section', 'construction');

        $token = $login->json('data.access_token');
        $headers = ['Authorization' => "Bearer {$token}"];

        $this->withHeaders($headers)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'construction@demo.sa');

        $this->withHeaders($headers)
            ->getJson('/api/v1/portal/dashboard')
            ->assertOk()
            ->assertJsonPath('data.section', 'construction');

        $this->withHeaders($headers)
            ->getJson('/api/v1/portal/construction/ping')
            ->assertOk();

        $this->withHeaders($headers)
            ->getJson('/api/v1/portal/admin/ping')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withHeaders($headers)
            ->getJson('/api/v1/portal/sales/ping')
            ->assertStatus(403);
    }

    public function test_all_four_sections_can_switch_via_demo_login_and_logout(): void
    {
        foreach (['admin_office', 'construction', 'workshop', 'sales'] as $section) {
            $res = $this->postJson('/api/v1/auth/demo-login', ['section' => $section]);
            $res->assertOk()->assertJsonPath('data.user.section', $section);

            $token = $res->json('data.access_token');
            $this->withHeaders(['Authorization' => "Bearer {$token}"])
                ->getJson('/api/v1/portal/dashboard')
                ->assertOk()
                ->assertJsonPath('data.section', $section);

            $this->withHeaders(['Authorization' => "Bearer {$token}"])
                ->postJson('/api/v1/auth/logout')
                ->assertOk();
        }
    }
}
