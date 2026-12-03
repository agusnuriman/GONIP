<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_group_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 30)->default('manual');
            $table->timestamp('granted_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['exam_group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_group_users');
    }
};
