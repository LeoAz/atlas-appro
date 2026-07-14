<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Operation;

use App\Models\Operation\Inventory;
use App\Models\Operation\Compartement;
use App\Models\Exploitation\Product;
use Livewire\Attributes\Validate;
use Livewire\Form;

class InventoryForm extends Form
{
    public ?Inventory $inventory = null;

    #[Validate('required|date')]
    public ?string $date_inventory = null;

    #[Validate('required|integer|exists:deposits,id')]
    public ?int $deposit_id = null;

    #[Validate('required|integer|exists:products,id')]
    public ?int $product_id = null;

    #[Validate('nullable|numeric|min:0')]
    public ?float $virtual_stock = 0;

    #[Validate('required|numeric|min:0')]
    public ?float $physical_stock = 0;

    public ?float $missing = 0;

    public function setInventory(?Inventory $inventory): void
    {
        $this->inventory = $inventory;

        if ($inventory) {
            $this->fill([
                'date_inventory' => $inventory->date_inventory->format('Y-m-d'),
                'deposit_id' => $inventory->deposit_id,
                'product_id' => $inventory->product_id,
                'virtual_stock' => $inventory->virtual_stock,
                'physical_stock' => $inventory->physical_stock,
                'missing' => $inventory->missing,
            ]);
        } else {
            $this->reset();
            $this->date_inventory = now()->format('Y-m-d');
            $this->virtual_stock = 0;
            $this->physical_stock = 0;
            $this->missing = 0;
        }
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['deposit_id', 'product_id'])) {
            if ($propertyName === 'deposit_id') {
                $this->resetProductAndStock();
            }
            $this->calculateVirtualStock();
        }

        if ($propertyName === 'physical_stock') {
            $this->calculateMissing();
        }
    }

    public function resetProductAndStock(): void
    {
        $this->product_id = null;
        $this->virtual_stock = 0;
        $this->physical_stock = 0;
        $this->missing = 0;
    }

    public function calculateVirtualStock(): void
    {
        if ($this->deposit_id && $this->product_id) {
            $compartment = Compartement::where('deposit_id', $this->deposit_id)
                ->where('product_id', $this->product_id)
                ->first();

            $this->virtual_stock = $compartment?->quantity ?? 0;
            $this->calculateMissing();

        } else {
            $this->virtual_stock = 0;
            $this->calculateMissing();
        }
    }

    public function calculateMissing(): void
    {
        $this->missing = ($this->virtual_stock ?? 0) - ($this->physical_stock ?? 0);
    }

    public function store(): Inventory
    {
        $validated = $this->validate();
        $inventory = Inventory::create($validated);
        $this->updateCompartmentStock($validated['physical_stock']);
        return $inventory;
    }

    public function update(): Inventory
    {
        $validated = $this->validate();
        $this->inventory->update($validated);
        $this->updateCompartmentStock($validated['physical_stock']);
        return $this->inventory->fresh();
    }

    private function updateCompartmentStock(float $newStock): void
    {
        if ($this->deposit_id && $this->product_id) {
            $compartment = Compartement::where('deposit_id', $this->deposit_id)
                ->where('product_id', $this->product_id)
                ->first();

            if ($compartment) {
                $compartment->update(['quantity' => $newStock]);
            }
        }
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->date_inventory = now()->format('Y-m-d');
        $this->virtual_stock = 0;
        $this->physical_stock = 0;
        $this->missing = 0;
    }

    public function getAvailableProductsProperty()
    {
        if (!$this->deposit_id) {
            return collect();
        }

        return Product::whereHas('compartments', function ($query) {
            $query->where('deposit_id', $this->deposit_id);
        })->pluck('name', 'id');
    }

    public function isEditMode(): bool
    {
        return $this->inventory !== null;
    }
}
