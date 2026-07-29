<?php

declare(strict_types=1);

namespace Tests\Feature\Hospital;

use App\Models\BloodBag;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature Test Suite for Hospital Directory & Inventory Stock Levels
 */
class HospitalDirectoryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test listing hospitals with blood stock levels.
     */
    public function test_can_list_hospitals_with_blood_stock_levels(): void
    {
        $user = User::factory()->create();

        $hospital1 = Hospital::factory()->create(['name' => 'General Hospital']);
        $hospital2 = Hospital::factory()->create(['name' => 'City Medical']);

        BloodBag::factory()->create([
            'hospital_id' => $hospital1->id,
            'blood_group' => 'O+',
            'quantity' => 500.00,
            'available' => true,
        ]);
        BloodBag::factory()->create([
            'hospital_id' => $hospital1->id,
            'blood_group' => 'A+',
            'quantity' => 500.00,
            'available' => true,
        ]);
        BloodBag::factory()->create([
            'hospital_id' => $hospital2->id,
            'blood_group' => 'B-',
            'quantity' => 450.00,
            'available' => true,
        ]);

        $response = $this->actingAs($user, 'web')
            ->getJson('/api/v1/hospitals');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'address',
                        'phone',
                        'stock_summary' => [
                            'total_bags',
                            'total_volume_ml',
                            'by_group',
                        ],
                    ],
                ],
            ]);

        $this->assertEquals(2, count($response->json('data')));
    }

    /**
     * Test hospital detailed view showing available blood inventory.
     */
    public function test_can_show_single_hospital_details_with_stock(): void
    {
        $user = User::factory()->create();
        $hospital = Hospital::factory()->create(['name' => 'St. Jude Hospital']);

        BloodBag::factory()->create([
            'hospital_id' => $hospital->id,
            'blood_group' => 'AB+',
            'quantity' => 500.00,
            'available' => true,
        ]);

        $response = $this->actingAs($user, 'web')
            ->getJson("/api/v1/hospitals/{$hospital->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.hospital.name', 'St. Jude Hospital')
            ->assertJsonPath('data.stock_summary.total_bags', 1);
    }
}
