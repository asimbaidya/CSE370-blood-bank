<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Admin;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;

/**
 * Enterprise Authentication Service
 * Business logic layer for authentication, password hashing, user registration, and admin authorization.
 */
class AuthService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}

    /**
     * Hashes plain text password securely using Argon2id/Bcrypt.
     */
    public function hashPassword(string $plainPassword): string
    {
        return Hash::make($plainPassword);
    }

    /**
     * Verifies plain text password against hashed password.
     */
    public function verifyPassword(string $plainPassword, string $hashedPassword): bool
    {
        return Hash::check($plainPassword, $hashedPassword);
    }

    /**
     * Register a new enterprise user entity with hashed credentials.
     *
     * @param array<string, mixed> $data
     */
    public function registerUser(array $data): User
    {
        $data['password'] = $this->hashPassword((string) $data['password']);

        return $this->userRepository->create($data);
    }

    /**
     * Authenticates a user by email and password.
     */
    public function authenticateUser(string $email, string $password): ?User
    {
        $user = $this->userRepository->findByEmail($email);

        if (!$user || !$this->verifyPassword($password, $user->password)) {
            return null;
        }

        return $user;
    }

    /**
     * Authenticates an administrative user by email and password.
     */
    public function authenticateAdmin(string $email, string $password): ?Admin
    {
        $admin = Admin::where('email', $email)->first();

        if (!$admin || !$this->verifyPassword($password, $admin->password)) {
            return null;
        }

        return $admin;
    }
}
