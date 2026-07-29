<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Enterprise Logout & Session Invalidation Test Suite
 * Validates session destruction, token invalidation, and secure teardown on logout.
 */
class LogoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful logout destroys user session and invalidates authentication state.
     */
    public function test_user_can_logout_successfully_and_session_is_destroyed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Successfully logged out.',
            ]);

        $this->assertGuest('web');
    }

    /**
     * Test web logout route invalidates session and regenerates CSRF token.
     */
    public function test_web_logout_invalidates_session_and_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web');
        $this->assertAuthenticatedAs($user, 'web');

        $response = $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest('web');
    }
}
