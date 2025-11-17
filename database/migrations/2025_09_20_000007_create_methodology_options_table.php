<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('methodology_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('methodology_questions')->cascadeOnDelete();
            $table->string('key', 1);              // A..F
            $table->string('label');               // texto visible de la opción
            $table->integer('score')->nullable()->default(0);  // opcional para cálculos/alertas
            $table->integer('order')->nullable()->default(0);
            $table->timestamps();
            $table->unsignedBigInteger('next_question_id')->nullable();

            $table->unique(['question_id','key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('methodology_options');
    }
};
