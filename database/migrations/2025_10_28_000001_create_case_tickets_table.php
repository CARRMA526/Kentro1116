<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('case_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();                // Ticket
            $table->string('title', 255);                         // Título
            $table->text('description')->nullable();              // Descripción
            $table->foreignId('warehouse_id')->nullable()
                  ->constrained('warehouses')->nullOnDelete();
            $table->foreignId('tool_id')->nullable()
                  ->constrained('tools')->nullOnDelete();
            $table->string('priority', 10)->default('Media');     // Baja|Media|Alta|Crítica
            $table->date('eta')->nullable();                      // ETA
            $table->foreignId('creator_id')                       // Creador
                  ->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['warehouse_id','tool_id','priority']);
        });

        // Check constraint para prioridad (PostgreSQL)
        DB::statement(
            "ALTER TABLE case_tickets
             ADD CONSTRAINT case_tickets_priority_check
             CHECK (priority IN ('Baja','Media','Alta','Crítica'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('case_tickets');
    }
};