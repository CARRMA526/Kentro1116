<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_modules', function (Blueprint $table) {
            $table->id();

            // Relación al template
            $table->foreignId('template_id')
                ->constrained('templates')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // Identificación
            $table->string('code', 100);           // código del módulo dentro del template
            $table->string('name', 255);

            // Detalle
            $table->text('description')->nullable();

            // Estado del módulo
            // Valores pedidos: Apagado, Prendido, Modificado, No instalado
            $table->enum('status', ['Apagado', 'Prendido', 'Modificado', 'No instalado'])->default('Apagado');

            // Imagen/foto del módulo (ruta o URL)
            $table->string('photo_path')->nullable();

            // Adjuntos y pruebas (estructura libre)
            // attachments: [{user_id, filename, url, description, version, notes:[{user_id, note, created_at}]}]
            $table->json('attachments')->nullable();
            // tests: [{user_id, filename, url, description, version}]
            $table->json('tests')->nullable();

            // Notas a nivel de módulo
            // notes: [{user_id, note, created_at}]
            $table->json('notes')->nullable();

            // Trazabilidad de usuarios
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('modified_by')->nullable()
                ->constrained('users')->nullOnDelete()->cascadeOnUpdate();

            $table->timestamps();

            // Índices
            $table->unique(['template_id', 'code']);   // no repetir code dentro del mismo template
            $table->index('code');                     // búsqueda rápida por code
            $table->index('status');                   // filtros por estado
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_modules');
    }
};
