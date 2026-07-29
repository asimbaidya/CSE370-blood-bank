<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Search;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Search>
 */
class SearchFactory extends Factory
{
    protected $model = Search::class;

    public function definition(): array
    {
        return [
            'content' => $this->faker->sentence(),
            'blood_group' => $this->faker->randomElement(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
            'search_status' => false,
            'request_time' => now(),
            'resolve_time' => null,
            'request_by' => User::factory(),
            'resolve_by' => null,
        ];
    }
}
