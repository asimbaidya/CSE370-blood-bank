<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Hospital;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Hospital>
 */
class HospitalFactory extends Factory
{
    protected $model = Hospital::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company() . ' Hospital',
            'email' => $this->faker->unique()->safeEmail(),
            'password' => Hash::make('Password123!'),
            'address' => $this->faker->address(),
            'phone' => $this->faker->phoneNumber(),
            'image' => '/asset/default-hospital.png',
            'latitude' => $this->faker->latitude(),
            'longitude' => $this->faker->longitude(),
        ];
    }
}
