<?php

namespace Database\Seeders;

use App\Models\Appro\Storage;
use App\Models\Appro\StorageVoucher;
use Illuminate\Database\Seeder;

class StorageVoucherSeeder extends Seeder
{
    public function run(): void
    {
        if (Storage::query()->count() === 0) {
            $this->call(StorageSeeder::class);
        }

        Storage::query()->pluck('id')->each(function ($storageId) {
            StorageVoucher::query()->firstOrCreate(
                ['storage_id' => $storageId],
                StorageVoucher::factory()->make(['storage_id' => $storageId])->toArray()
            );
        });
    }
}
