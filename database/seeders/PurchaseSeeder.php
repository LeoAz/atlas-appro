<?php

namespace Database\Seeders;

use App\Models\Appro\Purchase;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use App\Models\Exploitation\Provider;
use Illuminate\Database\Seeder;

class PurchaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Deposit::query()->count() === 0) $this->call(DepositSeeder::class);
        if (Product::query()->count() === 0) $this->call(ProductSeeder::class);
        if (Provider::query()->count() === 0) $this->call(ProviderSeeder::class);

        Purchase::factory()
            ->count(200)
            ->recycle(Deposit::all())
            ->recycle(Product::all())
            ->recycle(Provider::all())
            ->create();
    }
}
