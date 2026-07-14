<?php

namespace Database\Seeders;

use App\Models\Appro\Loading;
use App\Models\Exploitation\Vehicle;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use App\Models\Exploitation\Provider;
use Illuminate\Database\Seeder;

class LoadingSeeder extends Seeder
{
    public function run(): void
    {
        if (Vehicle::query()->count() === 0) $this->call(VehicleSeeder::class);
        if (Deposit::query()->count() === 0) $this->call(DepositSeeder::class);
        if (Product::query()->count() === 0) $this->call(ProductSeeder::class);
        if (Provider::query()->count() === 0) $this->call(ProviderSeeder::class);

        Loading::factory()
            ->count(100)
            ->recycle(Vehicle::all())
            ->recycle(Deposit::all())
            ->recycle(Product::all())
            ->recycle(Provider::all())
            ->create();
    }
}
