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
        $tables = [
            'users',
            'organisations',
            'clients',
            'providers',
            'products',
            'vehicles',
            'deposits',
            'compartements',
            'inventories',
            'loadings',
            'removals',
            'storages',
            'storage_vouchers',
            'purchases',
            'purchase_vouchers',
            'sales',
            'items',
            'deliveries',
            'payments',
            'loading_cities',
            'deposit_stock_histories',
            'client_accounts',
            'client_advances',
            'loading_expense_motifs',
            'loading_expenses',
            'removal_vouchers',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $tableBlueprint) {
                $tableBlueprint->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'users',
            'organisations',
            'clients',
            'providers',
            'products',
            'vehicles',
            'deposits',
            'compartements',
            'inventories',
            'loadings',
            'removals',
            'storages',
            'storage_vouchers',
            'purchases',
            'purchase_vouchers',
            'sales',
            'items',
            'deliveries',
            'payments',
            'loading_cities',
            'deposit_stock_histories',
            'client_accounts',
            'client_advances',
            'loading_expense_motifs',
            'loading_expenses',
            'removal_vouchers',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $tableBlueprint) {
                $tableBlueprint->dropSoftDeletes();
            });
        }
    }
};
