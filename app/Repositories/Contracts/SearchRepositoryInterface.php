<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Search;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enterprise Search Repository Interface
 */
interface SearchRepositoryInterface
{
    /**
     * Create a new Search request.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Search;

    /**
     * Find a Search request by ID.
     */
    public function findById(int $id): ?Search;

    /**
     * Filter search requests by blood group and status.
     */
    public function filterRequests(?string $bloodGroup = null, ?bool $searchStatus = null): Collection;

    /**
     * Update an existing Search request.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;
}
