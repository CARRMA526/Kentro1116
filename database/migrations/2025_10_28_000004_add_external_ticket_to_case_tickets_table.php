<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('case_tickets', function (Blueprint $table) {
            $table->string('external_ticket', 100)
                  ->nullable()
                  ->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('case_tickets', function (Blueprint $table) {
            $table->dropColumn('external_ticket');
        });
    }
};
