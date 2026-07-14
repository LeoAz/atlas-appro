<?php

namespace Database\Seeders;

use App\Models\Sale\Sale;
use App\Models\Exploitation\Client;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use Illuminate\Database\Seeder;

class SaleSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure dependencies exist
        if (Client::query()->count() === 0) $this->call(ClientSeeder::class);
        if (Deposit::query()->count() === 0) $this->call(DepositSeeder::class);
        if (Product::query()->count() === 0) $this->call(ProductSeeder::class);

        // Seed sales using factories and recycle relationships
        Sale::factory()
            ->count(120)
            ->recycle(Client::all())
            ->recycle(Deposit::all())
            ->recycle(Product::all())
            ->create();
    }
}
