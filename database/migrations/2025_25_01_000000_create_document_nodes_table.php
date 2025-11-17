<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_nodes', function (Blueprint $table) {
            $table->id();

            // Pertenencia
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('document_nodes')->nullOnDelete();

            // Nodo
            $table->enum('type', ['folder', 'file']);
            $table->string('name', 255);
            $table->string('path', 1024);

            // Solo aplica para archivos
            $table->string('mime', 191)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum', 64)->nullable(); // sha256

            // Trazabilidad
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->unique(['project_id','path']);                 // un path único por proyecto
            $table->index(['project_id','parent_id','type']);      // navegación rápida por árbol
            $table->index(['project_id','parent_id','name']);      // búsqueda por nombre en una carpeta
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_nodes');
    }
};
