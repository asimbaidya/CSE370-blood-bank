<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Enterprise User Registration Test Suite
 * Validates user registration workflow, input validation, and password security.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful user registration via API endpoint.
     */
    public function test_user_can_register_successfully_with_valid_data(): void
    {
        $userData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'sex' => 'Male',
            'date_of_birth' => '1995-05-15',
            'blood_group' => 'A+',
            'phone' => '+1234567890',
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'email',
                    'first_name',
                    'last_name',
                    'blood_group',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john.doe@example.com',
            'first_name' => 'John',
            'blood_group' => 'A+',
        ]);
    }

    /**
     * Test password hashing verification after registration.
     */
    public function test_user_password_is_hashed_securely(): void
    {
        $plainPassword = 'StrongPassword890!';
        $userData = [
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane.smith@example.com',
            'password' => $plainPassword,
            'password_confirmation' => $plainPassword,
            'sex' => 'Female',
            'date_of_birth' => '1992-08-20',
            'blood_group' => 'O-',
            'phone' => '+1987654321',
        ];

        $this->postJson('/api/v1/auth/register', $userData);

        $user = User::where('email', 'jane.smith@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotEquals($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->password));
    }

    /**
     * Test validation failure with invalid email format.
     */
    public function test_registration_fails_with_invalid_email(): void
    {
        $userData = [
            'first_name' => 'Invalid',
            'last_name' => 'Email',
            'email' => 'not-an-email',
            'password' => 'Password123!',
            'sex' => 'Male',
            'date_of_birth' => '1990-01-01',
            'blood_group' => 'B+',
            'phone' => '+1122334455',
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test validation failure with duplicate email registration.
     */
    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $userData = [
            'first_name' => 'Duplicate',
            'last_name' => 'User',
            'email' => 'existing@example.com',
            'password' => 'Password123!',
            'sex' => 'Male',
            'date_of_birth' => '1990-01-01',
            'blood_group' => 'AB+',
            'phone' => '+1122334455',
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test validation failure with weak password.
     */
    public function test_registration_fails_with_weak_password(): void
    {
        $userData = [
            'first_name' => 'Weak',
            'last_name' => 'Password',
            'email' => 'weak.pass@example.com',
            'password' => '123',
            'sex' => 'Male',
            'date_of_birth' => '1990-01-01',
            'blood_group' => 'O+',
            'phone' => '+1122334455',
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    /**
     * Test validation failure with invalid blood group.
     */
    public function test_registration_fails_with_invalid_blood_group(): void
    {
        $userData = [
            'first_name' => 'Bad',
            'last_name' => 'Blood',
            'email' => 'bad.blood@example.com',
            'password' => 'Password123!',
            'sex' => 'Male',
            'date_of_birth' => '1990-01-01',
            'blood_group' => 'XYZ',
            'phone' => '+1122334455',
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['blood_group']);
    }
}
