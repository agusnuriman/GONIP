<?php

namespace Database\Factories;

use App\Models\LessonCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonCategory>
 */
class LessonCategoryFactory extends Factory
{
    protected static array $usedCodes = [];

    public function definition(): array
    {
        do {
            $code = strtolower(fake()->unique()->lexify('???'));
        } while (isset(self::$usedCodes[$code]));
        self::$usedCodes[$code] = true;

        return [
            'name' => ucfirst($code),
            'code' => $code,
            'sort' => 0,
        ];
    }
}
