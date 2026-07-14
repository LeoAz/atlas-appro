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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('code')->unique();
            $table->string('type');
            $table->dateTime('sale_date');
            $table->integer('quantity')->nullable();
            $table->integer('unit_price')->nullable();

            $table->bigInteger('sale_total')->default(0);
            $table->bigInteger('payment')->default(0);
            $table->bigInteger('sale_remaining')->default(0);
            $table->string('sale_status')->default(\App\Enums\SaleStatus::OPENED->value);

            $table->foreignId('client_id')
                ->nullable()
                ->constrained('clients')
                ->onDelete('cascade');

            $table->foreignId('deposit_id')
                ->nullable()
                ->constrained('deposits')
                ->onDelete('cascade');

            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
