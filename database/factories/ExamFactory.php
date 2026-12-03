<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\LessonCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'exam_group_id' => ExamGroup::factory(),
            'lesson_category_id' => LessonCategory::factory(),
            'section_no' => 1,
            'title' => fake()->words(2, true),
            'questions_count' => 0,
            'seconds_per_question' => null,
        ];
    }
}
