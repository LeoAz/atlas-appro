<?php

namespace Database\Seeders;

use App\Models\Sale\Sale;
use App\Models\Sale\Item;
use App\Models\Sale\Delivery;
use App\Models\Appro\Loading;
use Illuminate\Database\Seeder;

class DeliverySeeder extends Seeder
{
    public function run(): void
    {
        if (Sale::query()->count() === 0) {
            // Seed some sales first
            Sale::factory()->count(10)->create();
        }
        if (Loading::query()->count() === 0) {
            $this->call(LoadingSeeder::class);
        }

        // Seed items referencing sales and loadings
        if (Item::query()->count() === 0) {
            Item::factory()->count(20)->create();
        }

        // Seed deliveries referencing items
        Delivery::factory()->count(20)->create();
    }
}
