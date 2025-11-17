<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('case_interaction_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_interaction_id')
                  ->constrained('case_interactions')->cascadeOnDelete();
            $table->string('disk', 50)->default('public');
            $table->string('path', 512);                // ruta en el disco
            $table->string('original_name', 255);       // nombre mostrado
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable(); // bytes
            $table->timestamps();

            $table->index('case_interaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_interaction_files');
    }
};