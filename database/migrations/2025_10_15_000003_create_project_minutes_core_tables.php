<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ====== ACTAS ======
        Schema::create('project_minutes', function (Blueprint $table) {
            $table->id();

            // Proyecto
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();

            // Identificación
            $table->string('title');
            $table->date('minute_date')->index();
            $table->string('location')->nullable();
            $table->enum('type', ['Reunión','Control','Inicio','Cierre','Cambio','Comité','Paso a soporte','Otro'])
                  ->default('Reunión')->index();

            // Estado del documento
            $table->enum('status', ['Borrador','Pendiente aprobación','Aprobada','Archivada'])
                  ->default('Borrador')->index();

            // Roles de validación
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            // Contenido
            $table->longText('content')->nullable();     // cuerpo del acta
            $table->text('conclusions')->nullable();

            // Extras
            $table->json('tags')->nullable();
            $table->json('meta')->nullable();            // cualquier configuración adicional
            $table->boolean('from_template')->default(false);
            $table->unsignedBigInteger('template_id')->nullable()->index(); // referencia lógica (no FK dura para permitir borrar plantillas)

            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id','type','status']);
            $table->index(['project_id','minute_date']);
        });

        // ====== PARTICIPANTES ======
        Schema::create('project_minute_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_minute_id')->constrained('project_minutes')->cascadeOnDelete();

            // Interno o externo
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name')->nullable();      // obligatorio si externo
            $table->string('email')->nullable();
            $table->string('role')->nullable();      // Cliente, Supervisor, QA, Líder TI, etc.
            $table->boolean('attendance')->default(true);
            $table->string('signature_path')->nullable(); // opcional (ruta imagen de firma)

            $table->timestamps();
            $table->index(['project_minute_id','attendance']);
        });

        // ====== ACUERDOS / COMPROMISOS ======
        Schema::create('project_minute_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_minute_id')->constrained('project_minutes')->cascadeOnDelete();
            $table->text('description');
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->enum('status', ['Pendiente','En curso','Completado','Cancelado'])->default('Pendiente')->index();
            $table->json('evidence')->nullable(); // rutas o links de evidencia

            $table->timestamps();
            $table->index(['project_minute_id','status']);
        });

        // ====== ADJUNTOS ======
        Schema::create('project_minute_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_minute_id')->constrained('project_minutes')->cascadeOnDelete();

            // almacenamiento
            $table->string('disk')->default('public');
            $table->string('path');          // "minutes/2025/10/acta-123.pdf"
            $table->string('filename');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();

            $table->timestamps();
            $table->index(['project_minute_id']);
        });

        // ====== COMENTARIOS (opcional) ======
        Schema::create('project_minute_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_minute_id')->constrained('project_minutes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['project_minute_id','user_id']);
        });

        // ====== PLANTILLAS ======
        Schema::create('project_minute_templates', function (Blueprint $table) {
            $table->id();

            // Plantillas pueden ser globales o por proyecto
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();

            $table->string('name');                     // nombre visible de la plantilla
            $table->enum('type', ['Reunión','Control','Inicio','Cierre','Cambio','Comité','Paso a soporte','Otro'])->default('Reunión');
            $table->longText('content')->nullable();    // cuerpo base (markdown/HTML)
            $table->text('conclusions')->nullable();    // cierre base

            // Defaults: participantes y acuerdos sugeridos
            $table->json('default_participants')->nullable(); // [{name, role, email}]
            $table->json('default_agreements')->nullable();   // [{description, due_days_offset, responsible_role}]

            $table->boolean('is_public')->default(true); // disponible para todos los proyectos
            $table->json('tags')->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id','type','is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_minute_agreements');
        Schema::dropIfExists('project_minute_participants');
        Schema::dropIfExists('project_minute_attachments');
        Schema::dropIfExists('project_minute_comments');
        Schema::dropIfExists('project_minutes');
        Schema::dropIfExists('project_minute_templates');
    }
};
