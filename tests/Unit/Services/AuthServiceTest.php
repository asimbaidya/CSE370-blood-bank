<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Admin;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

/**
 * Enterprise Unit Test Suite for AuthService
 * Tests core authentication, password hashing, and user registration logic in isolation.
 */
class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $authService;
    private $userRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepositoryMock = Mockery::mock(UserRepositoryInterface::class);
        $this->authService = new AuthService($this->userRepositoryMock);
    }

    /**
     * Test password hashing produces strong Argon2id / Bcrypt hash.
     */
    public function test_hash_password_returns_hashed_string(): void
    {
        $plain = 'SuperSecret123!';
        $hashed = $this->authService->hashPassword($plain);

        $this->assertNotEquals($plain, $hashed);
        $this->assertTrue(Hash::check($plain, $hashed));
    }

    /**
     * Test verify password accurately checks plain text against hash.
     */
    public function test_verify_password_returns_true_for_matching_password(): void
    {
        $plain = 'ValidPass456!';
        $hashed = Hash::make($plain);

        $this->assertTrue($this->authService->verifyPassword($plain, $hashed));
        $this->assertFalse($this->authService->verifyPassword('WrongPass', $hashed));
    }

    /**
     * Test registerUser delegates creation to UserRepository with hashed password.
     */
    public function test_register_user_hashes_password_and_calls_repository(): void
    {
        $data = [
            'first_name' => 'Alice',
            'last_name' => 'Bob',
            'email' => 'alice@example.com',
            'password' => 'PlainPassword789!',
            'sex' => 'Female',
            'date_of_birth' => '1998-03-25',
            'blood_group' => 'A+',
            'phone' => '+1122334455',
        ];

        $expectedUser = new User([
            'id' => 1,
            'email' => 'alice@example.com',
            'first_name' => 'Alice',
        ]);

        $this->userRepositoryMock->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function ($argument) {
                return $argument['email'] === 'alice@example.com'
                    && Hash::check('PlainPassword789!', $argument['password']);
            }))
            ->andReturn($expectedUser);

        $result = $this->authService->registerUser($data);

        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals('alice@example.com', $result->email);
    }

    /**
     * Test authenticateUser returns User instance when credentials match.
     */
    public function test_authenticate_user_returns_user_on_valid_credentials(): void
    {
        $plainPassword = 'CorrectPassword123!';
        $user = User::factory()->create([
            'email' => 'auth.test@example.com',
            'password' => Hash::make($plainPassword),
        ]);

        $this->userRepositoryMock->shouldReceive('findByEmail')
            ->once()
            ->with('auth.test@example.com')
            ->andReturn($user);

        $result = $this->authService->authenticateUser('auth.test@example.com', $plainPassword);

        $this->assertNotNull($result);
        $this->assertEquals($user->id, $result->id);
    }

    /**
     * Test authenticateUser returns null on invalid password credentials.
     */
    public function test_authenticate_user_returns_null_on_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'auth.invalid@example.com',
            'password' => Hash::make('CorrectPassword123!'),
        ]);

        $this->userRepositoryMock->shouldReceive('findByEmail')
            ->once()
            ->with('auth.invalid@example.com')
            ->andReturn($user);

        $result = $this->authService->authenticateUser('auth.invalid@example.com', 'WrongPassword!');

        $this->assertNull($result);
    }

    /**
     * Test authenticateAdmin returns Admin model instance on valid admin credentials.
     */
    public function test_authenticate_admin_returns_admin_on_valid_credentials(): void
    {
        $plainPassword = 'AdminSecretPass123!';
        $admin = Admin::factory()->create([
            'email' => 'admin.unit@example.com',
            'password' => Hash::make($plainPassword),
            'role' => 'admin',
        ]);

        $result = $this->authService->authenticateAdmin('admin.unit@example.com', $plainPassword);

        $this->assertNotNull($result);
        $this->assertEquals($admin->id, $result->id);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
