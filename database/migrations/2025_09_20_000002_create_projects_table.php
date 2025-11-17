<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            // Identidad y metadatos base
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('slug')->unique();                     // para rutas limpias
            $table->string('code')->unique();                     // YYYYMMDD-nombre-sufijo

            // Relaciones principales
            $table->foreignId('owner_id')->constrained('users');        // creador
            $table->foreignId('project_lead_id')->constrained('users'); // director del proyecto

            // Tipo (catálogo)
            $table->foreignId('project_type_id')->nullable()->constrained('project_types');

            // Estado y prioridad
            $table->string('status')->nullable();
            $table->string('priority')->nullable(); 
            // ['Creado','planned','in_progress','on_hold','closed','cancelled'])->default('created');
            //$table->enum('priority', ['low','medium','high','critical'])->default('low');

            // Fechas clave
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();

            // Complejidad y experiencia del equipo
            // porcentajes para el modelo híbrido  complejidad
            $table->unsignedTinyInteger('complexity_pct')->default(0); // 0–100
            $table->string('team_experience')->nullable(); 
            //$table->enum('team_experience', ['Ninguna','Baja','Media','Alta','expertos'])->default('none');

            // Contexto (contingencias mínimas para el modelo híbrido)
            // nivel de incertidumbre, complejidad, presión regulatoria y presión de integración
            $table->enum('uncertainty_level', ['Ninguna','Baja','Media','Alta','Crítica'])->default('Ninguna');
            $table->enum('complexity_level',  ['Ninguna','Baja','Media','Alta','Crítica'])->default('Ninguna');
            $table->enum('regulatory_pressure', ['Ninguna','Baja','Media','Alta','Crítica'])->default('Ninguna');
            $table->enum('integration_pressure', ['Ninguna','Baja','Media','Alta','Crítica'])->default('Ninguna');

            // Operativos para el índice
            $table->unsignedTinyInteger('progress_pct')->default(0); // barra en cards
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            // Índices útiles
            $table->index(['status', 'priority']);
            $table->index(['project_lead_id']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
