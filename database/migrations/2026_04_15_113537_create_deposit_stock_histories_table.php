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
        Schema::create('deposit_stock_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deposit_id')->constrained('deposits')->onDelete('cascade');
            $table->date('record_date');
            $table->decimal('total_stock', 15, 2)->default(0);
            $table->json('compartment_stocks')->nullable(); // Détail par compartiment/produit
            $table->timestamps();

            $table->unique(['deposit_id', 'record_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposit_stock_histories');
    }
};
