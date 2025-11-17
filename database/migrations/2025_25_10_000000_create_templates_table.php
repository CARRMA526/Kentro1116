<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('templates', function (Blueprint $table) {
            $table->id();

            // Identificación
            $table->string('code')->unique();                 // Código único del template
            $table->foreignId('warehouse_id')                 // Almacén (maestro o instancia)
                  ->constrained('warehouses')
                  ->cascadeOnUpdate()
                  ->restrictOnDelete();

            // Datos principales
            $table->string('name');
            $table->text('description')->nullable();

            // Estado y versión
            $table->enum('status', ['draft', 'active', 'archived'])->default('draft');
            $table->unsignedInteger('version')->default(1);

            // Trazabilidad de usuarios
            $table->foreignId('created_by')->nullable()
                  ->constrained('users')
                  ->nullOnDelete()
                  ->cascadeOnUpdate();
            $table->foreignId('modified_by')->nullable()
                  ->constrained('users')
                  ->nullOnDelete()
                  ->cascadeOnUpdate();

            // Métrica de completitud
            $table->decimal('completeness_percentage', 5, 2)->default(0); // 0.00 - 100.00

            // Notas en JSON: [{user_id, note, created_at}]
            $table->json('notes')->nullable();

            $table->timestamps();

            // Índices útiles para filtros del dashboard
            $table->index(['warehouse_id', 'status']);
            $table->index('version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('templates');
    }
};
