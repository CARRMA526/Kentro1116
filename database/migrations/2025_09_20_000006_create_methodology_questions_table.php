<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('methodology_questions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();                     // ej: Q-UNC-01
            $table->string('section_code', 16)->nullable();      // ej: UNC
            $table->string('section_name', 190)->nullable();
            $table->string('help', 500)->nullable();
            $table->text('text');                                 // enunciado
            $table->enum('type',['boolean','single_4','single_6','text','number']);
            $table->boolean('is_active')->default(true);
            $table->json('logic')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('methodology_questions');
    }
};
