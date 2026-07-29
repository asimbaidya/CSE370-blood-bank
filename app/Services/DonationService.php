<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BloodBag;
use App\Models\User;
use App\Repositories\Contracts\BloodBagRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Carbon\Carbon;
use InvalidArgumentException;

/**
 * Enterprise Donation Service
 * Enforces 90-day rest rule, creates blood bag records, updates user last_donated, and calculates inventory.
 */
class DonationService
{
    public function __construct(
        protected BloodBagRepositoryInterface $bloodBagRepository,
        protected UserRepositoryInterface $userRepository
    ) {}

    /**
     * Check if a donor user is eligible to donate based on the 90-day rest rule.
     */
    public function isEligibleToDonate(User $user, ?Carbon $donationDate = null): bool
    {
        if ($user->last_donated === null) {
            return true;
        }

        $targetDate = $donationDate ? $donationDate->copy()->startOfDay() : Carbon::now()->startOfDay();
        $lastDonatedDate = Carbon::parse($user->last_donated)->startOfDay();

        $daysDifference = (int) $lastDonatedDate->diffInDays($targetDate, false);

        return $daysDifference >= 90;
    }

    /**
     * Log a new blood donation.
     *
     * @param array<string, mixed> $data
     * @throws InvalidArgumentException
     */
    public function logDonation(User $user, array $data): BloodBag
    {
        $dateCollectedStr = $data['date_collected'] ?? Carbon::now()->toDateString();
        $dateCollected = Carbon::parse($dateCollectedStr);

        if (!$this->isEligibleToDonate($user, $dateCollected)) {
            throw new InvalidArgumentException('Donor must wait at least 90 days between blood donations.');
        }

        $bloodBagData = [
            'blood_group' => $data['blood_group'] ?? $user->blood_group,
            'date_collected' => $dateCollected->toDateString(),
            'quantity' => $data['quantity'] ?? 500.00,
            'available' => true,
            'donor_id' => $user->id,
            'hospital_id' => $data['hospital_id'] ?? null,
            'blood_bank_id' => $data['blood_bank_id'] ?? null,
        ];

        $bloodBag = $this->bloodBagRepository->create($bloodBagData);

        // Update donor's last_donated date
        $this->userRepository->update($user->id, [
            'last_donated' => $dateCollected->toDateString(),
        ]);

        return $bloodBag;
    }

    /**
     * Calculate summary statistics for available blood inventory.
     *
     * @return array<string, mixed>
     */
    public function calculateInventory(): array
    {
        return $this->bloodBagRepository->getInventorySummary();
    }
}
