<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enterprise User Repository Implementation
 * Encapsulates Eloquent ORM operations for User entity persistence and querying.
 */
class UserRepository implements UserRepositoryInterface
{
    /**
     * Create a new User entity.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * Find a User by email address.
     */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * Find a User by primary key ID.
     */
    public function findById(int $id): ?User
    {
        return User::find($id);
    }

    /**
     * Update an existing User entity.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $user = $this->findById($id);

        if (!$user) {
            return false;
        }

        return $user->update($data);
    }

    /**
     * Retrieve all active donors matching specific blood group.
     */
    public function getDonorsByBloodGroup(string $bloodGroup): Collection
    {
        return User::where('blood_group', $bloodGroup)->get();
    }
}
