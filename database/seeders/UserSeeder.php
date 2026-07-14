<?php

namespace Database\Seeders;

use App\Models\Administration\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure a deterministic admin/test account exists
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'pseudo' => 'admin',
                'jobtitle' => 'Administrator',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Seed additional random users if needed
        $desiredTotal = 10;
        $current = User::query()->count();
        if ($current < $desiredTotal) {
            User::factory()->count($desiredTotal - $current)->create();
        }
    }
}
