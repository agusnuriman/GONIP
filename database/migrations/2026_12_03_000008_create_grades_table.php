<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('in_progress');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->integer('tolerance_left')->default(0);
            $table->unsignedTinyInteger('current_section')->default(0);
            $table->json('sections_done')->nullable();
            $table->integer('total_raw')->nullable();
            $table->integer('twk_raw')->nullable();
            $table->integer('tiu_raw')->nullable();
            $table->integer('tkp_raw')->nullable();
            $table->string('verdict', 10)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'exam_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
