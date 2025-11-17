<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();

            // Identidad
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();

            // Ventana de tiempo (usar timestampTz si tu DB lo soporta; en Postgres será timestamptz)
            $table->timestampTz('start_at')->index();
            $table->timestampTz('end_at')->nullable()->index();
            $table->boolean('all_day')->default(false);
            $table->string('tz', 40)->nullable(); // IANA tz (ej: America/Santiago)

            // Clasificación / visual
            $table->enum('status', ['Pendiente','En Progreso','En pruebas','Retrasada','Cancelada','Completada'])->default('Pendiente');
            $table->enum('priority', ['Baja','Media','Alta','Crítica'])->nullable();
            $table->char('color', 7)->nullable();     // #RRGGBB
            $table->enum('visibility', ['private','project','public'])->default('project');
            $table->enum('source', ['manual','task','milestone'])->default('manual');

            // Relaciones
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('project_milestones')->nullOnDelete();

            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();   // responsable del evento
            $table->foreignId('created_by_id')->constrained('users');            
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();                 // quien lo creó

            // Recurrencia y recordatorios
            $table->text('recurrence_rule')->nullable();      // RRULE sin prefijo (ej: FREQ=WEEKLY;BYDAY=MO)
            $table->json('recurrence_exceptions')->nullable(); // exdates ISO (array)
            $table->json('reminders')->nullable();            // array de offsets ISO8601 ej: ["-PT15M","-PT1H"]

            // Integraciones externas
            $table->string('external_source', 20)->nullable(); // "google","outlook", etc.
            $table->string('external_id', 100)->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Índices útiles
            $table->index(['project_id','assignee_id','status']);
            $table->index(['source','task_id','milestone_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
