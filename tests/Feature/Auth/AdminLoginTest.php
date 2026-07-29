<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Enterprise Admin Login & RBAC Privilege Test Suite
 * Validates admin authentication, role restrictions, and privilege enforcement.
 */
class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful admin login via API endpoint.
     */
    public function test_admin_can_login_with_valid_admin_credentials(): void
    {
        $admin = Admin::factory()->create([
            'email' => 'admin.test@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
        ]);

        $response = $this->postJson('/api/v1/auth/admin/login', [
            'email' => 'admin.test@example.com',
            'password' => 'AdminPass123!',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'admin' => [
                        'id',
                        'email',
                        'role',
                    ],
                ],
            ]);

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    /**
     * Test regular user cannot authenticate via admin login endpoint (Role-Based Restriction).
     */
    public function test_regular_user_cannot_login_via_admin_endpoint(): void
    {
        User::factory()->create([
            'email' => 'regular.user@example.com',
            'password' => Hash::make('UserPass123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/admin/login', [
            'email' => 'regular.user@example.com',
            'password' => 'UserPass123!',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid admin credentials.',
            ]);

        $this->assertGuest('admin');
    }

    /**
     * Test admin privilege verification on protected admin routes via RoleMiddleware.
     */
    public function test_admin_privilege_verification_accesses_protected_admin_endpoint(): void
    {
        $admin = Admin::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->getJson('/api/v1/user/profile');

        $response->assertStatus(200);
    }

    /**
     * Test unprivileged user is denied access to admin restricted route (returns 403 Forbidden).
     */
    public function test_unprivileged_user_denied_access_to_admin_protected_route(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')
            ->getJson('/api/v1/admin/dashboard');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized role access.',
            ]);
    }
}
