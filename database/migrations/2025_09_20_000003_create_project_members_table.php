
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['Observador','Director de Proyecto','Key User','Redes','Product Owner','Patrocinador','Gerente de Logística',
        'Analista de Negocio','Analista de Procesos Logísticos','Arquitecto de Software','Lider de proyectos',
        'Operación logística','Lider de proyectos externo','Consultor','Especialista en Integraciones',
        'Consultor externo','Lider TI','Infraestructura','Cyberseguridad','Impresoras','Responsable de Calidad'])->default('Observador');
            $table->timestamps();

            $table->unique(['project_id','user_id']); // un miembro único por proyecto
            $table->index(['role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_members');
    }
};
