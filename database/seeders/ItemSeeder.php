<?php

namespace Database\Seeders;

use App\Models\Sale\Item;
use App\Models\Sale\Sale;
use App\Models\Appro\Loading;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure dependencies exist
        if (Sale::query()->count() === 0) $this->call(SaleSeeder::class);
        if (Loading::query()->count() === 0) $this->call(LoadingSeeder::class);

        // Seed items using factories and recycle relationships
        Item::factory()
            ->count(100)
            ->recycle(Sale::all())
            ->recycle(Loading::all())
            ->create();
    }
}
