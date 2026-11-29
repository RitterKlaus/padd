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
            ...array_map(fn (): int => fake()->numberBetween(4, 12), array_flip(Starship::SYSTEMS)),
            ...array_map(fn (): int => fake()->numberBetween(1, 5), array_flip(Starship::DEPARTMENTS)),
            'scale' => fake()->numberBetween(3, 6),
            'power' => fake()->numberBetween(5, 12),
            'shields' => fake()->numberBetween(8, 15),
            'resistance' => fake()->numberBetween(2, 6),
        ];
    }
}
