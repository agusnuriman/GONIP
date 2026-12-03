<?php

namespace Database\Factories;

use App\Models\ExamGroup;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grade>
 */
class GradeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'exam_group_id' => ExamGroup::factory(),
            'user_id' => User::factory(),
            'exam_id' => null,
            'status' => 'in_progress',
            'started_at' => now(),
            'deadline_at' => now()->addMinutes(100),
            'tolerance_left' => 5,
            'current_section' => 0,
            'sections_done' => [],
            'total_raw' => null,
            'twk_raw' => null,
            'tiu_raw' => null,
            'tkp_raw' => null,
            'verdict' => null,
            'submitted_at' => null,
        ];
    }

    public function final(): static
    {
        return $this->state(fn () => [
            'status' => 'final',
            'submitted_at' => now(),
        ]);
    }
}
