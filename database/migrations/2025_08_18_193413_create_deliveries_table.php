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
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('uuid');
            $table->string('code')->nullable();
            $table->dateTime('date_delivery')->nullable();
            $table->string('vehicle')->nullable();
            $table->string('product')->nullable();
            $table->string('customer')->nullable();
            $table->integer('quantity')->default(0);
            $table->integer('delivery_quantity')->default(0);
            $table->integer('missing')->default(0);
            $table->text('description')->nullable();
            $table->foreignId('item_id')
                ->nullable()
                ->constrained('items')
                ->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
