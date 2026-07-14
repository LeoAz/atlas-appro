<?php

use App\Livewire\Forms\Appro\OrderForm;
use App\Models\Appro\Order;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use App\Models\Exploitation\Provider;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    public OrderForm $form;

    public ?Order $editing = null;
    public bool $showModal = false;
    public bool $showConfirmModal = false;
    public bool $showBulkDeleteModal = false;
    public ?int $deletingId = null;

    /* filtres */
    public string $search = '';
    public ?int $selectedDeposit = null;
    public ?int $selectedProvider = null;
    public ?string $selectedProduct = null;
    public ?array $dateRange = [];
    public array $selected = [];
    public bool $selectAll = false;

    /* variables de confirmation */
    public ?string $confirmDeposit = null;
    public ?string $confirmProduct = null;
    public ?string $confirmProvider = null;
    public ?string $confirmQuantity = null;
    public ?string $confirmPrice = null;

    public function mount(): void
    {
        $this->form->setOrder(null);
    }

    /* filtres live */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDateRange(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedDeposit(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedProvider(): void
    {
        $this->resetPage();
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selected = $this->filteredQuery()
                ->simplePaginate(30)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selected = [];
        }
    }

    /* bulk helpers */
    public function getSelectedCountProperty(): int
    {
        return count($this->selected);
    }

    /* query filtrée */
    private function filteredQuery()
    {
        return Order::with(['deposit', 'product', 'provider', 'voucher'])
            ->when($this->search, fn($q) => $q
                ->whereHas('product', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('provider', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
            )
            ->when($this->selectedDeposit, fn($q) => $q->where('deposit_id', $this->selectedDeposit))
            ->when($this->selectedProvider, fn($q) => $q->where('provider_id', $this->selectedProvider))
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('date_order', [$this->dateRange['start'], $this->dateRange['end']])
            )
            ->orderByDesc('date_order')
            ->orderByDesc('created_at');
    }

    /* actions individuelles */
    public function openModal(?int $id = null): void
    {
        $this->editing = $id ? Order::find($id) : null;
        $this->form->setOrder($this->editing);
        $this->showModal = true;
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showBulkDeleteModal = true;
    }

    public function confirmBulkDelete(): void
    {
        if (empty($this->selected)) {
            Flux::toast('Aucun bon de commande sélectionné', variant: 'warning');
            return;
        }

        $this->deletingId = null;
        $this->showBulkDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $order = Order::find($this->deletingId);
            if ($order) {
                $order->delete();
                Flux::toast('Bon de commande supprimé', variant:'success');
            }
        } else {
            $this->bulkDelete();
        }
        $this->reset(['showBulkDeleteModal', 'deletingId', 'selected', 'selectAll']);
    }

    /* bulk actions */
    public function bulkDelete(): void
    {
        if (empty($this->selected)) return;
        Order::whereIn('id', $this->selected)->delete();
        Flux::toast(count($this->selected) . ' bon(s) de commande supprimé(s)', variant:'success');
        $this->reset(['selected', 'selectAll']);
    }

    /* confirmation avant création */
    private function fillConfirmData(): void
    {
        $product = Product::find($this->form->product_id);
        $priceToShow = $this->form->unit_price > 0
            ? $this->form->unit_price
            : ($product?->unit_price ?? 0);

        $this->confirmDeposit = Deposit::find($this->form->deposit_id)?->name;
        $this->confirmProduct = Product::find($this->form->product_id)?->name;
        $this->confirmProvider = Provider::find($this->form->provider_id)?->name;
        $this->confirmQuantity = number_format($this->form->quantity, 0, '', ' ') . ' L';
        $this->confirmPrice = number_format($priceToShow, 0, '', ' ');
    }

    public function validateAndConfirm(): void
    {
        $this->form->validate();
        $this->fillConfirmData();
        $this->showConfirmModal = true;
    }

    public function confirmSave(): void
    {
        $this->editing ? $this->form->update() : $this->form->store();
        $this->reset(['showModal', 'showConfirmModal', 'selected', 'selectAll']);
        Flux::toast($this->editing ? 'Bon de commande mis à jour' : 'Bon de commande créé', variant: 'success');
    }

    public function with(): array
    {
        return [
            'orders' => $this->filteredQuery()->simplePaginate(30),
            'deposits' => Deposit::pluck('name', 'id'),
            'providers' => Provider::pluck('name', 'id'),
            'products' => Product::pluck('name', 'id'),
            'totalOrders' => Order::count(),
        ];
    }
};
?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.appro')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Approvisionnement', 'url' => ''],
            ['label' => 'Bons de commande', 'url' => ''],
        ]"/>
    @endsection

    @if($totalOrders === 0)
        <x-ui.empty-state
            title="Aucun bon de commande"
            description="Créez votre premier bon de commande pour commencer.">
            <flux:button wire:click="openModal()" icon="plus" variant="primary">
                Nouveau bon de commande
            </flux:button>
        </x-ui.empty-state>
    @else
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Liste des bons de commande
                    </div>
                    <p class="text-sm text-zinc-700">Gérez vos bons de commande de carburants</p>
                </div>
                <flux:button wire:click="openModal()" icon="plus" variant="primary">
                    Nouveau bon de commande
                </flux:button>
            </x-slot>

            {{-- filtres --}}
            <div class="flex items-center gap-4 mb-4">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher..."
                            class="flex-1 max-w-xs"/>
                <flux:dropdown>
                    <flux:button icon="funnel">
                        {{ $selectedDeposit ? ($deposits[$selectedDeposit] ?? 'Tous les dépôts') : 'Tous les dépôts' }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item wire:click="$set('selectedDeposit', null)">Tous</flux:menu.item>
                        <flux:menu.separator/>
                        @foreach($deposits as $id => $name)
                            <flux:menu.item wire:click="$set('selectedDeposit', {{ $id }})">{{ $name }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                <flux:dropdown>
                    <flux:button icon="building-storefront">
                        {{ $selectedProvider ? ($providers[$selectedProvider] ?? 'Tous les fournisseurs') : 'Tous les fournisseurs' }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item wire:click="$set('selectedProvider', null)">Tous</flux:menu.item>
                        <flux:menu.separator/>
                        @foreach($providers as $id => $name)
                            <flux:menu.item
                                wire:click="$set('selectedProvider', {{ $id }})">{{ $name }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                <flux:date-picker mode="range" wire:model.live="dateRange"
                                  locale="fr-FR" placeholder="Filtrer par date" class="min-w-[240px]"/>

                {{-- Actions bulk --}}
                @if($this->selectedCount)
                    <flux:dropdown>
                        <flux:button variant="filled" icon="ellipsis-horizontal">
                            Actions ({{ $this->selectedCount }})
                        </flux:button>
                        <flux:menu>
                            <flux:menu.item wire:click="confirmBulkDelete" icon="trash" variant="danger">
                                Supprimer la sélection
                            </flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                @endif
            </div>

            {{-- tableau --}}
            <flux:table :paginate="$orders">
                <flux:table.columns>
                    <flux:table.column>
                        <flux:checkbox wire:model.live="selectAll"/>
                    </flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Fournisseur</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Produit</flux:table.column>
                    <flux:table.column>Qté (L)</flux:table.column>
                    <flux:table.column>P.U</flux:table.column>
                    <flux:table.column>Total</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($orders as $order)
                        <flux:table.row :key="$order->id">
                            <flux:table.cell>
                                <flux:checkbox wire:model.live="selected" value="{{ $order->id }}"/>
                            </flux:table.cell>
                            <flux:table.cell>{{ $order->date_order->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $order->provider?->name }}</flux:table.cell>
                            <flux:table.cell>{{ $order->deposit?->name }}</flux:table.cell>
                            <flux:table.cell>{{ $order->product?->name }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ number_format((float)$order->quantity,0,'',' ') }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ number_format((float)$order->unit_price,0,'',' ') }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ number_format((float)$order->total_price,0,'',' ') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown>
                                    <flux:button size="sm" icon="ellipsis-horizontal" variant="filled"/>
                                    <flux:menu class="space-y-1">
                                        <flux:menu.item wire:click="openModal({{ $order->id }})" icon="pencil">
                                            Modifier
                                        </flux:menu.item>
                                        @if($order->voucher)
                                            <flux:menu.item tag="a"
                                                            href="{{ route('appro.orders.voucher', $order->voucher->uuid) }}"
                                                            target="_blank" icon="printer">
                                                Imprimer le bon
                                            </flux:menu.item>
                                        @endif
                                        <flux:menu.separator/>
                                        <flux:menu.item wire:click="confirmDelete({{ $order->id }})" variant="danger"
                                                        icon="trash">
                                            Supprimer
                                        </flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </x-ui.card>
    @endif

    {{-- Modal de création / édition --}}
    <flux:modal wire:model="showModal" class="min-w-3xl">
        <form wire:submit.prevent="validateAndConfirm" class="space-y-6">
            <flux:heading size="lg">{{ $editing ? 'Modifier' : 'Nouveau' }} bon de commande</flux:heading>
            <flux:separator class="my-3"/>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:date-picker wire:model="form.date_order" label="Date" required locale="fr-FR"/>
                <flux:input wire:model="form.quantity" label="Quantité (L)" type="number" step="0.01" min="0.01"
                            required/>
                <flux:select
                    wire:model.live="form.deposit_id"
                    label="Dépôt"
                    variant="listbox"
                    searchable required
                    placeholder="-- Sélectionner --"
                >
                    @foreach($deposits as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select
                    wire:model.live="form.product_id"
                    variant="listbox"
                    label="Produit"
                    searchable required
                    placeholder="-- Sélectionner --"
                >
                    @foreach($products as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input
                    wire:model="form.unit_price"
                    label="Prix unitaire"
                    type="number"
                    step="0.01"
                    min="0"
                />

                <flux:select
                    wire:model.live="form.provider_id"
                    label="Fournisseur"
                    variant="listbox"
                    placeholder="-- Sélectionner --"
                    searchable
                    required
                >
                    @foreach($providers as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:callout color="blue" icon="information-circle" class="mt-2">
                <p class="text-sm">
                    <strong>Astuce :</strong> Vous pouvez laisser le champ prix vide. Le prix unitaire sera automatiquement récupéré depuis le produit sélectionné.
                </p>
            </flux:callout>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showModal', false)" variant="ghost" @class('pl-4')>Annuler</flux:button>
                <flux:button type="submit" variant="primary" @class('pl-4')>Valider</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal de confirmation avant enregistrement --}}
    <flux:modal wire:model="showConfirmModal" class="min-w-xl">
        <div class="space-y-4">
            <flux:heading size="lg">Confirmer le bon de commande</flux:heading>
            <flux:separator/>
            <x-ui.card>
                <x-slot name="header">
                    <h2> Détails du bon de commande</h2>
                </x-slot>
                <div class="space-y-3 font-mono text-sm">
                    <div class="flex justify-between">
                        <span>Dépôt :</span><span>{{ $confirmDeposit ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Produit :</span><span>{{ $confirmProduct ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Fournisseur :</span><span>{{ $confirmProvider ?? '-' }}</span></div>
                    <div class="flex justify-between">
                        <span>Quantité :</span><span>{{ $confirmQuantity ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>P.U :</span><span>{{ $confirmPrice ?? '-' }}</span>
                    </div>
                </div>
            </x-ui.card>
            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showConfirmModal', false)" variant="ghost" @class('pl-4')>Annuler</flux:button>
                <flux:button wire:click="confirmSave" variant="primary" @class('pl-4')>Confirmer et créer</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal de suppression individuelle/masse --}}
    <flux:modal wire:model="showBulkDeleteModal">
        <div class="space-y-4">
            <flux:heading size="lg">
                Supprimer {{ $deletingId ? 'le bon de commande' : (count($selected)).' bon(s) de commande' }}</flux:heading>
            <flux:separator/>
            <p class="text-gray-600">Action irréversible. Aucun impact sur le stock.</p>
            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showBulkDeleteModal', false)" variant="ghost" @class('pl-4')>Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger" @class('pl-4')>Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
