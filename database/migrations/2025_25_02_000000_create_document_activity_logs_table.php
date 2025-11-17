<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_activity_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')->constrained('projects');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('document_node_id')->nullable()->constrained('document_nodes');

            // file_uploaded, folder_created, file_downloaded, renamed, file_deleted, folder_deleted, moved, restored, etc.
            $table->string('action', 40);

            // Ej: "mi-proyecto/carpeta/sub/archivo.pdf"
            $table->string('path');
            $table->string('old_path')->nullable();   // para renombrados/movidos

            $table->json('meta')->nullable();        // {name,size,mime,...}
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(['project_id','created_at']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_activity_logs');
    }
};
