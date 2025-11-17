<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('training_lesson_progresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('training_id')->constrained()->cascadeOnDelete();
            $t->foreignId('training_lesson_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->integer('seconds_watched')->default(0);
            $t->integer('duration_seconds')->nullable();
            $t->integer('last_position_seconds')->default(0);
            $t->timestamp('first_viewed_at')->nullable();
            $t->timestamp('last_viewed_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();

            $t->unique(['training_lesson_id','user_id']);
            $t->index(['training_id','user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_lesson_progresses');
    }
};
