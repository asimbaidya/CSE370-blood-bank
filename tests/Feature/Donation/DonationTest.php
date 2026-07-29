<?php

declare(strict_types=1);

namespace Tests\Feature\Donation;

use App\Models\Hospital;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature Test Suite for Donation Endpoint
 * Tests logging blood donations, enforcing 90-day rest rule, and updating user state.
 */
class DonationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful donation logging by authenticated donor user.
     */
    public function test_eligible_donor_can_log_donation_and_updates_last_donated(): void
    {
        $user = User::factory()->create([
            'last_donated' => null,
            'blood_group' => 'B+',
        ]);

        $hospital = Hospital::factory()->create();

        $donationDate = Carbon::now()->toDateString();

        $response = $this->actingAs($user, 'web')
            ->postJson('/api/v1/donations', [
                'blood_group' => 'B+',
                'date_collected' => $donationDate,
                'quantity' => 500.00,
                'hospital_id' => $hospital->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'blood_group',
                    'date_collected',
                    'quantity',
                    'donor_id',
                    'hospital_id',
                ],
            ]);

        $this->assertDatabaseHas('blood_bags', [
            'donor_id' => $user->id,
            'blood_group' => 'B+',
            'hospital_id' => $hospital->id,
            'quantity' => 500.00,
        ]);

        // Refresh user and assert last_donated updated
        $user->refresh();
        $this->assertEquals($donationDate, $user->last_donated->toDateString());
    }

    /**
     * Test donation is rejected if user donated less than 90 days ago.
     */
    public function test_donation_rejected_if_last_donated_less_than_90_days(): void
    {
        $user = User::factory()->create([
            'last_donated' => Carbon::now()->subDays(30)->toDateString(),
            'blood_group' => 'O+',
        ]);

        $response = $this->actingAs($user, 'web')
            ->postJson('/api/v1/donations', [
                'blood_group' => 'O+',
                'date_collected' => Carbon::now()->toDateString(),
                'quantity' => 500.00,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Donor must wait at least 90 days between blood donations.',
            ]);

        $this->assertDatabaseMissing('blood_bags', [
            'donor_id' => $user->id,
        ]);
    }

    /**
     * Test unauthenticated request is blocked.
     */
    public function test_unauthenticated_user_cannot_log_donation(): void
    {
        $response = $this->postJson('/api/v1/donations', [
            'blood_group' => 'O+',
            'date_collected' => Carbon::now()->toDateString(),
            'quantity' => 500.00,
        ]);

        $response->assertForbidden();
    }
}
