<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passing_grades', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('track', 20)->default('umum');
            $table->unsignedSmallInteger('twk_min')->nullable();
            $table->unsignedSmallInteger('tiu_min')->nullable();
            $table->unsignedSmallInteger('tkp_min')->nullable();
            $table->unsignedSmallInteger('total_min');
            $table->string('source_rule')->nullable();
            $table->timestamps();

            $table->unique(['year', 'track']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passing_grades');
    }
};
