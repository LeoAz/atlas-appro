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
        Schema::create('storage_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('code');
            $table->dateTime('date_voucher');
            $table->foreignId('storage_id')
                ->nullable()
                ->constrained('storages')
                ->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('storage_vouchers');
    }
};
