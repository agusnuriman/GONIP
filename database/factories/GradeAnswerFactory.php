<?php

namespace Database\Factories;

use App\Models\Grade;
use App\Models\GradeAnswer;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeAnswer>
 */
class GradeAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'grade_id' => Grade::factory(),
            'question_id' => Question::factory(),
            'answer' => 'A',
            'is_correct' => null,
        ];
    }
}
