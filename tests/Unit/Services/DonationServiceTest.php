<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\BloodBag;
use App\Models\Hospital;
use App\Models\User;
use App\Repositories\Contracts\BloodBagRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\DonationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Unit Test Suite for DonationService
 * Tests 90-day rest rule eligibility logic and blood bag inventory calculation.
 */
class DonationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DonationService $donationService;
    protected BloodBagRepositoryInterface $bloodBagRepository;
    protected UserRepositoryInterface $userRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bloodBagRepository = $this->app->make(BloodBagRepositoryInterface::class);
        $this->userRepository = $this->app->make(UserRepositoryInterface::class);
        $this->donationService = new DonationService(
            $this->bloodBagRepository,
            $this->userRepository
        );
    }

    /**
     * Test user with no prior donations is eligible to donate.
     */
    public function test_user_with_no_prior_donations_is_eligible(): void
    {
        $user = User::factory()->create(['last_donated' => null]);

        $isEligible = $this->donationService->isEligibleToDonate($user);

        $this->assertTrue($isEligible);
    }

    /**
     * Test user who donated 90 or more days ago is eligible to donate.
     */
    public function test_user_who_donated_90_plus_days_ago_is_eligible(): void
    {
        $user = User::factory()->create([
            'last_donated' => Carbon::now()->subDays(91)->toDateString(),
        ]);

        $isEligible = $this->donationService->isEligibleToDonate($user);

        $this->assertTrue($isEligible);
    }

    /**
     * Test user who donated less than 90 days ago is ineligible to donate.
     */
    public function test_user_who_donated_less_than_90_days_ago_is_ineligible(): void
    {
        $user = User::factory()->create([
            'last_donated' => Carbon::now()->subDays(45)->toDateString(),
        ]);

        $isEligible = $this->donationService->isEligibleToDonate($user);

        $this->assertFalse($isEligible);
    }

    /**
     * Test logging donation throws exception when user is ineligible.
     */
    public function test_log_donation_throws_exception_if_ineligible(): void
    {
        $user = User::factory()->create([
            'last_donated' => Carbon::now()->subDays(30)->toDateString(),
            'blood_group' => 'A+',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Donor must wait at least 90 days between blood donations.');

        $this->donationService->logDonation($user, [
            'blood_group' => 'A+',
            'date_collected' => Carbon::now()->toDateString(),
            'quantity' => 500,
        ]);
    }

    /**
     * Test inventory calculation for available blood bags.
     */
    public function test_calculate_inventory_summary(): void
    {
        BloodBag::factory()->create([
            'blood_group' => 'O+',
            'quantity' => 500.00,
            'available' => true,
        ]);
        BloodBag::factory()->create([
            'blood_group' => 'O+',
            'quantity' => 450.00,
            'available' => true,
        ]);
        BloodBag::factory()->create([
            'blood_group' => 'A-',
            'quantity' => 500.00,
            'available' => false, // Unavailable bag should be excluded
        ]);

        $inventory = $this->donationService->calculateInventory();

        $this->assertArrayHasKey('total_bags', $inventory);
        $this->assertArrayHasKey('total_volume_ml', $inventory);
        $this->assertArrayHasKey('by_blood_group', $inventory);

        $this->assertEquals(2, $inventory['total_bags']);
        $this->assertEquals(950.00, $inventory['total_volume_ml']);
        $this->assertEquals(2, $inventory['by_blood_group']['O+']['bags']);
        $this->assertEquals(950.00, $inventory['by_blood_group']['O+']['volume']);
    }
}
