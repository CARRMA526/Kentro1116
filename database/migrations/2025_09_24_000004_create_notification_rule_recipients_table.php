<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('notification_rule_recipients', function (Blueprint $t) {
      $t->id();
      $t->foreignId('rule_id')->constrained('notification_rules')->cascadeOnDelete();
      $t->string('type', 16);                 // user|role|email|owner|assignee|team
      $t->unsignedBigInteger('ref_id')->nullable(); // user_id|role_id|team_id
      $t->string('email')->nullable();
      $t->boolean('is_cc')->default(false);
      $t->boolean('is_bcc')->default(false);
      $t->timestamps();

      $t->index(['rule_id','type']);
    });
  }
  public function down(): void { Schema::dropIfExists('notification_rule_recipients'); }
};