<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('email_templates', function (Blueprint $t) {
      $t->id();
      $t->string('key');                     // p.ej. incident.created.default
      $t->string('locale')->default('es');
      $t->string('subject');
      $t->longText('body_blade');            // Blade string (plantilla)
      $t->string('from_name')->nullable();
      $t->string('from_email')->nullable();
      $t->jsonb('variables')->nullable();    // doc/ayuda de variables
      $t->boolean('is_active')->default(true);
      $t->timestamps();

      $t->unique(['key','locale']);
    });
  }
  public function down(): void { Schema::dropIfExists('email_templates'); }
};