<?php

namespace Database\Factories;

use App\Models\Caste;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Caste>
 */
class CasteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Community '.fake()->unique()->word(),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
