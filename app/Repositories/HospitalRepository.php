<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Hospital;
use App\Repositories\Contracts\HospitalRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enterprise Hospital Repository Implementation
 */
class HospitalRepository implements HospitalRepositoryInterface
{
    public function allWithStock(): Collection
    {
        return Hospital::with(['bloodBags' => function ($query) {
            $query->where('available', true);
        }])->get();
    }

    public function findByIdWithStock(int $id): ?Hospital
    {
        return Hospital::with(['bloodBags' => function ($query) {
            $query->where('available', true);
        }])->find($id);
    }
}
