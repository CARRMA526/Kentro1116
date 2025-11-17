<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
             Schema::create('training_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained('trainings')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();

            // 'video' | 'pdf'
            $table->string('kind', 16);

            // Para video: 'upload' | 'url'; para pdf siempre 'upload'
            $table->string('source', 16)->default('upload');

            // Si se sube archivo
            $table->string('media_path')->nullable();   // ej: trainings/lessons/12/videos/abc.mp4

            // Si es URL externa (youtube/vimeo)
            $table->string('media_url', 1000)->nullable();

            $table->unsignedInteger('duration_seconds')->nullable(); // opcional
            $table->unsignedInteger('position')->default(1);         // orden de la lección

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('training_lessons');
    }
};
