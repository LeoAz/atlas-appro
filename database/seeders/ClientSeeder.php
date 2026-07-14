<?php

namespace Database\Seeders;

use App\Models\Exploitation\Client;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        Client::factory()->count(15)->create();
    }
}
