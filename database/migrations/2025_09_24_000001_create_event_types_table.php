<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('event_types', function (Blueprint $t) {
      $t->id();
      $t->string('key')->unique();          // p.ej. incident.created
      $t->string('name');
      $t->text('description')->nullable();
      $t->timestamps();
    });
  }
  public function down(): void { Schema::dropIfExists('event_types'); }
};
