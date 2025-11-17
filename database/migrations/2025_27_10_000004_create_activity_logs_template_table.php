<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs_template', function (Blueprint $table) {
            $table->id();

            // Quién ejecuta
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Contexto de template
            $table->foreignId('template_id')
                ->nullable()
                ->constrained('templates')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Contexto de módulo
            $table->foreignId('module_id')
                ->nullable()
                ->constrained('template_modules')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Acción realizada (crear, actualizar, eliminar, clonar, adjuntar, probar, etc.)
            $table->string('accion', 100);

            // Detalle opcional
            $table->json('details')->nullable();

            $table->timestamps();

            // Índices
            $table->index(['template_id', 'module_id']);
            $table->index('actor_id');
            $table->index('accion');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs_template');
    }
};
