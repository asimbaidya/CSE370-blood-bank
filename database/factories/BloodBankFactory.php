<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BloodBank;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodBank>
 */
class BloodBankFactory extends Factory
{
    protected $model = BloodBank::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->city() . ' Central Blood Bank',
            'image' => '/asset/bloodbank.png',
            'address' => $this->faker->address(),
            'latitude' => $this->faker->latitude(),
            'longitude' => $this->faker->longitude(),
        ];
    }
}
