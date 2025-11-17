<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('case_tickets', function (Blueprint $table) {
            $table->foreignId('status_id')
                  ->nullable()
                  ->after('priority')
                  ->constrained('incident_statuses')
                  ->nullOnDelete();

            $table->index('status_id');
        });
    }

    public function down(): void
    {
        Schema::table('case_tickets', function (Blueprint $table) {
            $table->dropForeign(['status_id']);
            $table->dropColumn('status_id');
        });
    }
};
