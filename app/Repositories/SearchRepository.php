<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Search;
use App\Repositories\Contracts\SearchRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enterprise Search Repository Implementation
 */
class SearchRepository implements SearchRepositoryInterface
{
    public function create(array $data): Search
    {
        return Search::create($data);
    }

    public function findById(int $id): ?Search
    {
        return Search::with(['requester', 'resolver'])->find($id);
    }

    public function filterRequests(?string $bloodGroup = null, ?bool $searchStatus = null): Collection
    {
        $query = Search::with(['requester', 'resolver']);

        if ($bloodGroup !== null && $bloodGroup !== '') {
            $query->where('blood_group', $bloodGroup);
        }

        if ($searchStatus !== null) {
            $query->where('search_status', $searchStatus);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function update(int $id, array $data): bool
    {
        $search = Search::find($id);

        if (!$search) {
            return false;
        }

        return $search->update($data);
    }
}
