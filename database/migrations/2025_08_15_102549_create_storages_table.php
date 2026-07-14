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
        Schema::create('storages', function (Blueprint $table) {
            $table->id();
            $table->dateTime('storage_date');
            $table->integer('quantity');
            $table->integer('remaining_quantity')->default(0);
            $table->integer('status')->nullable();

            $table->foreignId('loading_id')
                ->nullable()
                ->constrained('loadings')
                ->onDelete('cascade');

            $table->foreignId('deposit_id')
                ->nullable()
                ->constrained('deposits')
                ->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('storages');
    }
};
