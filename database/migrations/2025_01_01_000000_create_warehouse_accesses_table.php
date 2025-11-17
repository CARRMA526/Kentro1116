<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('warehouse_accesses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('warehouse_id')->constrained()->cascadeOnUpdate()->nullOnDelete()->nullable();
            $table->string('environment', 30); // Produccion | TEST | Desarrollo
            $table->string('url', 500);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['warehouse_id', 'environment']);
            $table->index('name');
        });
    }

    public function down(): void {
        Schema::dropIfExists('warehouse_accesses');
    }
};
