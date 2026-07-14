<?php

namespace Database\Seeders;

use App\Models\Exploitation\Provider;
use Illuminate\Database\Seeder;

class ProviderSeeder extends Seeder
{
    public function run(): void
    {
        Provider::factory()->count(20)->create();
    }
}
