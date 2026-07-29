<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Hospital;
use App\Repositories\Contracts\HospitalRepositoryInterface;

/**
 * Enterprise Hospital Service
 * Manages hospital directory listings and inventory stock level aggregations.
 */
class HospitalService
{
    public function __construct(
        protected HospitalRepositoryInterface $hospitalRepository
    ) {}

    /**
     * Retrieve all hospitals formatted with blood stock level summaries.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listHospitalsWithStock(): array
    {
        $hospitals = $this->hospitalRepository->allWithStock();

        return $hospitals->map(fn (Hospital $hospital) => $this->formatHospitalStock($hospital))->toArray();
    }

    /**
     * Get a single hospital by ID with stock details.
     *
     * @return array<string, mixed>|null
     */
    public function getHospitalWithStock(int $id): ?array
    {
        $hospital = $this->hospitalRepository->findByIdWithStock($id);

        if (!$hospital) {
            return null;
        }

        return [
            'hospital' => [
                'id' => $hospital->id,
                'name' => $hospital->name,
                'email' => $hospital->email,
                'address' => $hospital->address,
                'phone' => $hospital->phone,
                'image' => $hospital->image,
                'latitude' => $hospital->latitude,
                'longitude' => $hospital->longitude,
            ],
            'stock_summary' => $this->formatStockSummary($hospital),
        ];
    }

    /**
     * Format hospital data including stock summary.
     *
     * @return array<string, mixed>
     */
    protected function formatHospitalStock(Hospital $hospital): array
    {
        return [
            'id' => $hospital->id,
            'name' => $hospital->name,
            'email' => $hospital->email,
            'address' => $hospital->address,
            'phone' => $hospital->phone,
            'image' => $hospital->image,
            'latitude' => $hospital->latitude,
            'longitude' => $hospital->longitude,
            'stock_summary' => $this->formatStockSummary($hospital),
        ];
    }

    /**
     * Aggregate stock levels from hospital blood bags.
     *
     * @return array<string, mixed>
     */
    protected function formatStockSummary(Hospital $hospital): array
    {
        $bags = $hospital->bloodBags;

        $totalBags = $bags->count();
        $totalVolume = (float) $bags->sum('quantity');

        $byGroup = [];
        $validGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        foreach ($validGroups as $group) {
            $groupBags = $bags->where('blood_group', $group);
            $byGroup[$group] = [
                'bags' => $groupBags->count(),
                'volume' => (float) $groupBags->sum('quantity'),
            ];
        }

        return [
            'total_bags' => $totalBags,
            'total_volume_ml' => $totalVolume,
            'by_group' => $byGroup,
        ];
    }
}
