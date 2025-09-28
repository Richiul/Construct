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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->text('description');
            $table->decimal('amount', 12, 2);
            $table->enum('category', ['materials', 'labor', 'equipment', 'permits', 'transportation', 'other'])->default('other');
            $table->date('expense_date');
            $table->string('receipt_path')->nullable();
            $table->string('vendor')->nullable();
            $table->string('payment_method')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_billable')->default(true);
            $table->timestamps();
            
            $table->index(['project_id', 'category']);
            $table->index('expense_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
