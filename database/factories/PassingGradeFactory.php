<?php

namespace Database\Factories;

use App\Models\PassingGrade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PassingGrade>
 */
class PassingGradeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'year' => (int) date('Y'),
            'track' => 'umum',
            'twk_min' => 65,
            'tiu_min' => 80,
            'tkp_min' => 166,
            'total_min' => 311,
            'source_rule' => 'KepmenPANRB 674/2026',
        ];
    }
}
