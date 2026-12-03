<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Review final: hasil lama harus tetap terbaca walau bank soal / ambang berubah.
 * Snapshot soal per jawaban + snapshot ambang per grade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->json('threshold_snapshot')->nullable();
        });

        Schema::table('grade_answers', function (Blueprint $table) {
            $table->json('question_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn('threshold_snapshot');
        });

        Schema::table('grade_answers', function (Blueprint $table) {
            $table->dropColumn('question_snapshot');
        });
    }
};
