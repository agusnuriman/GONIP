<?php

namespace Database\Factories;

use App\Models\ExamGroup;
use App\Models\ExamGroupUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamGroupUser>
 */
class ExamGroupUserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'exam_group_id' => ExamGroup::factory(),
            'user_id' => User::factory(),
            'source' => 'manual',
            'granted_at' => now(),
            'expires_at' => now()->addDays(30),
        ];
    }
}
