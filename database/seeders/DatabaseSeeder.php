<?php

namespace Database\Seeders;

use Database\Seeders\Sale\PaymentSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Administration
            OrganisationSeeder::class,
            // Users
            UserSeeder::class,

            // Core catalog data
            ProviderSeeder::class,
            ProductSeeder::class,
            ClientSeeder::class,
            VehicleSeeder::class,

            // Operation structure
            DepositSeeder::class,
            CompartementSeeder::class,
            InventorieSeeder::class,

            // Appro (purchases and stocks)
            PurchaseSeeder::class,
            PurchaseVoucherSeeder::class,
            LoadingSeeder::class,
            StorageSeeder::class,
            StorageVoucherSeeder::class,
            RemovalSeeder::class,

            // Sales flow (Sales, Items, Deliveries)
            SaleSeeder::class,
            ItemSeeder::class,
            DeliverySeeder::class,
            PaymentSeeder::class,
        ]);
    }
}
