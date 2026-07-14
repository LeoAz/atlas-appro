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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->dateTime('date_order');
            $table->integer('quantity')->nullable();
            $table->bigInteger('unit_price')->nullable();
            $table->bigInteger('total_price')->nullable();

            $table->foreignId('deposit_id')
                ->nullable()
                ->constrained('deposits')
                ->onDelete('cascade');

            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->onDelete('cascade');

            $table->foreignId('provider_id')
                ->nullable()
                ->constrained('providers')
                ->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
