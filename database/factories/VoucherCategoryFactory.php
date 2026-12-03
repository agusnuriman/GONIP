<?php

namespace Database\Factories;

use App\Models\VoucherCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoucherCategory>
 */
class VoucherCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'price' => fake()->randomElement([50000, 75000, 100000, 150000]),
            'validity_days' => 30,
            'active' => true,
        ];
    }
}
