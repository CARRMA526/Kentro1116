<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('notification_rules', function (Blueprint $t) {
      $t->id();
      $t->foreignId('event_type_id')->constrained()->cascadeOnDelete();
      $t->foreignId('template_id')->nullable()->constrained('email_templates')->nullOnDelete();
      $t->string('name');
      $t->boolean('is_enabled')->default(true);
      $t->jsonb('conditions')->nullable();         // { "severity":["Alta"], "warehouse":["A1"] }
      $t->string('delivery_mode', 16)->default('instant'); // instant|digest (validado por app)
      $t->jsonb('quiet_hours')->nullable();        // { "from":"22:00","to":"07:00","tz":"America/Santiago" }
      $t->integer('throttle_minutes')->default(0);
      $t->timestamps();

      $t->index(['event_type_id','is_enabled']);
    });
  }
  public function down(): void { Schema::dropIfExists('notification_rules'); }
};