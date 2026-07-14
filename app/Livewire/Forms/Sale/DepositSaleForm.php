<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Sale;

use App\Enums\SaleType;
use App\Models\Appro\Removal;
use App\Models\Sale\Sale;
use App\Models\Operation\Compartement;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;
use Livewire\Form;

class DepositSaleForm extends Form
{
    public ?Sale $sale = null;

    #[Validate('required|date')]
    public ?string $sale_date = null;

    #[Validate('required|numeric|min:1')]
    public ?float $quantity = null;

    #[Validate('required|numeric|min:0')]
    public ?float $unit_price = null;

    #[Validate('required|numeric|min:0')]
    public ?float $sale_total = null;

    public string $type = SaleType::DEPOSIT_SALE->value;

    #[Validate('required|integer|exists:clients,id', as: 'client')]
    public ?int $client_id = null;

    #[Validate('required|exists:deposits,id')]
    public ?int $deposit_id = null;

    #[Validate('required|exists:products,id')]
    public ?int $product_id = null;

    public function setSale(?Sale $sale): void
    {
        $this->sale = $sale;

        if ($sale) {
            $this->fill([
                'sale_date'  => $sale->sale_date->toDateString(),
                'quantity'   => $sale->quantity,
                'unit_price' => $sale->unit_price,
                'sale_total' => $sale->sale_total,
                'client_id'  => $sale->client_id,
                'deposit_id' => $sale->deposit_id,
                'product_id' => $sale->product_id,
            ]);
        } else {
            $this->reset();
            $this->sale_date = now()->toDateString();
        }
    }

    public function store(): Sale
    {
        $validated = $this->validate();
        $validated['quantity'] = (float) ($validated['quantity'] ?? 0);
        $validated['unit_price'] = (float) ($validated['unit_price'] ?? 0);
        $validated['sale_total'] = $validated['quantity'] * $validated['unit_price'];

        $validated['uuid'] = Str::uuid();
        $validated['code'] = 'VTE-' . now()->format('Ymd-His');
        $validated['type'] = SaleType::DEPOSIT_SALE->value;

        return DB::transaction(function () use ($validated) {
            // Vérification du stock disponible
            $compartment = Compartement::where('deposit_id', $validated['deposit_id'])
                ->where('product_id', $validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($validated['quantity'] > $compartment->quantity) {
                throw new \Exception("Stock insuffisant. Disponible : {$compartment->quantity} L.");
            }

            $sale = Sale::create($validated);
            $sale->sale_remaining = $sale->sale_total - $sale->payment;
            $sale->save();

            // Ajouter au solde du client
            $sale->client->updateBalance($sale->sale_total);

            // retrait du compartiment
            $compartment->decrement('quantity', $validated['quantity']);

            // // removal order (disabled)
             Removal::create([
                 'sale_id'    => $sale->id,
                 'date_removal' => $validated['sale_date'],
             ]);

            return $sale;
        });
    }

    public function update(): Sale
    {
        $validated = $this->validate();
        $validated['quantity'] = (float) ($validated['quantity'] ?? 0);
        $validated['unit_price'] = (float) ($validated['unit_price'] ?? 0);
        $validated['sale_total'] = $validated['quantity'] * $validated['unit_price'];
        $validated['type'] = SaleType::DEPOSIT_SALE->value;

        return DB::transaction(function () use ($validated) {
            // On récupère l'ancienne quantité pour restituer le stock
            $oldQty = $this->sale->quantity;
            $oldProduct = $this->sale->product_id;
            $oldDeposit = $this->sale->deposit_id;

            // restituer l'ancien stock
            $oldCompartment = Compartement::where('deposit_id', $oldDeposit)
                ->where('product_id', $oldProduct)
                ->lockForUpdate()
                ->firstOrFail();
            $oldCompartment->increment('quantity', $oldQty);

            // Vérification du nouveau stock
            $newCompartment = Compartement::where('deposit_id', $validated['deposit_id'])
                ->where('product_id', $validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($validated['quantity'] > $newCompartment->quantity) {
                // Remettre l'ancien stock en cas d'erreur
                $oldCompartment->decrement('quantity', $oldQty);
                throw new \Exception("Stock insuffisant. Disponible : {$newCompartment->quantity} L.");
            }

            // maj
            $oldTotal = $this->sale->sale_total;
            $this->sale->update($validated);
            $this->sale->payment = $this->sale->payments()->sum('amount');
            $this->sale->sale_remaining = $this->sale->sale_total - $this->sale->payment;
            $this->sale->save();

            // Ajuster le solde du client (restituer l'ancien, ajouter le nouveau)
            $this->sale->client->updateBalance((float) $this->sale->sale_total - (float) $oldTotal);

            // nouveau retrait
            $newCompartment->decrement('quantity', $validated['quantity']);

            return $this->sale->fresh();
        });
    }

    public function destroy(): void
    {
        $qty   = $this->sale->quantity;
        $prod  = $this->sale->product_id;
        $dep   = $this->sale->deposit_id;

        // remise en stock
        Compartement::where('deposit_id', $dep)
            ->where('product_id', $prod)
            ->increment('quantity', $qty);

        Removal::where('sale_id', $this->sale->id)->delete();
        // Restituer le solde du client
        $this->sale->client->updateBalance(-((float) $this->sale->sale_total));
        $this->sale->delete();
    }
}
