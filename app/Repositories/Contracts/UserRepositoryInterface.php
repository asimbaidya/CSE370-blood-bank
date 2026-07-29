<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enterprise User Repository Contract Interface
 * Mandates access patterns and data layer operations for User entities.
 */
interface UserRepositoryInterface
{
    /**
     * Create a new User entity.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): User;

    /**
     * Find a User by email address.
     */
    public function findByEmail(string $email): ?User;

    /**
     * Find a User by primary key ID.
     */
    public function findById(int $id): ?User;

    /**
     * Update an existing User entity.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;

    /**
     * Retrieve all active donors by blood group.
     */
    public function getDonorsByBloodGroup(string $bloodGroup): Collection;
}
