<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'lesson_category_id' => null,
            'materi' => fake()->words(2, true),
            'indikator' => null,
            'tingkat' => 'sedang',
            'tahun_acuan' => null,
            'status' => 'draft',
            'type' => 'pc',
            'stem' => fake()->sentence(10),
            'options' => [
                'A' => 'Opsi A', 'B' => 'Opsi B', 'C' => 'Opsi C',
                'D' => 'Opsi D', 'E' => 'Opsi E',
            ],
            'key' => 'A',
            'explanation' => fake()->sentence(),
            'media_path' => null,
            'created_by' => null,
        ];
    }

    public function configure(): static
    {
        // category soal mengikuti seksi induknya kalau tidak diisi eksplisit
        return $this->afterCreating(function (Question $question) {
            if ($question->lesson_category_id === null && $question->exam) {
                $question->update(['lesson_category_id' => $question->exam->lesson_category_id]);
            }
        });
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published']);
    }
}
