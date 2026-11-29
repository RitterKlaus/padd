<?php

namespace Database\Factories;

use App\Models\Starship;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Starship>
 */
class StarshipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'U.S.S. '.fake()->unique()->lastName(),
            'space_frame' => fake()->randomElement(['Constitution', 'Galaxy', 'Intrepid', 'Miranda', 'Sovereign']),
            'scale' => fake()->numberBetween(3, 6),
            'power' => fake()->numberBetween(5, 12),
            'shields' => fake()->numberBetween(8, 15),
        ];
    }
}
