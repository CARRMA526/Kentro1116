<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('case_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_ticket_id')
                  ->constrained('case_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')                 // usuario que interactuó
                  ->constrained('users')->cascadeOnDelete();
            $table->text('body');                        // texto
            $table->timestampTz('interacted_at')->useCurrent(); // fecha y hora
            $table->timestamps();
            $table->softDeletes();

            $table->index(['case_ticket_id','interacted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_interactions');
    }
};