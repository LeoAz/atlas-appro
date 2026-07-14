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
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('uuid')->constrained('clients')->onDelete('cascade');
            $table->unsignedBigInteger('sale_id')->nullable()->change();
            $table->decimal('amount', 15, 2)->change();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('payment', 15, 2)->default(0)->change();
            $table->decimal('sale_remaining', 15, 2)->default(0)->change();
            $table->decimal('sale_total', 15, 2)->default(0)->change();
            $table->decimal('unit_price', 15, 2)->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->bigInteger('payment')->change();
            $table->bigInteger('sale_remaining')->change();
            $table->bigInteger('sale_total')->change();
            $table->bigInteger('unit_price')->change();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->unsignedBigInteger('sale_id')->nullable(false)->change();
            $table->bigInteger('amount')->change();
        });
    }
};
