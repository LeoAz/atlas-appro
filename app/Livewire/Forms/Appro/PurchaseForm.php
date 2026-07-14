<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Appro;

use App\Models\Appro\Purchase;
use App\Models\Appro\PurchaseVoucher;
use App\Models\Exploitation\Product;
use App\Models\Operation\Compartement;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Form;

class PurchaseForm extends Form
{
    public ?Purchase $purchase = null;

    #[Validate('required|date')]
    public ?string $date_purchase = null;

    #[Validate('required|numeric|min:0.01')]
    public float $quantity = 0;

    #[Validate('nullable')]
    public ?float $unit_price = null;

    #[Validate('required|exists:deposits,id')]
    public ?int $deposit_id = null;

    #[Validate('required|exists:products,id')]
    public ?int $product_id = null;

    #[Validate('required|exists:providers,id')]
    public ?int $provider_id = null;

    public function setPurchase(?Purchase $purchase): void
    {
        $this->purchase = $purchase;

        if ($purchase) {
            $this->fill([
                'date_purchase' => $purchase->date_purchase->format('Y-m-d'),
                'quantity'      => $purchase->quantity,
                'unit_price'    => $purchase->unit_price,
                'deposit_id'    => $purchase->deposit_id,
                'product_id'    => $purchase->product_id,
                'provider_id'   => $purchase->provider_id,
            ]);
        } else {
            $this->reset();
            $this->date_purchase = now()->format('Y-m-d');
        }
    }

    /**
     * Appelé automatiquement par Livewire quand `product_id` change.
     */
    public function updatedProductId($value): void
    {
        $product = Product::find($value);
        $this->unit_price = $product?->unit_price ?? 0;
    }

    public function store(): Purchase
    {
        $this->validate();

        // ✅ Si le prix est vide ou 0, on le récupère depuis le produit
        if (blank($this->unit_price) || $this->unit_price == 0.0) {
            $this->unit_price = Product::find($this->product_id)?->unit_price ?? 0;
        }

        $purchase = Purchase::create([
            'date_purchase' => $this->date_purchase,
            'quantity'      => $this->quantity,
            'unit_price'    => $this->unit_price,
            'total_price'   => $this->quantity * $this->unit_price,
            'deposit_id'    => $this->deposit_id,
            'product_id'    => $this->product_id,
            'provider_id'   => $this->provider_id,
        ]);

        // Ajout dans le compartiment
        Compartement::updateOrCreate(
            ['deposit_id' => $this->deposit_id, 'product_id' => $this->product_id],
            []
        )->increment('quantity', $this->quantity);

        // Création du bon d'achat
        PurchaseVoucher::create([
            'uuid'        => (string) Str::uuid(),
            'code'        => PurchaseVoucher::generateCode(),
            'date'        => now(),
            'purchase_id' => $purchase->id,
        ]);

        return $purchase;
    }

    public function update(): Purchase
    {
        $this->validate();

        $oldQty = $this->purchase->quantity;
        $newQty = $this->quantity;

        $compartment = Compartement::updateOrCreate(
            ['deposit_id' => $this->deposit_id, 'product_id' => $this->product_id],
            []
        );

        $compartment->decrement('quantity', $oldQty);
        $compartment->increment('quantity', $newQty);

        $this->purchase->update([
            'date_purchase' => $this->date_purchase,
            'quantity'      => $this->quantity,
            'unit_price'    => $this->unit_price,
            'total_price'   => $this->quantity * $this->unit_price,
            'deposit_id'    => $this->deposit_id,
            'product_id'    => $this->product_id,
            'provider_id'   => $this->provider_id,
        ]);

        return $this->purchase->fresh();
    }
}
