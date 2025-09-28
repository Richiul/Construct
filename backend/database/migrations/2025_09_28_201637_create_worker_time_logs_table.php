<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('worker_time_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_assignment_id')->constrained()->onDelete('cascade');
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->foreignId('worker_id')->constrained('users');
            $table->foreignId('task_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamp('start_time');
            $table->timestamp('end_time')->nullable();
            $table->integer('break_minutes')->default(0);
            $table->decimal('total_hours', 8, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->timestamps();
            
            $table->index(['worker_id', 'start_time']);
            $table->index(['project_id', 'start_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('worker_time_logs');
    }
};
