<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('lesson_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('duration_minutes')->default(100);
            $table->unsignedTinyInteger('tolerance_max')->default(5);
            $table->boolean('shop_visible')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_groups');
    }
};
