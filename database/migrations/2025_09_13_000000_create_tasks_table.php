<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->date('date');                         // fecha de la tarea
            $table->enum('status', ['todo','doing','done'])->default('todo');
            $table->date('due_date')->nullable();         // fecha límite (opcional)
            $table->unsignedInteger('position')->default(0); // orden dentro de la columna

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};