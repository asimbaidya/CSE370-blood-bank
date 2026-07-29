<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BloodBag;
use App\Repositories\Contracts\BloodBagRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enterprise BloodBag Repository Implementation
 */
class BloodBagRepository implements BloodBagRepositoryInterface
{
    public function create(array $data): BloodBag
    {
        return BloodBag::create($data);
    }

    public function findById(int $id): ?BloodBag
    {
        return BloodBag::find($id);
    }

    public function getAvailableBags(?string $bloodGroup = null): Collection
    {
        $query = BloodBag::where('available', true);

        if ($bloodGroup !== null) {
            $query->where('blood_group', $bloodGroup);
        }

        return $query->get();
    }

    public function getInventorySummary(): array
    {
        $availableBags = BloodBag::where('available', true)->get();

        $totalBags = $availableBags->count();
        $totalVolume = (float) $availableBags->sum('quantity');

        $byGroup = [];
        $validGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        foreach ($validGroups as $group) {
            $groupBags = $availableBags->where('blood_group', $group);
            $byGroup[$group] = [
                'bags' => $groupBags->count(),
                'volume' => (float) $groupBags->sum('quantity'),
            ];
        }

        return [
            'total_bags' => $totalBags,
            'total_volume_ml' => $totalVolume,
            'by_blood_group' => $byGroup,
        ];
    }
}
