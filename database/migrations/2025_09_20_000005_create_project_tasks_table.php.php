<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            // Relaciones base
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('project_milestones')->cascadeOnDelete();

            // Propiedades principales
            $table->string('title');
            $table->string('slug')->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('type')->nullable();

            // Estados y prioridad (coherencia con el resto del sistema)
            $table->enum('status', ['Pendiente','En Progreso','En pruebas','Retrasada','Cancelada','Completada'])->default('Pendiente');
            $table->enum('priority', ['Baja','Media','Alta','Crítica'])->default('Media');

            // Asignaciones
            
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();

            // Planificación
            $table->date('start_date')->nullable();
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('planned_at')->nullable();   
            $table->timestamp('completed_at')->nullable();

            // Seguimiento
            $table->unsignedTinyInteger('progress_pct')->default(0); // 0..100
            $table->unsignedSmallInteger('weight')->default(1);

            // Orden / secuencia (para backlog y dependencias)
            $table->unsignedInteger('sort')->default(0)->index();
            $table->unsignedInteger('sequence')->nullable();
            

            // Metadatos útiles
            $table->boolean('ready_for_calendar')->default(false)->index();
            $table->json('tags')->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Índices compuestos para filtros habituales
            $table->index(['project_id','status']);
            $table->index(['project_id','milestone_id','sequence']);
            
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_tasks');
    }
};
