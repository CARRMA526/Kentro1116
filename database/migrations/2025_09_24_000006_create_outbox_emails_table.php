<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('outbox_emails', function (Blueprint $t) {
      $t->id();
      $t->foreignId('event_type_id')->nullable()->constrained()->nullOnDelete();
      $t->foreignId('rule_id')->nullable()->constrained('notification_rules')->nullOnDelete();
      $t->foreignId('template_id')->nullable()->constrained('email_templates')->nullOnDelete();
      $t->foreignId('event_log_id')->nullable()->constrained('event_log')->nullOnDelete();

      $t->string('to_email');
      $t->jsonb('cc')->nullable();
      $t->jsonb('bcc')->nullable();

      $t->string('subject');
      $t->longText('body_html');

      $t->string('status', 16)->default('queued');   // queued|sending|sent|delivered|bounced|failed|suppressed
      $t->string('provider', 32)->nullable();        // smtp|ses|sendgrid|mailgun...
      $t->string('provider_message_id', 128)->nullable();

      $t->integer('attempts')->default(0);
      $t->timestamp('queued_at')->nullable();
      $t->timestamp('sent_at')->nullable();
      $t->timestamp('delivered_at')->nullable();

      $t->text('last_error')->nullable();

      $t->string('dedupe_key', 64)->nullable()->index();  // para antiruido
      $t->uuid('batch_id')->nullable()->index();

      $t->timestamps();

      $t->index(['status','queued_at']);
      $t->index(['to_email','created_at']);
    });
  }
  public function down(): void { Schema::dropIfExists('outbox_emails'); }
};