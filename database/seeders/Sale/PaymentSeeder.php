<?php

namespace Database\Seeders\Sale;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Sale\Payment;
use App\Models\Sale\Sale;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // On récupère toutes les ventes
        $sales = Sale::all();

        if ($sales->isEmpty()) {
            // Si aucune vente n'existe, on en crée quelques-unes avec leurs paiements
            Sale::factory(10)->create()->each(function ($sale) {
                $this->createPaymentsForSale($sale);
            });
            return;
        }

        foreach ($sales as $sale) {
            $this->createPaymentsForSale($sale);
        }
    }

    /**
     * Crée des paiements pour une vente donnée en respectant le montant total.
     */
    private function createPaymentsForSale(Sale $sale): void
    {
        $totalAmount = $sale->sale_total;

        if ($totalAmount <= 0) {
            return;
        }

        // Simuler un paiement complet ou partiel
        $type = rand(1, 3);

        if ($type === 1) {
            // Paiement unique complet
            Payment::factory()->create([
                'sale_id' => $sale->id,
                'client_id' => $sale->client_id,
                'amount' => $totalAmount,
                'payment_date' => $sale->sale_date,
            ]);

            $sale->update([
                'payment' => $totalAmount,
                'sale_remaining' => 0,
            ]);
        } elseif ($type === 2) {
            // Paiements multiples
            $amount1 = (int) ($totalAmount * 0.6);
            $amount2 = $totalAmount - $amount1;

            Payment::factory()->create([
                'sale_id' => $sale->id,
                'client_id' => $sale->client_id,
                'amount' => $amount1,
                'payment_date' => $sale->sale_date,
            ]);

            Payment::factory()->create([
                'sale_id' => $sale->id,
                'client_id' => $sale->client_id,
                'amount' => $amount2,
                'payment_date' => $sale->sale_date->addDays(2),
            ]);

            $sale->update([
                'payment' => $totalAmount,
                'sale_remaining' => 0,
            ]);
        } else {
            // Paiement partiel (reste ouvert)
            $paid = (int) ($totalAmount * 0.4);

            Payment::factory()->create([
                'sale_id' => $sale->id,
                'client_id' => $sale->client_id,
                'amount' => $paid,
                'payment_date' => $sale->sale_date,
            ]);

            $sale->update([
                'payment' => $paid,
                'sale_remaining' => $totalAmount - $paid,
            ]);
        }
    }
}
