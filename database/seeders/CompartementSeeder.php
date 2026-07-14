<?php

namespace Database\Seeders;

use App\Models\Operation\Compartement;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use Illuminate\Database\Seeder;

class CompartementSeeder extends Seeder
{
    public function run(): void
    {
        if (Deposit::query()->count() === 0) $this->call(DepositSeeder::class);
        if (Product::query()->count() === 0) $this->call(ProductSeeder::class);

        Compartement::factory()
            ->count(20)
            ->recycle(Deposit::all())
            ->recycle(Product::all())
            ->create();
    }
}
