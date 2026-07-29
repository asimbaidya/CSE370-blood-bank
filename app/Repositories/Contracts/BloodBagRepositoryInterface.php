<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\BloodBag;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enterprise BloodBag Repository Interface
 */
interface BloodBagRepositoryInterface
{
    /**
     * Create a new BloodBag entity.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): BloodBag;

    /**
     * Find a BloodBag by ID.
     */
    public function findById(int $id): ?BloodBag;

    /**
     * Get available blood bags, optionally filtered by blood group.
     */
    public function getAvailableBags(?string $bloodGroup = null): Collection;

    /**
     * Calculate summary of available blood inventory.
     *
     * @return array<string, mixed>
     */
    public function getInventorySummary(): array;
}
