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
        Schema::create('loading_expense_motifs', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('loading_expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('motif');
            $table->decimal('amount', 15, 2);
            $table->foreignId('loading_id')->constrained('loadings')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loading_expenses');
        Schema::dropIfExists('loading_expense_motifs');
    }
};
