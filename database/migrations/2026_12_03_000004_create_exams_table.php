<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_category_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('section_no');
            $table->string('title');
            $table->unsignedInteger('questions_count')->default(0);
            $table->unsignedInteger('seconds_per_question')->nullable();
            $table->timestamps();

            $table->unique(['exam_group_id', 'section_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
