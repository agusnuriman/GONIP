<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_groups', function (Blueprint $table) {
            $table->foreignId('active_passing_grade_id')->nullable()
                ->after('tolerance_max')
                ->constrained('passing_grades')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exam_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_passing_grade_id');
        });
    }
};
