<?php

namespace Database\Seeders;

use App\Models\Appro\Storage;
use App\Models\Appro\Loading;
use App\Models\Operation\Deposit;
use Illuminate\Database\Seeder;

class StorageSeeder extends Seeder
{
    public function run(): void
    {
        if (Loading::query()->count() === 0) $this->call(LoadingSeeder::class);
        if (Deposit::query()->count() === 0) $this->call(DepositSeeder::class);

        Storage::factory()
            ->count(400)
            ->recycle(Loading::all())
            ->recycle(Deposit::all())
            ->create();
    }
}
