<?php

namespace Database\Seeders;

use App\Models\Operation\Deposit;
use App\Models\Exploitation\Provider;
use Illuminate\Database\Seeder;

class DepositSeeder extends Seeder
{
    public function run(): void
    {
        if (Provider::query()->count() === 0) {
            $this->call(ProviderSeeder::class);
        }

        Deposit::factory()
            ->count(10)
            ->recycle(Provider::all())
            ->create();
    }
}
