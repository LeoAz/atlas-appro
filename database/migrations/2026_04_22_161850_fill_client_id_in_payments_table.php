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
        if (config('database.default') === 'sqlite') {
            DB::statement('UPDATE payments SET client_id = (SELECT client_id FROM sales WHERE sales.id = payments.sale_id) WHERE client_id IS NULL');
        } else {
            DB::table('payments')
                ->join('sales', 'payments.sale_id', '=', 'sales.id')
                ->whereNull('payments.client_id')
                ->update([
                    'payments.client_id' => DB::raw('sales.client_id')
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to reverse as it's a data migration
    }
};
