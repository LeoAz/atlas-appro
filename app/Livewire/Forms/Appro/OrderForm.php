<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Appro;

use App\Models\Appro\Order;
use App\Models\Appro\OrderVoucher;
use App\Models\Exploitation\Product;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Form;

class OrderForm extends Form
{
    public ?Order $order = null;

    #[Validate('required|date')]
    public ?string $date_order = null;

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

    public function setOrder(?Order $order): void
    {
        $this->order = $order;

        if ($order) {
            $this->fill([
                'date_order'  => $order->date_order->format('Y-m-d'),
                'quantity'    => $order->quantity,
                'unit_price'  => $order->unit_price,
                'deposit_id'  => $order->deposit_id,
                'product_id'  => $order->product_id,
                'provider_id' => $order->provider_id,
            ]);
        } else {
            $this->reset();
            $this->date_order = now()->format('Y-m-d');
        }
    }

    public function updatedProductId($value): void
    {
        $product = Product::find($value);
        $this->unit_price = $product?->unit_price ?? 0;
    }

    public function store(): Order
    {
        $this->validate();

        if (blank($this->unit_price) || $this->unit_price == 0.0) {
            $this->unit_price = Product::find($this->product_id)?->unit_price ?? 0;
        }

        $order = Order::create([
            'date_order'  => $this->date_order,
            'quantity'    => $this->quantity,
            'unit_price'  => $this->unit_price,
            'total_price' => $this->quantity * $this->unit_price,
            'deposit_id'  => $this->deposit_id,
            'product_id'  => $this->product_id,
            'provider_id' => $this->provider_id,
        ]);

        // ✅ Pas d'incrémentation de stock ici (conformément à la demande)

        // Création du bon de commande (voucher)
        OrderVoucher::create([
            'uuid'     => (string) Str::uuid(),
            'code'     => OrderVoucher::generateCode(),
            'date'     => now(),
            'order_id' => $order->id,
        ]);

        return $order;
    }

    public function update(): Order
    {
        $this->validate();

        $this->order->update([
            'date_order'  => $this->date_order,
            'quantity'    => $this->quantity,
            'unit_price'  => $this->unit_price,
            'total_price' => $this->quantity * $this->unit_price,
            'deposit_id'  => $this->deposit_id,
            'product_id'  => $this->product_id,
            'provider_id' => $this->provider_id,
        ]);

        return $this->order->fresh();
    }
}
