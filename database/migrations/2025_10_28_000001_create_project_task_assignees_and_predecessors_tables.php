<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla pivote para responsables (task <-> user)
        Schema::create('project_task_assignees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_task_id')->constrained('project_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['project_task_id', 'user_id'], 'pta_task_user_unique');
            $table->index(['user_id'], 'pta_user_idx');
        });

        // Tabla pivote para predecesoras (task -> predecessor_task)
        Schema::create('project_task_predecessors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_task_id')->constrained('project_tasks')->cascadeOnDelete();
            // predecessor_task_id referencia a otra tarea dentro de project_tasks
            $table->foreignId('predecessor_task_id')->constrained('project_tasks')->cascadeOnDelete();
            // opción para tipo de dependencia (FS, SS, FF, SF) si lo necesitas en futuro
            $table->string('type')->nullable()->default('FS'); // Finish-Start por defecto
            $table->timestamps();

            $table->unique(['project_task_id', 'predecessor_task_id'], 'ptp_task_pred_unique');
            $table->index(['predecessor_task_id'], 'ptp_pred_idx');
        });
    }

    public function down(): void
    {
        Schema::table('project_task_predecessors', function (Blueprint $table) {
            //
        });
        Schema::dropIfExists('project_task_predecessors');
        Schema::dropIfExists('project_task_assignees');
    }
};