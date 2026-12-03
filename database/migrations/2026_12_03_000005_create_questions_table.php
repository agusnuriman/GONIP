<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('materi')->nullable();
            $table->string('indikator')->nullable();
            $table->string('tingkat')->default('sedang');
            $table->unsignedSmallInteger('tahun_acuan')->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('type', 20)->default('pc');
            $table->text('stem');
            $table->json('options')->nullable();
            $table->char('key', 1)->nullable();
            $table->text('explanation')->nullable();
            $table->string('media_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['exam_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
