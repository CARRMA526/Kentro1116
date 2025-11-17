<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('software_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // autor
            $table->text('body');                                           // detalle de la solicitud
            $table->string('status', 20)->default('nuevo');                 // nuevo|en_progreso|resuelto|rechazado
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete(); // quien la gestiona
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('software_requests');
    }
};