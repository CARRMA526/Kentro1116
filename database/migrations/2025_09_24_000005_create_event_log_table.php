<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('event_log', function (Blueprint $t) {
      $t->id();
      $t->foreignId('event_type_id')->constrained()->cascadeOnDelete();
      $t->string('entity_type')->nullable(); // 'Incident', 'Task', etc (morph-like)
      $t->unsignedBigInteger('entity_id')->nullable();
      $t->jsonb('payload');                  // snapshot del evento
      $t->string('severity', 16)->nullable();// Baja|Media|Alta|Crítica
      $t->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
      $t->timestamps();

      $t->index(['event_type_id','created_at']);
      $t->index(['entity_type','entity_id']);
    });
  }
  public function down(): void { Schema::dropIfExists('event_log'); }
};