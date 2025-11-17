<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_contacts', function (Blueprint $table) {
            $table->id();

            // Herramienta (FK a tools)
            $table->foreignId('tool_id')
                ->constrained('tools')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // Nivel 1..4
            $table->unsignedTinyInteger('level'); // 1,2,3,4

            // Datos del contacto
            $table->string('name', 120);
            $table->string('role_title', 120); // cargo
            $table->string('email', 180);
            $table->string('phone', 40)->nullable();
            $table->text('description')->nullable();

            // Auditoría simple
            $table->foreignId('created_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Índices útiles
            $table->index(['tool_id', 'level', 'warehouse_id']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_contacts');
    }
};
