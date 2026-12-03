<?php

namespace Database\Factories;

use App\Models\ExamGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamGroup>
 */
class ExamGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'lesson_category_id' => null,
            'duration_minutes' => 100,
            'tolerance_max' => 5,
            'shop_visible' => false,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }
}
