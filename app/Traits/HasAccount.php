<?php

namespace App\Traits;

use App\Models\Exploitation\ClientAccount;
use App\Models\Exploitation\ClientAdvance;
use App\Models\Sale\Payment;
use Illuminate\Support\Str;

trait HasAccount
{
    public function addAdvance(float $amount, string $date, ?string $reason = null, ?string $notes = null)
    {
        return \DB::transaction(function () use ($amount, $date, $reason, $notes) {
            $advance = $this->advances()->create([
                'uuid' => (string) Str::uuid(),
                'amount' => $amount,
                'advance_date' => $date,
                'reason' => $reason,
                'notes' => $notes,
            ]);

            $this->refreshBalance();

            return $advance;
        });
    }

    public function payInvoice(\App\Models\Sale\Sale $sale)
    {
        if ($sale->sale_status === \App\Enums\SaleStatus::PAID->value) {
            return false;
        }

        $amountToPay = $sale->sale_remaining > 0 ? $sale->sale_remaining : $sale->sale_total;

        // Le client doit avoir un solde négatif (l'entreprise lui doit) suffisant pour payer.
        // Puisque $this->balance est ce que le client DOIT, s'il a un crédit, balance < 0.
        // Exemple: balance = -1000 (crédit de 1000), amountToPay = 500. On peut payer.
        // Si balance = 100 (le client doit 100), il n'a pas de crédit.
        if ($this->balance > -$amountToPay) {
            throw new \Exception("Solde insuffisant pour payer cette facture.");
        }

        return \DB::transaction(function () use ($sale, $amountToPay) {
            $sale->update([
                'payment' => $sale->payment + $amountToPay,
                'sale_remaining' => 0,
                'sale_status' => \App\Enums\SaleStatus::PAID->value,
            ]);

            // On diminue ce que le client doit (on ajoute un montant négatif au solde positif, ou on augmente le crédit)
            $this->updateBalance(-$amountToPay);

            return true;
        });
    }

    public function addPayment(float $amount, string $date, string $method = 'Espèces', ?string $reference = null, ?string $notes = null)
    {
        return \DB::transaction(function () use ($amount, $date, $method, $reference, $notes) {
            $payment = Payment::create([
                'uuid' => (string) Str::uuid(),
                'client_id' => $this->id,
                'amount' => $amount,
                'payment_date' => $date,
                'payment_method' => $method,
                'reference' => $reference,
                'notes' => $notes,
            ]);

            // Un paiement reçu diminue ce que le client doit.
            $this->updateBalance(-$amount);

            return $payment;
        });
    }

    public function updateBalance(float $amount)
    {
        $account = $this->account()->firstOrCreate([], ['balance' => 0]);
        $account->increment('balance', $amount);
        return $account;
    }

    /**
     * Calcule et met à jour le solde du compte client.
     * Le solde = (Somme des factures impayées) - (Somme des avances clients).
     * Positif : le client doit à l'entreprise.
     * Négatif : l'entreprise doit au client.
     */
    public function refreshBalance(): void
    {
        $totalSales = $this->sales()->sum('sale_total');
        $totalAdvances = $this->advances()->sum('amount');
        $totalPayments = $this->payments()->sum('amount');
        $totalResets = $this->balanceResets()->sum('amount_before');

        // Solde initial stocké directement dans le modèle client
        $initialBalance = $this->initial_balance ?? 0;

        $account = $this->account()->firstOrCreate([], ['balance' => 0]);

        // Le solde est ajusté par les réinitialisations.
        // Si on reset un solde de 1000, on enregistre 1000 dans amount_before.
        // Pour que le nouveau solde soit 0, on doit soustraire ces 1000 du calcul.
        $newBalance = $initialBalance + $totalSales - ($totalAdvances + $totalPayments + $totalResets);

        $account->update(['balance' => $newBalance]);
    }

    public function resetBalance(string $date, string $reason): void
    {
        \DB::transaction(function () use ($date, $reason) {
            $currentBalance = $this->balance;

            if ($currentBalance == 0) {
                return;
            }

            $this->balanceResets()->create([
                'amount_before' => $currentBalance,
                'reset_date' => $date,
                'reason' => $reason,
            ]);

            $this->refreshBalance();
        });
    }
}
