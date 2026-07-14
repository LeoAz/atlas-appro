<?php

namespace Database\Seeders;

use App\Models\Appro\Purchase;
use App\Models\Appro\PurchaseVoucher;
use Illuminate\Database\Seeder;

class PurchaseVoucherSeeder extends Seeder
{
    public function run(): void
    {
        if (Purchase::query()->count() === 0) {
            $this->call(PurchaseSeeder::class);
        }

        // Ensure one voucher per purchase
        Purchase::query()->pluck('id')->each(function ($purchaseId) {
            PurchaseVoucher::query()->firstOrCreate(
                ['purchase_id' => $purchaseId],
                PurchaseVoucher::factory()->make(['purchase_id' => $purchaseId])->toArray()
            );
        });
    }
}
