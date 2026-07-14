<?php

use App\Enums\SaleType;
use App\Livewire\Forms\Sale\DepositSaleForm;
use App\Models\Sale\Sale;
use App\Models\Exploitation\Client;
use App\Models\Operation\Deposit;
use App\Models\Operation\Compartement;
use App\Models\Exploitation\Product;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    public DepositSaleForm $form;

    public ?Sale $editing = null;
    public bool $showModal = false;
    public bool $showConfirmModal = false;
    public bool $showDeleteModal = false;
    public bool $showBulkDeleteModal = false;

    public int $deletingId = 0;
    public array $selected = [];
    public bool $selectAll = false;

    public string $search = '';
    public string $sortField = 'sale_date';
    public string $sortDirection = 'desc';

    // Filtres
    public ?int $filterDeposit = null;
    public ?int $filterClient = null;
    public ?int $filterProduct = null;

    // Cached reference data and totals to avoid repeated queries on each render
    public array $clientsList = [];
    public array $depositsList = [];
    public int $totalSales = 0;

    public array $confirmData = [];

    public function mount(): void
    {
        $this->form->setSale(null);
        $this->refreshReferenceData();
        $this->refreshTotals();
    }

    /* ---------- FILTRES / RECHERCHE ---------- */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterDeposit(): void
    {
        $this->resetPage();
    }

    public function updatedFilterClient(): void
    {
        $this->resetPage();
    }

    public function updatedFilterProduct(): void
    {
        $this->resetPage();
    }

    /* ---------- TRI ---------- */
    public function sortBy(string $field): void
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    /* ---------- MODAL ---------- */
    public function openModal(?int $id = null): void
    {
        $this->editing = $id ? Sale::find($id) : null;
        $this->form->setSale($this->editing);
        $this->showModal = true;
    }

    public function confirmSave(): void
    {
        $this->validateOnly('form.*');

        $this->confirmData = [
            'Type' => SaleType::DEPOSIT_SALE->label(),
            'Date' => $this->form->sale_date,
            'Dépôt' => Deposit::find($this->form->deposit_id)?->name ?? '-',
            'Produit' => Product::find($this->form->product_id)?->name ?? '-',
            'Quantité (L)' => $this->form->quantity,
            'Prix unitaire' => number_format((float)($this->form->unit_price ?? 0), 0, '', ' '),
            'Total' => number_format((float)($this->form->sale_total ?? 0), 0, '', ' '),
            'Client' => Client::find($this->form->client_id)?->name ?? '-',
        ];

        $this->showConfirmModal = true;
    }

    public function updatedFormQuantity(): void
    {
        $this->form->sale_total = (float)$this->form->quantity * (float)$this->form->unit_price;
    }

    public function updatedFormUnitPrice(): void
    {
        $this->form->sale_total = (float)$this->form->quantity * (float)$this->form->unit_price;
    }

    public function updatedFormProductId($value): void
    {
        if ($value) {
            $price = Product::find($value)?->unit_price ?? 0;
            $this->form->unit_price = (float) $price;
            $this->updatedFormQuantity();
        }
    }

    /* ---------- CRUD ---------- */
    public function save(): void
    {
        try {
            if ($this->editing) {
                $this->form->update();
                Flux::toast('Vente modifiée avec succès', variant: 'success');
            } else {
                $this->form->store();
                Flux::toast('Vente enregistrée', variant: 'success');
            }
            $this->refreshTotals();
            $this->reset(['showModal', 'showConfirmModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur : ' . $e->getMessage(), variant: 'danger');
        }
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        try {
            $sale = Sale::findOrFail($this->deletingId);
            (new DepositSaleForm)->setSale($sale)->destroy();
            Flux::toast('Vente supprimée', variant: 'success');
            $this->refreshTotals();
            $this->reset(['showDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur lors de la suppression', variant: 'danger');
        }
    }

    /* ---------- BULK ---------- */
    public function updatedSelected(): void
    {
        $count = $this->filteredQuery()->count();
        $this->selectAll = count($this->selected) === $count;
    }

    public function updatedSelectAll(bool $value): void
    {
        $ids = $this->filteredQuery()->pluck('id')->toArray();
        $this->selected = $value ? $ids : [];
    }

    public function confirmBulkDelete(): void
    {
        $this->showBulkDeleteModal = true;
    }

    public function bulkDelete(): void
    {
        try {
            foreach (Sale::whereIn('id', $this->selected)->get() as $sale) {
                (new DepositSaleForm)->setSale($sale)->destroy();
            }
            Flux::toast(count($this->selected) . ' vente(s) supprimée(s)', variant: 'success');
            $this->refreshTotals();
            $this->reset(['showBulkDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur lors de la suppression groupée', variant: 'danger');
        }
    }

    public function getSelectedCountProperty(): int
    {
        return count($this->selected);
    }

    /* ---------- HELPERS ---------- */
    protected function refreshReferenceData(): void
    {
        $this->clientsList = Client::pluck('name', 'id')->toArray();
        $this->depositsList = Deposit::pluck('name', 'id')->toArray();
    }

    protected function refreshTotals(): void
    {
        $this->totalSales = Sale::where('type', SaleType::DEPOSIT_SALE->value)->count();
    }

    /* ---------- QUERY ---------- */
    private function filteredQuery()
    {
        return Sale::query()
            ->where('type', SaleType::DEPOSIT_SALE->value)
            ->with(['client', 'deposit', 'product'])
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('code', 'like', "%{$this->search}%")
                   ->orWhereHas('client', fn($q) => $q->where('name', 'like', "%{$this->search}%"));
            }))
            ->when($this->filterDeposit, fn($q) => $q->where('deposit_id', $this->filterDeposit))
            ->when($this->filterClient, fn($q) => $q->where('client_id', $this->filterClient))
            ->when($this->filterProduct, fn($q) => $q->where('product_id', $this->filterProduct));
    }

    /* ---------- DONNÉES VUE ---------- */
    public function with(): array
    {
        $sales = $this->filteredQuery()
            ->orderBy($this->sortField, $this->sortDirection)
            ->simplePaginate(30);

        return [
            'sales' => $sales,
            'clients' => collect($this->clientsList),
            'deposits' => collect($this->depositsList),
            'products' => $this->form->deposit_id
                ? Product::whereHas('compartments', fn($q) => $q->where('deposit_id', $this->form->deposit_id)
                )->pluck('name', 'id')
                : collect(),
            'selectedCount' => count($this->selected),
            'totalSales' => $this->totalSales,
        ];
    }
}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.sale')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Opérations', 'url' => ''],
            ['label' => 'Liste des dépots', 'url' => ''],
        ]"/>
    @endsection
    @if($totalSales === 0)
        <x-ui.empty-state
            title="Aucune vente sur dépôt enregistrée"
            description="Créez votre première vente sur dépôt.">
            <flux:button wire:click="openModal()" icon="plus" variant="primary">
                Nouvelle vente
            </flux:button>
        </x-ui.empty-state>
    @else
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Liste des Ventes sur dépôt
                    </div>
                    <p class="text-sm text-zinc-700">Gestion des ventes par dépôt et produit</p>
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

                {{-- Dropdown Filtre Dépôt --}}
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
                            <flux:menu.item wire:click="$set('filterDeposit', {{ $id }})" class="font-medium">
                                {{ $name }}
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                {{-- Dropdown Filtre Client --}}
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
                            <flux:menu.item wire:click="$set('filterClient', {{ $id }})" class="font-medium">
                                {{ $name }}
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                {{-- Bouton suppression groupée --}}
                @if($this->selectedCount)
                    <flux:button
                        wire:click="confirmBulkDelete"
                        variant="danger"
                        icon="trash">
                        Supprimer ({{ $this->selectedCount }})
                    </flux:button>
                @endif
            </div>

            <flux:table :paginate="$sales">
                <flux:table.columns>
                    <flux:table.column class="w-10">
                        <flux:checkbox wire:model.live="selectAll"/>
                    </flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'sale_date'" :direction="$sortDirection"
                                       wire:click="sortBy('sale_date')">Date
                    </flux:table.column>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Produit</flux:table.column>
                    <flux:table.column>Qté (L)</flux:table.column>
                    <flux:table.column>PU</flux:table.column>
                    <flux:table.column>Total</flux:table.column>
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
                            <flux:table.cell>{{ $sale->client->name }}</flux:table.cell>
                            <flux:table.cell>{{ $sale->deposit->name }}</flux:table.cell>
                            <flux:table.cell>{{ $sale->product->name }}</flux:table.cell>
                            <flux:table.cell
                                class="font-mono">{{ number_format((float)($sale->quantity ?? 0), 0,'',' ') }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ number_format((float)($sale->unit_price ?? 0), 0,'',' ') }}
                            </flux:table.cell>
                            <flux:table.cell class="font-mono">{{ number_format((float)($sale->sale_total ?? 0), 0,'',' ') }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown>
                                    <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" :inset="false"></flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openModal({{ $sale->id }})" icon="pencil">Modifier</flux:menu.item>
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

    {{-- Modal de saisie --}}
    <flux:modal wire:model="showModal" class="w-[800px]">
        <form wire:submit.prevent="confirmSave" class="space-y-6">
            <flux:heading size="lg">{{ $editing ? 'Modifier la vente' : 'Nouvelle vente' }}</flux:heading>
            <flux:separator/>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Colonne 1 --}}
                <div class="space-y-4">
                    <flux:date-picker locale="fr-FR" wire:model="form.sale_date" type="date" label="Date *" required/>
                    <flux:select
                        placeholder="selectionnez le dépôt"
                        wire:model.live="form.deposit_id"
                        label="Dépôt *" required
                        searchable
                    >
                        <x-slot name="placeholder">selectionnez le dépôt</x-slot>
                        @foreach($deposits as $id => $name)
                            <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select
                        placeholder="selectionnez le produit"
                        wire:model="form.product_id"
                        label="Produit *" required
                        searchable
                    >
                        <x-slot name="placeholder">selectionnez le produit</x-slot>
                        @foreach($products as $id => $name)
                            <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select
                        wire:model="form.client_id"
                        label="Client *" required
                        searchable
                        variant="listbox"
                    >
                        <x-slot name="placeholder">-- Choisir un client --</x-slot>
                        @foreach($clients as $id => $name)
                            <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                {{-- Colonne 2 --}}
                <div class="space-y-4">
                    <flux:input wire:model.blur="form.quantity" type="number" min="1" label="Quantité (L) *" required/>
                    <flux:input wire:model.live="form.unit_price" type="number" step="0.01" label="Prix unitaire *"
                                required/>
                    <flux:input
                        wire:model.live="form.sale_total"
                        type="number"
                        label="Total"
                        step="0.01"
                        readonly
                        value="{{ number_format((float)($form->sale_total ?? 0), 2, '.', '') }}"
                    />
                </div>
            </div>

            <flux:callout color="blue">
                <flux:callout.heading icon="information-circle">Information</flux:callout.heading>
                <flux:callout.text>
                    <p>Le prix unitaire du produit est retourné automatiquement, <br>
                        Vous pouvez la changé à votre convenance
                    </p>
                </flux:callout.text>
            </flux:callout>
            <div class="flex justify-end space-x-2 pt-4">
                <flux:button type="button" variant="ghost" wire:click="$set('showModal', false)" @class('pl-4')>
                    Annuler
                </flux:button>
                <flux:button type="submit" variant="primary" @class('pl-4')>Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal de confirmation --}}
    <flux:modal wire:model="showConfirmModal" class="min-w-lg">
        <div class="space-y-4">
            <flux:heading size="lg">Confirmer la vente</flux:heading>
            <flux:separator/>
            <flux:callout color="red">
                <flux:callout.heading icon="exclamation-triangle">Attention</flux:callout.heading>
                <flux:callout.text>
                    <p>Êtes-vous sûr de vouloir enregistrer cette vente ?<br>
                        La quantité sera automatiquement déduite du compartiment.</p>
                </flux:callout.text>
            </flux:callout>
            <flux:separator/>
            <x-ui.card>
                <x-slot name="header">
                    <flux:heading size="lg">User Recapitulatif de la vente sur le dépôt</flux:heading>
                </x-slot>
                <div class="space-y-2 text-sm font-mono">
                    @foreach($confirmData as $label => $value)
                        <div class="flex justify-between">
                            <span class="font-medium text-zinc-600">{{ $label }} :</span>
                            <span>{{ $value }}</span>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
            <div class="flex justify-end space-x-2">
                <flux:button variant="ghost" wire:click="$set('showConfirmModal', false)" @class('pl-4')>Annuler</flux:button>
                <flux:button variant="primary" wire:click="save" @class('pl-4')>Confirmer</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal de suppression --}}
    <flux:modal wire:model="showDeleteModal">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer la vente</flux:heading>
            <flux:separator/>
            <p>La quantité sera remise dans le compartiment. Continuer ?</p>
            <div class="flex justify-end space-x-2">
                <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)" @class('pl-4')>Annuler</flux:button>
                <flux:button variant="danger" wire:click="delete" @class('pl-4')>Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>

        {{-- Modal de suppression groupée --}}
        <flux:modal wire:model="showBulkDeleteModal">
            <div class="space-y-4">
                <flux:heading size="lg">Supprimer {{ count($selected) }} vente(s)</flux:heading>
                <flux:separator/>
                <p>Êtes-vous sûr ? Cette action est irréversible.</p>
                <div class="flex justify-end space-x-2">
                    <flux:button variant="ghost" wire:click="$set('showBulkDeleteModal', false)" @class('pl-4')>Annuler</flux:button>
                    <flux:button variant="danger" wire:click="bulkDelete" @class('pl-4')>Supprimer</flux:button>
                </div>
            </div>
        </flux:modal>
</div>
