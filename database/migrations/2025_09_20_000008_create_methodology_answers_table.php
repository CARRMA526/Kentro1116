<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('methodology_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('methodology_questions')->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('methodology_options')->nullOnDelete();
            $table->string('option_key', 1)->nullable(); // redundante para facilitar reporting
            $table->text('answer_text')->nullable();
            $table->decimal('answer_number', 10, 2)->nullable();
            $table->boolean('answer_bool')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['project_id','question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('methodology_answers');
    }
};
