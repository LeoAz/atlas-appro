<?php

namespace Database\Seeders;

use App\Models\Appro\Removal;
use App\Models\Appro\Loading;
use Illuminate\Database\Seeder;

class RemovalSeeder extends Seeder
{
    public function run(): void
    {
        if (Loading::query()->count() === 0) $this->call(LoadingSeeder::class);

        Removal::factory()
            ->count(300)
            ->recycle(Loading::all())
            ->create();
    }
}
