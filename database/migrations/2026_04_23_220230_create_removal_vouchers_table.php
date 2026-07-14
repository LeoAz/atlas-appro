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
        Schema::create('removal_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->date('date');
            $table->string('number')->unique()->nullable();
            $table->string('provenance');
            $table->foreignId('provider_id')->constrained('providers');
            $table->decimal('volume', 15, 2)->default(0);
            $table->text('observation')->nullable();
            $table->timestamps();
        });

        Schema::create('removal_voucher_vehicle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('removal_voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
        });

        Schema::create('removal_voucher_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('removal_voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('removal_voucher_product');
        Schema::dropIfExists('removal_voucher_vehicle');
        Schema::dropIfExists('removal_vouchers');
    }
};
