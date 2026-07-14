<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Sale;

use App\Enums\SaleType;
use App\Enums\LoadingStatus;
use App\Enums\VehicleStatus;
use App\Models\Sale\Delivery;
use App\Models\Sale\Sale;
use App\Models\Sale\Item;
use App\Models\Appro\Loading;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoadingSaleForm extends Form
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

    /* ---------- Helpers ---------- */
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
                'loading_id' => (string) ($i->loading_id),
                'quantity'   => (float)$i->quantity,
                'unit_price' => (float)$i->unit_price,
                'total_price'=> (float)$i->total_price,
                'missing'    => (float)($i->missing ?? 0),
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
            'loading_id' => '',
            'quantity'   => 1,
            'unit_price' => 0,
            'missing'    => 0,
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
        }
        $this->items = array_values($this->items);
    }

    public function store(): Sale
    {
        $validated = $this->validate();

        // Recompute sale_total from items for consistency
        $validated['sale_total'] = collect($this->items)
            ->reject(fn($i) => isset($i['_delete']))
            ->sum(function($i) {
                $q = (float)($i['quantity'] ?? 0);
                $m = (float)($i['missing'] ?? 0);
                $p = (float)($i['unit_price'] ?? 0);
                return ($q - $m) * $p;
            });

        $validated['uuid'] = Str::uuid();
        $validated['code'] = 'V-LOAD-' . now()->format('Ymd-His');
        $validated['type'] = SaleType::LOADING_SALE->value;

        return DB::transaction(function () use ($validated) {
            // Validate items and lock corresponding loadings for a consistent stock check
            foreach ($this->items as $item) {
                if (isset($item['_delete'])) continue;

                // Basic guards
                $quantity = (float) ($item['quantity'] ?? 0);
                $unitPrice = (float) ($item['unit_price'] ?? 0);
                $missing = (float) ($item['missing'] ?? 0);
                if ($quantity <= 0 || $unitPrice < 0 || $missing < 0 || $missing > $quantity) {
                    throw new \InvalidArgumentException('Les valeurs de l\'article sont invalides.');
                }

                if (empty($item['loading_id'])) {
                    throw new \Exception('Le chargement est manquant sur l\'une des lignes.');
                }
                $loading = Loading::where('id', $item['loading_id'])
                    ->orWhere('code', $item['loading_id'])
                    ->lockForUpdate()
                    ->first();
                if (!$loading) {
                    throw new \Exception("Le chargement (ID/Code: {$item['loading_id']}) n'existe pas ou a été supprimé.");
                }
                if ($quantity > $loading->quantity) {
                    throw new \Exception(
                        "Stock insuffisant pour le chargement « {$loading->code} ». Disponible : {$loading->quantity} L"
                    );
                }
            }

            $sale = Sale::create($validated);
            $sale->sale_remaining = $sale->sale_total - $sale->payment;
            $sale->save();

            // Ajouter au solde du client
            $sale->client->updateBalance($sale->sale_total);

            // Create items, deliveries and decrement stock
            $involvedLoadingIds = [];
            foreach ($this->items as $itemData) {
                if (isset($itemData['_delete'])) continue;

                $quantity = (float) ($itemData['quantity'] ?? 0);
                $unitPrice = (float) ($itemData['unit_price'] ?? 0);
                $missing = (float) ($itemData['missing'] ?? 0);

                if (empty($itemData['loading_id'])) {
                    throw new \Exception('Le chargement est manquant lors de la création de la ligne.');
                }
                $loading = Loading::where('id', $itemData['loading_id'])
                    ->orWhere('code', $itemData['loading_id'])
                    ->lockForUpdate()
                    ->first();
                if (!$loading) {
                    throw new \Exception("Le chargement (ID/Code: {$itemData['loading_id']}) n'existe pas.");
                }

                $item = $sale->items()->create([
                    'loading_id'  => $loading->id,
                    'quantity'    => $quantity,
                    'unit_price'  => $unitPrice,
                    'missing'     => $missing,
                    'total_price' => $unitPrice * ($quantity - $missing),
                ]);

                $loading->decrement('quantity', $quantity);
                $involvedLoadingIds[] = $loading->id;

                $this->syncDeliveryForItem($itemData, $item);
            }

            // After confirming the sale, close involved loadings and free vehicles
            $involvedLoadingIds = array_values(array_unique(array_filter($involvedLoadingIds)));
            if (!empty($involvedLoadingIds)) {
                $loadings = Loading::with('vehicle')->whereIn('id', $involvedLoadingIds)->lockForUpdate()->get();
                foreach ($loadings as $l) {
                    if ($l->quantity <= 0) {
                        $l->status = LoadingStatus::BILLED->value;
                        $l->is_closed = true;
                        $l->save();
                        if ($l->vehicle) {
                            $l->vehicle->update(['status' => VehicleStatus::AVAILABLE->value]);
                        }
                    } else {
                        $l->status = LoadingStatus::UNBILLED->value;
                        $l->is_closed = false;
                        $l->save();
                    }
                }
            }

            return $sale;
        });
    }

    public function update(): Sale
    {
        $validated = $this->validate();

        return DB::transaction(function () use ($validated) {
            // Restore stock for all existing items first (lock each related loading)
            foreach ($this->sale->items as $oldItem) {
                if ($oldItem->loading_id) {
                    $loading = Loading::whereKey($oldItem->loading_id)->lockForUpdate()->first();
                    if ($loading) {
                        // Restore previous quantities to compute remaining stock correctly
                        $loading->increment('quantity', (float) $oldItem->quantity);
                        // Reopen the loading in case it was auto-closed by the initial sale
                        $loading->is_closed = false;
                        $loading->status = LoadingStatus::UNBILLED->value;
                        $loading->save();
                    }
                }
            }

            // Process incoming items
            $involvedLoadingIds = [];
            foreach ($this->items as $itemData) {
                // Deletion of specific items
                if (isset($itemData['_delete']) && isset($itemData['id'])) {
                    $oldItem = Item::find($itemData['id']);
                    if ($oldItem) {
                        $this->deleteDeliveryForItem($oldItem);
                        $oldItem->delete();
                    }
                    continue;
                }

                // Basic guards
                $quantity = (float) ($itemData['quantity'] ?? 0);
                $unitPrice = (float) ($itemData['unit_price'] ?? 0);
                $missing = (float) ($itemData['missing'] ?? 0);
                if ($quantity <= 0 || $unitPrice < 0 || $missing < 0 || $missing > $quantity) {
                    throw new \InvalidArgumentException('Les valeurs de l\'article sont invalides.');
                }

                if (empty($itemData['loading_id'])) {
                    throw new \Exception('Le chargement est manquant lors de la mise à jour de la ligne.');
                }
                $loading = Loading::where('id', $itemData['loading_id'])
                    ->orWhere('code', $itemData['loading_id'])
                    ->lockForUpdate()
                    ->first();
                if (!$loading) {
                    throw new \Exception("Le chargement (ID/Code: {$itemData['loading_id']}) n'existe pas.");
                }
                if ($quantity > $loading->quantity) {
                    throw new \Exception(
                        "Stock insuffisant pour le chargement « {$loading->code} ». Disponible : {$loading->quantity} L"
                    );
                }

                $data = [
                    'loading_id'  => $loading->id,
                    'quantity'    => $quantity,
                    'unit_price'  => $unitPrice,
                    'missing'     => $missing,
                    'total_price' => $unitPrice * ($quantity - $missing),
                ];

                if (isset($itemData['id'])) {
                    $item = Item::find($itemData['id']);
                    $item?->update($data);
                    if (!$item) {
                        $item = $this->sale->items()->create($data);
                    }
                } else {
                    $item = $this->sale->items()->create($data);
                }

                $this->syncDeliveryForItem($itemData, $item);
                $loading->decrement('quantity', $quantity);
                $involvedLoadingIds[] = $loading->id;
            }

            // After confirming the sale, close involved loadings and free vehicles
            $involvedLoadingIds = array_values(array_unique(array_filter($involvedLoadingIds)));
            if (!empty($involvedLoadingIds)) {
                $loadings = Loading::with('vehicle')->whereIn('id', $involvedLoadingIds)->lockForUpdate()->get();
                foreach ($loadings as $l) {
                    if ($l->quantity <= 0) {
                        $l->status = LoadingStatus::BILLED->value;
                        $l->is_closed = true;
                        $l->save();
                        if ($l->vehicle) {
                            $l->vehicle->update(['status' => VehicleStatus::AVAILABLE->value]);
                        }
                    } else {
                        $l->status = LoadingStatus::UNBILLED->value;
                        $l->is_closed = false;
                        $l->save();
                    }
                }
            }

            // Recompute sale_total based on final item data
            $validated['sale_total'] = collect($this->items)
                ->reject(fn($i) => isset($i['_delete']))
                ->sum(function($i) {
                    $q = (float)($i['quantity'] ?? 0);
                    $m = (float)($i['missing'] ?? 0);
                    $p = (float)($i['unit_price'] ?? 0);
                    return ($q - $m) * $p;
                });

            $oldTotal = $this->sale->sale_total;
            $this->sale->update($validated);
            $this->sale->payment = $this->sale->payments()->sum('amount');
            $this->sale->sale_remaining = $this->sale->sale_total - $this->sale->payment;
            $this->sale->save();

            // Ajuster le solde du client (restituer l'ancien, ajouter le nouveau)
            $this->sale->client->updateBalance((float) $this->sale->sale_total - (float) $oldTotal);
            return $this->sale->fresh();
        });
    }

    private function syncDeliveryForItem(array $itemData, Item $item): void
    {
        $delivery = Delivery::firstOrNew(['item_id' => $item->id]);

        if (!$delivery->exists) {
            $delivery->uuid = Str::uuid();
            $delivery->code = 'BL-' . Str::upper(Str::random(6));
        }

        $delivery->date_delivery     = $this->sale_date;
        $delivery->vehicle           = optional($item->loading->vehicle)->registration_number;
        $delivery->product           = optional($item->loading->product)->name;
        $delivery->customer          = optional($item->sale->client)->name;
        $delivery->quantity          = $itemData['quantity'];
        $delivery->delivery_quantity = $itemData['quantity'] - ($itemData['missing'] ?? 0);
        $delivery->missing           = $itemData['missing'] ?? 0;
        $delivery->description       = null;
        $delivery->item_id           = $item->id;

        $delivery->save();
    }

    private function deleteDeliveryForItem(Item $item): void
    {
        Delivery::where('item_id', $item->id)->delete();
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->items = [];
    }

    public function isEditMode(): bool
    {
        return $this->sale !== null;
    }

    public function destroy(): void
    {
        if (!$this->sale) {
            return;
        }

        DB::transaction(function () {
            // 1. Restaurer le stock sur les chargements et les débloquer
            foreach ($this->sale->items as $item) {
                $loading = Loading::whereKey($item->loading_id)->lockForUpdate()->first();
                if ($loading) {
                    $loading->increment('quantity', (float) $item->quantity);
                    $loading->status = LoadingStatus::UNBILLED->value;
                    $loading->is_closed = false;
                    $loading->save();

                    if ($loading->vehicle) {
                        $loading->vehicle->update(['status' => VehicleStatus::AVAILABLE->value]);
                    }
                }
                // Supprimer les bons de livraison liés
                $this->deleteDeliveryForItem($item);
            }

            // 2. Mettre à jour directement le solde du client
            // (On déduit le montant de la facture supprimée du solde)
            $this->sale->client->updateBalance(-((float) $this->sale->sale_total));

            // 3. Supprimer les articles et la vente
            $this->sale->items()->delete();
            $this->sale->delete();

            $this->resetForm();
        });
    }
}
