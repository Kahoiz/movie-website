<?php

namespace Database\Factories;

use App\Enums\MediaType;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WishlistItem>
 */
class WishlistItemFactory extends Factory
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
            // Unique so building several items for one user can't trip the unique index.
            'tmdb_id' => fake()->unique()->numberBetween(1, 999999),
            'media_type' => fake()->randomElement(MediaType::cases()),
        ];
    }

    /**
     * Indicate that the saved title is a movie.
     */
    public function movie(): static
    {
        return $this->state(['media_type' => MediaType::Movie]);
    }

    /**
     * Indicate that the saved title is a series.
     */
    public function series(): static
    {
        return $this->state(['media_type' => MediaType::Tv]);
    }
}
