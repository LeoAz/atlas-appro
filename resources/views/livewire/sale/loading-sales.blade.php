<?php

use App\Enums\LoadingStatus;
use App\Enums\SaleType;
use App\Livewire\Forms\Sale\LoadingSaleForm;
use App\Models\Sale\Sale;
use App\Models\Appro\Loading;
use App\Models\Exploitation\Client;
use App\Models\Operation\Deposit;
use App\Models\Sale\Delivery;
use App\Models\Administration\Organisation;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    public LoadingSaleForm $form;

    public ?Sale $editing = null;
    public bool $showModal = false;
    public bool $showConfirmModal = false;
    public bool $showDeleteModal = false;
    public bool $showBulkDeleteModal = false;
    // Details modal state
    public bool $showDetailsModal = false;
    public ?Sale $detailSale = null;
    public array $detailItems = [];
    // Organisation and customer info for details modal
    public array $org = [];
    public array $customer = [];
    public ?string $qrUrl = null;

    // Delivery slip modal
    public bool $showDeliveryModal = false;
    public int $deliverySaleId = 0;
    public ?string $deliverySaleUuid = null;
    public ?string $deliverySaleCode = null;
    public array $deliveriesForModal = [];

    public int $deletingId = 0;
    public array $selected = [];
    public bool $selectAll = false;
    public ?string $filterDate = null;

    public string $search = '';
    public string $sortField = 'sale_date';
    public string $sortDirection = 'desc';

    public ?int $filterClient = null;
    public ?int $filterDeposit = null;
    public array $confirmData = [];
    // Cache léger pour éviter des requêtes dans la vue (id => [code, vehicle_reg, trailer])
    public array $loadingsById = [];

    public function mount(): void
    {
        $this->form->setSale(null);
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterClient()
    {
        $this->resetPage();
    }

    public function updatedFilterDeposit()
    {
        $this->resetPage();
    }

    public function updatedSelected()
    {
        $this->selectAll = count($this->selected) === $this->filteredQuery()->count();
    }

    public function updatedSelectAll(bool $v)
    {
        $this->selected = $v ? $this->filteredQuery()->pluck('id')->toArray() : [];
    }

    public function sortBy(string $f)
    {
        $this->sortDirection = $this->sortField === $f && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $f;
    }

    private function refreshLoadingsCache(): void
    {
        $items = $this->form->items;
        $idsOrCodes = [];
        foreach ($items as $item) {
            if (!isset($item['_delete']) && !empty($item['loading_id'])) {
                $idsOrCodes[] = (string) $item['loading_id'];
            }
        }
        $idsOrCodes = array_unique($idsOrCodes);

        if (empty($idsOrCodes)) {
            $this->loadingsById = [];
            return;
        }

        $this->loadingsById = Loading::with('vehicle')
            ->whereIn('id', $idsOrCodes)
            ->orWhereIn('code', $idsOrCodes)
            ->get()
            ->mapWithKeys(function ($l) {
                $data = [
                    'id' => $l->id,
                    'code' => $l->code,
                    'vehicle_reg' => optional($l->vehicle)->registration_number,
                    'trailer' => optional($l->vehicle)->trailer_number,
                ];
                // On indexe par ID ET par Code pour être sûr de trouver la donnée dans la vue
                return [
                    (string) $l->id => $data,
                    (string) $l->code => $data,
                ];
            })
            ->all();
    }

    public function openModal(?int $id = null)
    {
        $this->form->reset(); // Force clear before setting new data

        if ($id) {
            $this->editing = Sale::with('items.loading.vehicle', 'items.loading.product')->find($id);
            $this->form->setSale($this->editing);
        } else {
            $this->editing = null;
            $this->form->setSale(null);
        }

        $this->refreshLoadingsCache();
        $this->showModal = true;
        $this->dispatch('modal-opened');
    }

    public function openDetailsModal(int $id): void
    {
        $sale = Sale::with(['client', 'items.loading.vehicle', 'items.loading.product'])->findOrFail($id);
        $this->detailSale = $sale;

        // Prepare organisation info
        $organisation = Organisation::first();
        $this->org = [
            'name' => $organisation?->name ?? config('app.name', 'Société'),
            'address' => $organisation?->address,
            'tel' => $organisation?->tel,
            'email' => $organisation?->email,
            'logo' => $organisation?->logo
                ? 'storage/' . $organisation->logo
                : 'img/logo-color.png',
        ];

        // Prepare customer info from Client model
        $client = $sale->client;
        $this->customer = [
            'name' => $client?->name,
            'address' => $client?->address,
            'contact' => $client?->contact,
        ];

        // Build details items
        $this->detailItems = $sale->items->map(function ($i) {
            $loading = $i->loading;
            return [
                'code' => $loading?->code,
                'vehicle_reg' => optional($loading?->vehicle)->registration_number,
                'trailer' => optional($loading?->vehicle)->trailer_number,
                'product' => optional($loading?->product)->name,
                'loading_quantity' => (float)($loading?->quantity ?? 0),
                'quantity' => (float)$i->quantity,
                'missing' => (float)($i->missing ?? 0),
                'unit_price' => (float)$i->unit_price,
                'total' => (float)$i->unit_price * ((float)$i->quantity - (float)($i->missing ?? 0)),
            ];
        })->toArray();

        // Prepare QR code URL : Code / Produit / Client / quantité / Montant total
        $qrData = sprintf(
            '%s / %s / %s / %s / %s',
            $sale->code,
            $sale->items->first()?->loading?->product?->name ?? 'N/A',
            $sale->client?->name ?? 'N/A',
            number_format($sale->items->sum('quantity'), 0, '', ' '),
            number_format($sale->sale_total, 0, ',', ' ')
        );
        $this->qrUrl = 'https://quickchart.io/qr?size=150x150&text=' . urlencode($qrData);

        $this->showDetailsModal = true;
    }

    public function downloadDeliveryNote(int $id): void
    {
        // Open the modal listing all deliveries linked to this sale
        $sale = Sale::with('items')->findOrFail($id);
        $this->deliverySaleId = $sale->id;
        $this->deliverySaleUuid = $sale->uuid;
        $this->deliverySaleCode = $sale->code;
        $itemIds = $sale->items->pluck('id');
        $deliveries = Delivery::whereIn('item_id', $itemIds)->orderBy('date_delivery', 'desc')->get();
        $this->deliveriesForModal = $deliveries->map(function ($d) {
            return [
                'id' => $d->id,
                'uuid' => $d->uuid,
                'code' => $d->code,
                'date_delivery' => Carbon::parse($d->date_delivery)->format('d/m/Y'),
                'vehicle' => $d->vehicle,
                'product' => $d->product,
                'customer' => $d->customer,
                'quantity' => (float)$d->quantity,
                'delivery_quantity' => (float)$d->delivery_quantity,
                'missing' => (float)$d->missing,
                'item_id' => $d->item_id,
            ];
        })->toArray();
        $this->showDeliveryModal = true;
    }

    public function printDelivery(string $uuid): void
    {
        // Open new window to print route
        $url = route('sale.deliveries.print', ['delivery' => $uuid]);
        $this->dispatch('open-url', url: $url);
    }

    public function addItem()
    {
        $this->form->addItem();
        $this->updatedFormItems(0, 'quantity');
    }

    public function removeItem(int $i)
    {
        $this->form->removeItem($i);
        $this->updatedFormItems(0, 'quantity');
    }

    public function confirmSave()
    {
        $this->form->validate();
        // Assurer que le cache est à jour avant de générer la confirmation
        $this->refreshLoadingsCache();

        $items = collect($this->form->items)->reject(fn($i) => isset($i['_delete']));

        // Check if any item has missing loading_id
        if ($items->contains(fn($i) => empty($i['loading_id']))) {
            Flux::toast('Veuillez sélectionner un chargement pour chaque ligne.', 'danger');
            return;
        }

        $this->confirmData = [
            'Type' => SaleType::LOADING_SALE->label(),
            'Date' => $this->form->sale_date,
            'Client' => Client::find($this->form->client_id)?->name ?? '-',
            'Items' => $items->count(),
        ];
        $this->showConfirmModal = true;
    }

    public function updatedFormItems($value, $key): void
    {
        // Sécurise la décomposition
        $parts = explode('.', $key, 2);
        if (count($parts) !== 2) {
            return;
        }
        [$index, $field] = $parts;

        // 1) Auto-remplir
        if ($field === 'loading_id' && $value) {
            $loading = Loading::with('product')
                ->where('id', $value)
                ->orWhere('code', $value)
                ->first();
            if ($loading) {
                $this->form->items[$index]['quantity'] = (float)$loading->quantity;
                $this->form->items[$index]['unit_price'] = (float)($loading->product->unit_price ?? 0);
            }
        }

        // 2) Cast + calcul
        $qty = (float)($this->form->items[$index]['quantity'] ?? 0);
        $pu = (float)($this->form->items[$index]['unit_price'] ?? 0);
        $miss = (float)($this->form->items[$index]['missing'] ?? 0);

        $this->form->items[$index]['total_price'] = ($qty - $miss) * $pu;

        // 3) Total global
        $this->form->sale_total = collect($this->form->items)
            ->reject(fn($i) => isset($i['_delete']))
            ->sum(function($i) {
                $q = (float)($i['quantity'] ?? 0);
                $m = (float)($i['missing'] ?? 0);
                $p = (float)($i['unit_price'] ?? 0);
                return ($q - $m) * $p;
            });

        // 4) Rafraîchir le cache des chargements pour la confirmation
        $this->refreshLoadingsCache();
    }

    public function getSelectedCountProperty(): int
    {
        return count($this->selected);
    }

    public function save()
    {
        $this->form->validate();
        try {
            if ($this->editing) {
                $this->form->update();
                Flux::toast('Vente chargement modifiée', 'success');
            } else {
                $this->form->store();
                Flux::toast('Vente chargement créée', 'success');
            }
            $this->reset(['showModal', 'showConfirmModal', 'selected', 'selectAll']);
            $this->dispatch('modal-closed');
        } catch (\Exception $e) {
            Flux::toast($e->getMessage(), 'danger');
        }
    }

    public function confirmDelete(int $id)
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete()
    {
        try {
            $sale = Sale::findOrFail($this->deletingId);
            $this->form->setSale($sale);
            $this->form->destroy();
            Flux::toast('Vente supprimée', 'success');
            $this->reset(['showDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur suppression', 'danger');
        }
    }

    public function confirmBulkDelete()
    {
        $this->showBulkDeleteModal = true;
    }

    public function bulkDelete()
    {
        try {
            foreach (Sale::whereIn('id', $this->selected)->get() as $sale) {
                $this->form->setSale($sale);
                $this->form->destroy();
            }
            Flux::toast(count($this->selected) . ' ventes supprimées', 'success');
            $this->reset(['showBulkDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur suppression groupée', 'danger');
        }
    }

    private function filteredQuery()
    {
        return Sale::where('type', SaleType::LOADING_SALE->value)
            ->with(['client', 'items.loading.vehicle'])
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('code', 'like', "%{$this->search}%")
                    ->orWhereHas('client', fn($q) => $q->where('name', 'like', "%{$this->search}%"));
            }))
            ->when($this->filterClient, fn($q) => $q->where('client_id', $this->filterClient))
            ->when($this->filterDeposit, fn($q) => $q->whereHas('items.loading', fn($qq) => $qq->where('deposit_id', $this->filterDeposit)));
    }

    public function with(): array
    {
        return [
            'sales' => $this->filteredQuery()->orderBy($this->sortField, $this->sortDirection)->simplePaginate(30),
            'clients' => Client::pluck('name', 'id'),
            'deposits' => Deposit::pluck('name', 'id'),
            'loadings' => Loading::query()
                ->select(['id', 'code', 'product_id', 'vehicle_id', 'quantity', 'is_closed', 'status'])
                ->with([
                    'vehicle:id,registration_number,trailer_number',
                    'product:id,name',
                    'items:id,loading_id,quantity'
                ])
                ->where(function ($q) {
                    $items = is_array($this->form->items) ? $this->form->items : [];
                    $currentIds = collect($items)
                        ->pluck('loading_id')
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    if (!empty($currentIds)) {
                        $q->whereIn('id', $currentIds)
                          ->orWhere(function ($qq) {
                              $qq->where('is_closed', false)
                                 ->where('status', LoadingStatus::UNBILLED);
                          });
                    } else {
                        $q->where('is_closed', false)
                          ->where('status', LoadingStatus::UNBILLED);
                    }
                })
                ->orderBy('id', 'desc')
                ->limit(500)
                ->get(),
            'selectedCount' => count($this->selected),
            'totalSales' => Sale::where('type', SaleType::LOADING_SALE->value)->count(),
        ];
    }
}; ?>

<div>
    <div x-data="{
        openUrl(url) {
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }" @open-url.window="openUrl($event.detail.url)">
    @section('secondary-menu')
        @include('components.layouts.app.menu.sale')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Ventes', 'url' => ''],
            ['label' => 'liste des ventes sur chargement', 'url' => ''],
        ]"/>
    @endsection
    {{-- Empty State --}}
    @if($totalSales === 0)
        <x-ui.empty-state
            title="Aucune vente de chargement enregistrée"
            description="Créez votre première vente de chargement.">
            <flux:button wire:click="openModal()" icon="plus" variant="primary">
                Nouvelle vente
            </flux:button>
        </x-ui.empty-state>
    @else
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Liste des ventes sur chargement
                    </div>
                    <p class="text-sm text-zinc-700">Gestion des ventes sur chargement</p>
                </div>
                <flux:button wire:click="openModal()" icon="plus" variant="primary">Nouvelle vente</flux:button>
            </x-slot>

            {{-- Barre de filtres --}}
            <div class="flex flex-wrap items-center gap-4 mb-4">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Rechercher..."
                    icon="magnifying-glass"
                    class="max-w-xs"
                />

                {{-- Filtre dépôt --}}
                <flux:dropdown>
                    <flux:button icon="funnel">
                        @if($filterDeposit)
                            {{ $deposits[$filterDeposit] ?? 'Dépôt' }}
                        @else
                            Tous les dépôts
                        @endif
                    </flux:button>

                    <flux:menu>
                        <flux:menu.item wire:click="$set('filterDeposit', null)" class="font-medium">
                            Tous les dépôts
                        </flux:menu.item>
                        <flux:menu.separator/>
                        @foreach($deposits as $id => $name)
                            <flux:menu.item wire:click="$set('filterDeposit', {{ $id }})">
                                {{ $name }}
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                {{-- Filtre client --}}
                <flux:dropdown>
                    <flux:button icon="funnel">
                        @if($filterClient)
                            {{ $clients[$filterClient] ?? 'Client' }}
                        @else
                            Tous les clients
                        @endif
                    </flux:button>

                    <flux:menu>
                        <flux:menu.item wire:click="$set('filterClient', null)" class="font-medium">
                            Tous les clients
                        </flux:menu.item>
                        <flux:menu.separator/>
                        @foreach($clients as $id => $name)
                            <flux:menu.item wire:click="$set('filterClient', {{ $id }})">
                                {{ $name }}
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                {{-- Bulk delete --}}
                @if($this->selectedCount)
                    <flux:button
                        wire:click="confirmBulkDelete"
                        variant="danger"
                        icon="trash">
                        Supprimer ({{ $this->selectedCount }})
                    </flux:button>
                @endif
            </div>

            {{-- Tableau --}}
            <flux:table :paginate="$sales">
                <flux:table.columns>
                    <flux:table.column class="w-10">
                        <flux:checkbox wire:model.live="selectAll"/>
                    </flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'sale_date'" :direction="$sortDirection"
                                       wire:click="sortBy('sale_date')">Date
                    </flux:table.column>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Véhicule</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column class="text-right">Total</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($sales as $sale)
                        <flux:table.row :key="$sale->id">
                            <flux:table.cell>
                                <flux:checkbox wire:model.live="selected" value="{{ $sale->id }}"/>
                            </flux:table.cell>
                            <flux:table.cell>{{ $sale->sale_date->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ $sale->code }}</flux:table.cell>
                            <flux:table.cell>
                                @foreach($sale->items as $item)
                                    @if($item->loading && $item->loading->vehicle)
                                        <div class="text-sm">
                                            <span class="font-medium">{{ $item->loading->vehicle->registration_number }}</span>
                                            @if($item->loading->vehicle->trailer_number)
                                                <span class="text-gray-500">/ {{ $item->loading->vehicle->trailer_number }}</span>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                            </flux:table.cell>
                            <flux:table.cell>{{ $sale->client->name }}</flux:table.cell>
                            <flux:table.cell
                                class="font-mono">{{ number_format((float)$sale->sale_total, 0, '', ' ') }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown>
                                    <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" :inset="false"></flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openDetailsModal({{ $sale->id }})" icon="document-text">Facture de vente</flux:menu.item>
                                        <flux:menu.item wire:click="openModal({{ $sale->id }})" icon="pencil">Modifier</flux:menu.item>
                                        <flux:menu.item wire:click="downloadDeliveryNote({{ $sale->id }})" icon="arrow-down-tray">Bon de livraison</flux:menu.item>
                                        <flux:menu.separator />
                                        <flux:menu.item wire:click="confirmDelete({{ $sale->id }})" icon="trash" variant="danger">Supprimer</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </x-ui.card>
    @endif

    {{-- Modaux déjà présents dans ton fichier --}}
    <flux:modal wire:model="showModal" class="w-[1200px]" variant="flyout">
        <form wire:submit.prevent="confirmSave" class="space-y-4">
            <flux:heading size="lg">{{ $editing ? 'Modifier' : 'Nouvelle vente chargement' }}</flux:heading>
            <flux:separator/>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <flux:date-picker
                    wire:model.live="form.sale_date"
                    type="date" label="Date *"
                    locale="fr-FR"
                    required
                />
                <flux:select
                    wire:model.live="form.client_id"
                    label="Client *"
                    required
                    searchable
                    variant="listbox"
                >
                    <x-slot name="placeholder">-- Choisir un client --</x-slot>
                    @foreach($clients as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            {{-- Items dynamiques --}}
            @php
                $loadings = Loading::with(['vehicle', 'product'])->where('is_closed', false)->get();
            @endphp
            <x-ui.card>
                <x-slot name="header">
                    <div>
                        <flux:heading size="sm">Liste des chargements</flux:heading>
                    </div>
                    <flux:button size="sm" wire:click="addItem" icon="plus">Ajouter chargement</flux:button>
                </x-slot>
                @if(count($form->items))
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-zinc-200 space-y-2">
                            <thead>
                            <tr @class('font-mono uppercase')>
                                <th class="px-2 py-1 text-xs">Chargement</th>
                                <th class="px-2 py-1 text-xs">Quantité (L)</th>
                                <th class="px-2 py-1 text-xs">Prix Unitaire</th>
                                <th class="px-2 py-1 text-xs">Manquant</th>
                                <th class="px-2 py-1 text-xs">Total</th>
                                <th class="px-2 py-1 text-xs"></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($form->items as $idx => $item)
                                @if(!isset($item['_delete']))
                                    <tr class="border-b border-zinc-200">
                                        <td class="px-2 py-2">
                                            <flux:select
                                                wire:model.live="form.items.{{ $idx }}.loading_id"
                                                size="sm"
                                                required
                                                class="w-full max-w-xl md:max-w-2xl"
                                                placeholder="Selectionnez le chargement"
                                                variant="listbox"
                                                searchable
                                            >
                                                @foreach($loadings as $loading)
                                                    <flux:select.option value="{{ (string) $loading->id }}">
                                                        {{ $loading->code }}
                                                        @if($loading->vehicle)
                                                            | {{ $loading->vehicle->registration_number }}
                                                        @endif
                                                        @if($loading->product)
                                                            | {{ $loading->product->name }}
                                                        @endif
                                                        | Reste: {{ number_format((float)$loading->remaining_quantity, 0, '', ' ') }}L
                                                    </flux:select.option>
                                                @endforeach
                                            </flux:select>
                                        </td>
                                        <td class="px-2 py-2">
                                            <flux:input wire:model.live.debounce.300ms="form.items.{{ $idx }}.quantity"
                                                        type="number"
                                                        min="1"
                                                        step="any"
                                                        size="sm"/>
                                        </td>
                                        <td class="px-2 py-2">
                                            <flux:input wire:model.live.debounce.300ms="form.items.{{ $idx }}.unit_price"
                                                        type="number"
                                                        min="0"
                                                        step="1"
                                                        size="sm"/>
                                        </td>
                                        <td class="px-2 py-2">
                                            <flux:input
                                                wire:model.live.debounce.300ms="form.items.{{ $idx }}.missing"
                                                type="number"
                                                min="0"
                                                step="any"
                                                size="sm"
                                            />
                                        </td>
                                        <td class="px-2 py-2">
                                            <flux:input readonly
                                                        value="{{ number_format(((float)($item['unit_price'] ?? 0)) * ((float)($item['quantity'] ?? 0) - (float)($item['missing'] ?? 0)), 0, '', ' ') }}"
                                                        class="text-sm" size="sm"/>
                                        </td>
                                        <td class="px-2 py-2">
                                            <flux:button size="xs" variant="danger"
                                                         wire:click="removeItem({{ $idx }})" icon="trash"/>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-zinc-500 text-center py-3 font-mono uppercase">Aucun chargement ajouté</p>
                @endif
            </x-ui.card>

            <div class="flex justify-end space-x-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showModal', false)" class="pl-4">Annuler
                </flux:button>
                <flux:button type="submit" variant="primary" class="pl-4">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Détails (lecture seule) --}}
    <flux:modal wire:model="showDetailsModal" class="min-w-4xl" variant="flyout">
        <div class="space-y-6 mt-10">
            @if($detailSale)
                <div class="flex items-center justify-between">
                    <flux:heading size="lg">Détails de la vente</flux:heading>
                    <div class="flex gap-2">
                        <a href="{{ route('sale.invoices.print', ['sale' => $detailSale->uuid]) }}" target="_blank">
                            <flux:button icon="arrow-down-tray" variant="primary">
                                Télécharger la facture ({{ $detailSale->code }})
                            </flux:button>
                        </a>
                        <flux:button icon="document-arrow-down"
                                     wire:click="downloadDeliveryNote({{ $detailSale->id }})">
                            Bons de livraison
                        </flux:button>
                    </div>
                </div>
                {{-- Header with large logo on the left (like reference) --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm items-start">
                    <div class="md:col-span-2">
                        @if(!empty($org['logo']))
                            <div class="w-30 h-30 md:w-24 md:h-24 flex items-center justify-center">
                                <img src="{{ asset('img/logo-color.png') }}" alt="Logo"
                                     class="max-h-30 max-w-30 md:max-h-30 md:max-w-30 object-contain">
                            </div>
                        @endif
                    </div>
                    <div class="md:text-right space-y-1">
                        <div><span class="text-zinc-600 text-lg">Facture N°:</span> <span
                                class="font-mono font-medium text-lg">{{ $detailSale->code }}</span></div>
                        <div><span class="text-zinc-600">Date:</span> {{ $detailSale->sale_date?->format('d/m/Y') }}
                        </div>
                    </div>
                </div>

                {{-- From / To blocks --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 text-sm pt-6">
                    <div>
                        <div class="uppercase text-xs text-zinc-600 mb-2">De</div>
                        <div class="space-y-1">
                            <div class="font-medium uppercase text-sm">{{ $org['name'] ?? config('app.name') }}</div>
                            @if(!empty($org['tel']))
                                <div class="text-zinc-600">Tél: {{ $org['tel'] }}</div>
                            @endif
                            @if(!empty($org['email']))
                                <div class="text-zinc-600">Email: {{ $org['email'] }}</div>
                            @endif
                            @if(!empty($org['address']))
                                <div class="text-zinc-600">Address: {{ $org['address'] }}</div>
                            @endif
                        </div>
                    </div>
                    <div>
                        <div class="uppercase text-xs text-zinc-600 mb-2">A</div>
                        <div class="space-y-1">
                            <div
                                class="font-medium uppercase text-sm">{{ $customer['name'] ?? ($detailSale->client?->name ?? '-') }}</div>
                            @if(!empty($customer['contact']))
                                <div class="text-zinc-600">Contact: {{ $customer['contact'] }}</div>
                            @endif
                            @if(!empty($customer['address']))
                                <div class="text-zinc-600">Address: {{ $customer['address'] }}</div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Items table matching creation form columns --}}
                <div class="overflow-x-auto pt-8">
                    <table class="min-w-full divide-y divide-zinc-200">
                        <thead>
                        <tr class="font-mono uppercase text-xs">
                            <th class="px-3 py-2 text-left">Chargement</th>
                            <th class="px-3 py-2 text-right">Vehicule</th>
                            <th class="px-3 py-2 text-right">Quantité (L)</th>
                            <th class="px-3 py-2 text-right">Prix Unitaire</th>
                            <th class="px-3 py-2 text-right">Manquant</th>
                            <th class="px-3 py-2 text-right">Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php $subtotal = 0; @endphp
                        @foreach($detailItems as $d)
                            @php $lineTotal = (float)($d['total'] ?? 0); $subtotal += $lineTotal; @endphp
                            <tr class="border-b text-sm">
                                <td class="px-3 py-2 font-mono">
                                    {{ ($d['code'] ?? '-') }}

                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ ($d['vehicle_reg'] ?? '-') }} / {{ ($d['trailer'] ?? '-') }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ number_format((float)($d['quantity'] ?? 0), 0, '', ' ') }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ number_format((float)($d['unit_price'] ?? 0), 0, '', ' ') }}
                                </td>
                                <td class="px-3 py-2 text-right">{{ number_format((float)($d['missing'] ?? 0), 0, '', ' ') }}</td>
                                <td class="px-3 py-2 text-right font-medium">{{ number_format((float)($lineTotal ?? 0), 0, '', ' ') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Total only (no VAT) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 pt-6">
                    <div></div>
                    <div class="md:pl-10">
                        @php $grand = $subtotal; @endphp
                        <div class="flex justify-between items-baseline">
                            <div class="text-zinc-700 uppercase">montant Total:</div>
                            <div class="text-2xl font-bold font-mono">{{ number_format((float)$grand, 0, '', ' ') }}</div>
                        </div>
                    </div>
                </div>

                {{-- Bottom-left QR code (like reference) --}}
                @if($qrUrl)
                    <div class="pt-6">
                        <img src="{{ $qrUrl }}" alt="QR" class="h-20 w-20 md:h-24 md:w-24">
                    </div>
                @endif
            @endif
        </div>
    </flux:modal>

    {{-- Delivery slips list modal --}}
    <flux:modal wire:model="showDeliveryModal" class="min-w-5xl">
        <div class="flex items-center justify-between mt-10">
            <flux:heading size="lg">Bons de livraison</flux:heading>
            @if($deliverySaleUuid)
                <a href="{{ route('sale.invoices.print', ['sale' => $deliverySaleUuid]) }}" target="_blank">
                    <flux:button icon="arrow-down-tray" variant="primary">
                        Télécharger la facture @if($deliverySaleCode)
                            ({{ $deliverySaleCode }})
                        @endif
                    </flux:button>
                </a>
            @endif
        </div>
        <flux:separator class="mt-3"/>
        <div class="space-y-4 mt-5">
            <x-ui.card>
                <x-slot name="header">
                    <flux:heading size="lg">Liste des bon de livraison lié à cette vente</flux:heading>
                </x-slot>
                <div>
                    @if(empty($deliveriesForModal))
                        <p class="text-sm text-zinc-600">Aucun bon de livraison n'est associé à cette vente.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-zinc-200">
                                <thead class="bg-zinc-50">
                                <tr class="font-mono uppercase text-xs">
                                    <th class="px-3 py-2 text-left">Code</th>
                                    <th class="px-3 py-2 text-left">Date</th>
                                    <th class="px-3 py-2 text-left">Produit</th>
                                    <th class="px-3 py-2 text-left">Véhicule</th>
                                    <th class="px-3 py-2 text-right">Qté</th>
                                    <th class="px-3 py-2 text-right">Livré</th>
                                    <th class="px-3 py-2 text-right">Manquant</th>
                                    <th class="px-3 py-2 text-right">Action</th>
                                </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-200">
                                @foreach($deliveriesForModal as $d)
                                    <tr class="text-sm">
                                        <td class="px-3 py-2 font-mono">{{ $d['code'] }}</td>
                                        <td class="px-3 py-2">{{ $d['date_delivery'] }}</td>
                                        <td class="px-3 py-2">{{ $d['product'] }}</td>
                                        <td class="px-3 py-2">{{ $d['vehicle'] }}</td>
                                        <td class="px-3 py-2 text-right">{{ number_format((float)($d['quantity'] ?? 0), 0, '', ' ') }}</td>
                                        <td class="px-3 py-2 text-right">{{ number_format((float)($d['delivery_quantity'] ?? 0), 0, '', ' ') }}</td>
                                        <td class="px-3 py-2 text-right">{{ number_format((float)($d['missing'] ?? 0), 0, '', ' ') }}</td>
                                        <td class="px-3 py-2 text-right">
                                            <a href="{{ route('sale.deliveries.print', ['delivery' => $d['uuid']]) }}"
                                               target="_blank" class="text-blue-600 hover:underline">Télécharger</a>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>
    </flux:modal>

    {{-- Confirmations --}}
    <flux:modal wire:model="showConfirmModal" class="min-w-4xl">
        <div class="space-y-4">
            <flux:heading size="lg">Récapitulatif</flux:heading>
            <flux:separator/>

            {{-- Informations générales --}}
            @foreach($confirmData as $k => $v)
                @unless($k === 'Items')
                    <div class="flex justify-between text-sm">
                        <span class="font-medium">{{ $k }} :</span>
                        <span>{{ $v }}</span>
                    </div>
                @endunless
            @endforeach

            {{-- Table des items --}}
            @if(collect($this->form->items)->reject(fn($i) => isset($i['_delete']))->count() > 0)
                <x-ui.card>
                    <x-slot name="header">
                        <flux:heading size="sm">Détail des chargements</flux:heading>
                    </x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-zinc-200">
                            <thead class="bg-zinc-50">
                            <tr class="font-mono uppercase text-xs">
                                <th class="px-3 py-2 text-left">Chargement</th>
                                <th class="px-3 py-2 text-left">Véhicule</th>
                                <th class="px-3 py-2 text-right">Qantité (L)</th>
                                <th class="px-3 py-2 text-right">Manquant (L)</th>
                                <th class="px-3 py-2 text-right">Prix Unitaire</th>
                                <th class="px-3 py-2 text-right">Total</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200">
                            @foreach(collect($this->form->items)->reject(fn($i) => isset($i['_delete'])) as $item)
                                @php
                                    $loadingId = (string) ($item['loading_id'] ?? '');
                                    $l = $this->loadingsById[$loadingId] ?? null;
                                @endphp
                                <tr class="text-sm">
                                    <td class="px-3 py-2 font-mono">
                                        {{ $l['code'] ?? '-' }}
                                    </td>
                                    <td class="px-3 py-2 font-mono">{{ $l['vehicle_reg'] ?? '-' }}
                                        / {{ $l['trailer'] ?? '-' }} </td>
                                    <td class="px-3 py-2 text-right">{{ number_format((float)($item['quantity'] ?? 0), 0, '', ' ') }}</td>
                                    <td class="px-3 py-2 text-right">{{ number_format((float)($item['missing'] ?? 0), 0, '', ' ') }}</td>
                                    <td class="px-3 py-2 text-right">{{ number_format((float)($item['unit_price'] ?? 0), 0, '', ' ') }}</td>
                                    <td class="px-3 py-2 text-right font-medium">
                                        {{ number_format(((float)($item['quantity'] ?? 0) - (float)($item['missing'] ?? 0)) * (float)($item['unit_price'] ?? 0), 0, '', ' ') }}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>
            @endif

            <div class="flex justify-end space-x-2">
                <flux:button variant="ghost" wire:click="$set('showConfirmModal', false)" class="pl-4">Annuler
                </flux:button>
                <flux:button variant="primary" wire:click="save" class="pl-4">Confirmer</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal de suppression (une seule vente) --}}
    <flux:modal wire:model="showDeleteModal">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer la vente</flux:heading>
            <flux:separator/>
            <p>Êtes-vous sûr de vouloir supprimer cette vente ? Cette action est irréversible.</p>
            <div class="flex justify-end space-x-2">
                <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)" class="pl-4">Annuler
                </flux:button>
                <flux:button variant="danger" wire:click="delete" class="pl-4">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal de suppression groupée --}}
    <flux:modal wire:model="showBulkDeleteModal">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer {{ count($selected) }} vente(s)</flux:heading>
            <flux:separator class="mb-3"/>
            <p>Cette action est irréversible.</p>
            <div class="flex justify-end space-x-2">
                <flux:button variant="ghost" wire:click="$set('showBulkDeleteModal', false)" class="pl-4">Annuler
                </flux:button>
                <flux:button variant="danger" wire:click="bulkDelete" class="pl-4">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
    </div>
</div>

