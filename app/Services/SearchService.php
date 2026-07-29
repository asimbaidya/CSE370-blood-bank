<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Search;
use App\Models\User;
use App\Repositories\Contracts\SearchRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Enterprise Search Request Service
 * Handles search creation, filtering, resolution, self-resolution prevention, and blood group compatibility.
 */
class SearchService
{
    public function __construct(
        protected SearchRepositoryInterface $searchRepository
    ) {}

    /**
     * Create a new blood donation search request.
     *
     * @param array<string, mixed> $data
     */
    public function createRequest(User $user, array $data): Search
    {
        return $this->searchRepository->create([
            'content' => $data['content'] ?? 'Request for Blood Donation',
            'blood_group' => $data['blood_group'],
            'search_status' => false,
            'request_time' => now(),
            'request_by' => $user->id,
        ]);
    }

    /**
     * List and filter blood search requests.
     */
    public function listRequests(?string $bloodGroup = null, ?bool $searchStatus = null): Collection
    {
        return $this->searchRepository->filterRequests($bloodGroup, $searchStatus);
    }

    /**
     * Resolve a blood search request.
     * Enforces self-resolution prevention and blood compatibility checks.
     *
     * @throws InvalidArgumentException
     */
    public function resolveRequest(User $resolver, int $searchId): Search
    {
        $search = $this->searchRepository->findById($searchId);

        if (!$search) {
            throw new InvalidArgumentException('Search request not found.');
        }

        if ($search->search_status) {
            throw new InvalidArgumentException('Search request is already resolved.');
        }

        // Self-donation / self-resolution prevention rule
        if ($search->request_by === $resolver->id) {
            throw new InvalidArgumentException('Cannot resolve your own search request.');
        }

        // Blood group compatibility validation
        if (!$this->isBloodGroupCompatible($resolver->blood_group, $search->blood_group)) {
            throw new InvalidArgumentException('Donor blood group does not match or is incompatible with requested blood group.');
        }

        $this->searchRepository->update($search->id, [
            'search_status' => true,
            'resolve_by' => $resolver->id,
            'resolve_time' => now(),
        ]);

        return $search->refresh();
    }

    /**
     * Validates if a donor's blood group is compatible with recipient's requested blood group.
     */
    public function isBloodGroupCompatible(string $donorGroup, string $recipientGroup): bool
    {
        $compatibility = [
            'O-'  => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
            'O+'  => ['O+', 'A+', 'B+', 'AB+'],
            'A-'  => ['A-', 'A+', 'AB-', 'AB+'],
            'A+'  => ['A+', 'AB+'],
            'B-'  => ['B-', 'B+', 'AB-', 'AB+'],
            'B+'  => ['B+', 'AB+'],
            'AB-' => ['AB-', 'AB+'],
            'AB+' => ['AB+'],
        ];

        return in_array($recipientGroup, $compatibility[$donorGroup] ?? [], true);
    }
}
