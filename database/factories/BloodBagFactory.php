<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BloodBag;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodBag>
 */
class BloodBagFactory extends Factory
{
    protected $model = BloodBag::class;

    public function definition(): array
    {
        return [
            'blood_group' => $this->faker->randomElement(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
            'date_taken' => null,
            'date_collected' => now()->toDateString(),
            'quantity' => 500.00,
            'available' => true,
            'donor_id' => User::factory(),
            'hospital_id' => null,
            'blood_bank_id' => null,
        ];
    }
}
