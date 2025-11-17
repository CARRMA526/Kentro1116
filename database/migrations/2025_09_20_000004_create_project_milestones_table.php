<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // tabla de etapas del proyecto 
        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->enum('status', ['Pendiente', 'En Progreso', 'En pruebas','Retrasada',  'Completado', 'Cancelado'])->default('Pendiente');
             $table->unsignedInteger('sequence')->nullable();
            $table->unsignedTinyInteger('weight_pct')->default(0); // opcional para ponderar % avance
            $table->timestamps();

            $table->index(['project_id','status','sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestones');
    }
};
