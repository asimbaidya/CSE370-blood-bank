<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Hospital;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enterprise Hospital Repository Interface
 */
interface HospitalRepositoryInterface
{
    /**
     * Retrieve all hospitals with associated blood stock levels.
     */
    public function allWithStock(): Collection;

    /**
     * Find a hospital by ID with associated blood stock levels.
     */
    public function findByIdWithStock(int $id): ?Hospital;
}
