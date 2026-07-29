<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Enterprise User Login Test Suite
 * Validates authentication credentials, session fixation protection, and CSRF token handling.
 */
class UserLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful user login via API endpoint.
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'user.login@example.com',
            'password' => Hash::make('SecretPass123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'user.login@example.com',
            'password' => 'SecretPass123!',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'email',
                        'first_name',
                    ],
                ],
            ]);

        $this->assertAuthenticatedAs($user, 'web');
    }

    /**
     * Test login failure with invalid password credentials.
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'user.invalid@example.com',
            'password' => Hash::make('CorrectPassword123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'user.invalid@example.com',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials.',
            ]);

        $this->assertGuest('web');
    }

    /**
     * Test CSRF token requirement for web login form.
     */
    public function test_web_login_requires_csrf_token(): void
    {
        User::factory()->create([
            'email' => 'csrf.test@example.com',
            'password' => Hash::make('SecretPass123!'),
        ]);

        // Attempting web login without CSRF token
        $response = $this->post('/login', [
            'email' => 'csrf.test@example.com',
            'password' => 'SecretPass123!',
        ]);

        // CSRF protection in Laravel web routes returns 419 Page Expired status
        $response->assertStatus(419);
    }

    /**
     * Test session fixation protection during authentication.
     */
    public function test_login_regenerates_session_id_to_prevent_fixation(): void
    {
        $user = User::factory()->create([
            'email' => 'fixation.test@example.com',
            'password' => Hash::make('SecretPass123!'),
        ]);

        $this->startSession();
        $oldSessionId = session()->getId();

        $response = $this->withSession([])->postJson('/api/v1/auth/login', [
            'email' => 'fixation.test@example.com',
            'password' => 'SecretPass123!',
        ]);

        $response->assertStatus(200);
        $newSessionId = session()->getId();

        $this->assertNotEmpty($newSessionId);
        $this->assertNotEquals($oldSessionId, $newSessionId);
    }
}
