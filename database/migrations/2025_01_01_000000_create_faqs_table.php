<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 250);
            $table->text('answer');
            
            $table->foreignId('incident_flow_id')->nullable()->constrained('incident_flows')->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();

            // Hasta 3 imágenes por cada lado; guardamos paths públicos en JSON
            $table->json('question_images')->nullable();
            $table->json('answer_images')->nullable();
            $table->json('comments')->nullable();
            $table->string('document_path')->nullable();

            $table->boolean('is_active')->default(true);

            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['incident_flow_id', 'warehouse_id', 'is_active']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('faqs');
    }
};