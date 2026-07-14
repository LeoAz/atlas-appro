<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Sale;

use App\Enums\SaleType;
use App\Models\Sale\Sale;
use App\Models\Sale\Item;
use App\Models\Exploitation\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Form;

class ProformaForm extends Form
{
    public ?Sale $sale = null;

    #[Validate('required|date')]
    public ?string $sale_date = null;

    #[Validate('required|exists:clients,id', as: 'client')]
    public ?int $client_id = null;

    #[Validate('required|numeric|min:0')]
    public float $sale_total = 0;

    #[Validate('array')]
    public array $items = [];

    public function setSale(?Sale $sale = null): void
    {
        $this->sale = $sale;

        if ($sale) {
            $this->fill([
                'sale_date' => $sale->sale_date->toDateString(),
                'client_id' => $sale->client_id,
                'sale_total' => $sale->sale_total,
            ]);

            $this->items = $sale->items->map(fn($i) => [
                'id'         => $i->id,
                'product_id' => (string) ($i->product_id ?? ''),
                'quantity'   => (float)$i->quantity,
                'unit_price' => (float)$i->unit_price,
                'total_price'=> (float)$i->total_price,
            ])->toArray();
        } else {
            $this->reset();
            $this->sale_date = now()->toDateString();
            $this->sale_total = 0;
            $this->items = [];
        }
    }

    public function addItem(): void
    {
        $this->items[] = [
            'product_id' => '',
            'quantity'   => 1,
            'unit_price' => 0,
            'total_price'=> 0,
            'is_new'     => true,
        ];
    }

    public function removeItem(int $index): void
    {
        if (isset($this->items[$index]['id'])) {
            $this->items[$index]['_delete'] = true;
        } else {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function store(): Sale
    {
        $this->validate();

        $this->sale_total = collect($this->items)
            ->reject(fn($i) => isset($i['_delete']))
            ->sum(function($i) {
                return (float)($i['quantity'] ?? 0) * (float)($i['unit_price'] ?? 0);
            });

        return DB::transaction(function () {
            $sale = Sale::create([
                'uuid' => (string) Str::uuid(),
                'code' => 'PROF-' . now()->format('Ymd-His'),
                'type' => SaleType::PROFORMA->value,
                'sale_date' => $this->sale_date,
                'client_id' => $this->client_id,
                'sale_total' => $this->sale_total,
                'sale_status' => \App\Enums\SaleStatus::OPENED->value,
            ]);

            foreach ($this->items as $itemData) {
                if (isset($itemData['_delete'])) continue;

                $sale->items()->create([
                    'product_id' => $itemData['product_id'] ?: null,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'total_price' => (float)$itemData['quantity'] * (float)$itemData['unit_price'],
                ]);
            }

            return $sale;
        });
    }

    public function update(): Sale
    {
        $this->validate();

        $this->sale_total = collect($this->items)
            ->reject(fn($i) => isset($i['_delete']))
            ->sum(function($i) {
                return (float)($i['quantity'] ?? 0) * (float)($i['unit_price'] ?? 0);
            });

        return DB::transaction(function () {
            $this->sale->update([
                'sale_date' => $this->sale_date,
                'client_id' => $this->client_id,
                'sale_total' => $this->sale_total,
            ]);

            foreach ($this->items as $itemData) {
                if (isset($itemData['_delete']) && isset($itemData['id'])) {
                    Item::find($itemData['id'])->delete();
                    continue;
                }

                if (isset($itemData['id'])) {
                    Item::find($itemData['id'])->update([
                        'product_id' => $itemData['product_id'] ?: null,
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $itemData['unit_price'],
                        'total_price' => (float)$itemData['quantity'] * (float)$itemData['unit_price'],
                    ]);
                } else {
                    $this->sale->items()->create([
                        'product_id' => $itemData['product_id'] ?: null,
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $itemData['unit_price'],
                        'total_price' => (float)$itemData['quantity'] * (float)$itemData['unit_price'],
                    ]);
                }
            }

            return $this->sale->fresh();
        });
    }
}
