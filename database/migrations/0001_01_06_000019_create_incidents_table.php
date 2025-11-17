<?php 

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('title');                 
            $table->text('description')->nullable(); 
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tool_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('incident_type_id')->nullable()->constrained('incident_types')->nullOnDelete();
            $table->foreignId('incident_priority_id')->nullable()->constrained('incident_priorities')->nullOnDelete();
            $table->foreignId('incident_status_id')->nullable()->constrained('incident_statuses'); 
            $table->foreignId('incident_flow_id')->nullable()->constrained('incident_flows')->nullOnDelete();
            $table->foreignId('responsible_id')->nullable()->constrained('incident_responsibles')->nullOnDelete();
            $table->timestamp('eta')->nullable();
             $table->boolean('golive')->default(false);
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('closed_reason')->nullable();
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();

            $table->json('files')->nullable();
            $table->json('comments')->nullable();


            $table->timestamps();

            $table->index(['incident_status_id', 'incident_priority_id']);
            $table->index(['warehouse_id', 'tool_id']);
            $table->index('golive');
        });
    }
    public function down(): void {
        Schema::dropIfExists('incidents');
    }

};