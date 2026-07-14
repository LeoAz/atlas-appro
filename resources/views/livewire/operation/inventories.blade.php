<?php

use App\Livewire\Forms\Operation\InventoryForm;
use App\Models\Operation\Compartement;
use App\Models\Operation\Inventory;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    public InventoryForm $form;

    public ?Inventory $editing = null;
    public bool $showModal = false;
    public bool $showConfirmUpdateModal = false;
    public bool $showDeleteModal = false;
    public bool $showBulkDeleteModal = false;
    public int $deletingId = 0;

    public string $search = '';
    public string $sortField = 'date_inventory';
    public string $sortDirection = 'desc';
    public array $selected = [];
    public array $confirmationData = [];
    public bool $selectAll = false;
    public ?int $selectedDeposit = null;

    public function mount(): void
    {
        $this->form->setInventory(null);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedDeposit(): void
    {
        $this->resetPage();
    }

    private function filteredQuery()
    {
        return Inventory::query()
            ->with(['deposit', 'product'])
            ->when($this->search, fn($q) => $q
                ->where('code', 'like', "%{$this->search}%")
                ->orWhereHas('deposit', fn($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('product', fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            )
            ->when($this->selectedDeposit, fn($q) => $q->where('deposit_id', $this->selectedDeposit));
    }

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

    public function getSelectedCountProperty(): int
    {
        return count($this->selected);
    }

    public function sortBy(string $field): void
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    public function openModal(?int $id = null): void
    {
        $this->editing = $id ? Inventory::find($id) : null;
        $this->form->setInventory($this->editing);
        $this->reset('selectedDeposit');
        $this->showModal = true;
    }

    public function validateAndConfirm(): void
    {
        try {
            $this->form->validate();
            $this->form->calculateVirtualStock();
            $this->form->calculateMissing();

            $this->showConfirmUpdateModal = true;
        } catch (\Exception $e) {
            Flux::toast('Erreur de validation: ' . $e->getMessage(), variant: 'error');
        }
    }

    public function confirmSave(): void
    {
        try {
            // Forcer la mise à jour des valeurs depuis le form
            $virtualStock = $this->form->virtual_stock;
            $missing = $this->form->missing;
            $depositName = Deposit::find($this->form->deposit_id)?->name ?? '-';
            $productName = Product::find($this->form->product_id)?->name ?? '-';

            if ($this->editing) {
                $inventory = $this->form->update();
                Flux::toast('Inventaire mis à jour avec succès. Le compartiment a été mis à jour.', variant: 'success');
            } else {
                $inventory = $this->form->store();
                Flux::toast('Inventaire créé avec succès. Le compartiment a été mis à jour.', variant: 'success');
            }

            // Stocker les valeurs pour le modal de confirmation
            $this->confirmationData = [
                'deposit_name' => $depositName,
                'product_name' => $productName,
                'virtual_stock' => $virtualStock,
                'physical_stock' => $this->form->physical_stock,
                'missing' => $missing
            ];

            $this->reset(['showModal', 'selected', 'selectAll', 'showConfirmUpdateModal']);
        } catch (\Exception $e) {
            Flux::toast('Erreur: ' . $e->getMessage(), variant: 'error');
        }
    }

    public function getVirtualStockProperty()
    {
        if (!$this->form->deposit_id || !$this->form->product_id) {
            return 0;
        }

        $compartment = Compartement::where('deposit_id', $this->form->deposit_id)
            ->where('product_id', $this->form->product_id)
            ->first();

        return $compartment?->quantity ?? 0;
    }

    public function getMissingProperty()
    {
        return $this->virtual_stock - ($this->form->physical_stock ?? 0);
    }

    public function cancelSave(): void
    {
        $this->showConfirmUpdateModal = false;
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        try {
            Inventory::find($this->deletingId)?->delete();
            Flux::toast('Inventaire supprimé', variant: 'success');
            $this->reset(['showDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur lors de la suppression', variant: 'error');
        }
    }

    public function confirmBulkDelete(): void
    {
        $this->showBulkDeleteModal = true;
    }

    public function bulkDelete(): void
    {
        try {
            Inventory::whereIn('id', $this->selected)->delete();
            Flux::toast('Inventaires supprimés', variant: 'success');
            $this->reset(['showBulkDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur lors de la suppression', variant: 'error');
        }
    }

    public function getProductsProperty()
    {
        if (!$this->form->deposit_id) {
            return collect();
        }

        return Product::whereHas('compartments', function ($query) {
            $query->where('deposit_id', $this->form->deposit_id);
        })->pluck('name', 'id');
    }

    public function with(): array
    {
        $inventories = $this->filteredQuery()
            ->orderBy($this->sortField, $this->sortDirection)
            ->simplePaginate(30);

        return [
            'inventories' => $inventories,
            'totalInventories' => Inventory::count(),
            'deposits' => Deposit::pluck('name', 'id'),
        ];
    }
}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.appro')
    @endsection

    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Opérations', 'url' => ''],
            ['label' => 'Récapitulatif des inventaires', 'url' => ''],
        ]"/>
    @endsection

    @if($totalInventories === 0)
        <x-ui.empty-state
            title="Aucun inventaire disponible"
            description="Créez votre premier inventaire pour commencer.">
            <flux:button wire:click="openModal()" icon="plus" variant="primary">
                Nouvel inventaire
            </flux:button>
        </x-ui.empty-state>
    @else
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Liste des inventaires
                    </div>
                    <p class="text-sm text-zinc-500">Gérez vos inventaires de stock</p>
                </div>
                <flux:button wire:click="openModal()" icon="plus" variant="primary">
                    Nouvel inventaire
                </flux:button>
            </x-slot>

            <div class="flex items-center gap-4 mb-4">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Rechercher..."
                    icon="magnifying-glass"
                    class="flex-1 max-w-xs"
                />

                <flux:dropdown>
                    <flux:button
                        icon="funnel"
                    >
                        @if($selectedDeposit === null)
                            Tous les dépôts
                        @else
                            {{ Deposit::find($selectedDeposit)?->name ?? 'Dépôt' }}
                        @endif
                    </flux:button>

                    <flux:menu>
                        <flux:menu.item wire:click="$set('selectedDeposit', null)" class="font-medium">
                            Tous les dépôts ({{ Inventory::count() }})
                        </flux:menu.item>
                        <flux:menu.separator />
                        @foreach($deposits as $id => $name)
                            <flux:menu.item wire:click="$set('selectedDeposit', {{ $id }})" class="font-medium">
                                {{ $name }} ({{ Inventory::where('deposit_id', $id)->count() }})
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                @if($this->selectedCount)
                    <flux:button
                        wire:click="confirmBulkDelete"
                        variant="danger"
                        icon="trash"
                        class="whitespace-nowrap">
                        Supprimer ({{ $this->selectedCount }})
                    </flux:button>
                @endif
            </div>

            <flux:table :paginate="$inventories">
                <flux:table.columns>
                    <flux:table.column>
                        <flux:checkbox wire:model.live="selectAll"/>
                    </flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'code'" :direction="$sortDirection"
                                       wire:click="sortBy('code')">CODE
                    </flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'date_inventory'" :direction="$sortDirection"
                                       wire:click="sortBy('date_inventory')">DATE
                    </flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Produit</flux:table.column>
                    <flux:table.column>Stock virtuel</flux:table.column>
                    <flux:table.column>Stock physique</flux:table.column>
                    <flux:table.column>Manquant</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($inventories as $inventory)
                        <flux:table.row :key="$inventory->id">
                            <flux:table.cell>
                                <flux:checkbox wire:model.live="selected" value="{{ $inventory->id }}"/>
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold">{{ $inventory->code }}</flux:table.cell>
                            <flux:table.cell>{{ $inventory->date_inventory->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $inventory->deposit?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $inventory->product?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="font-mono uppercase">{{ number_format($inventory->virtual_stock, 0,'',' ') }} L</flux:table.cell>
                            <flux:table.cell class="font-mono uppercase">{{ number_format($inventory->physical_stock, 0,'',' ') }} L</flux:table.cell>
                            <flux:table.cell class="font-mono uppercase">
                                @if($inventory->missing > 0)
                                    <span class="text-red-600 font-semibold">-{{ number_format(abs($inventory->missing), 0,'',' ') }} L</span>
                                @elseif($inventory->missing < 0)
                                    <span class="text-green-600 font-semibold">+{{ number_format(abs($inventory->missing), 0,'',' ') }} L</span>
                                @else
                                    <span class="text-zinc-500">0 L</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex space-x-1">
                                    <flux:button wire:click="openModal({{ $inventory->id }})" size="sm" icon="pencil"
                                                 tooltip="Modifier"/>
                                    <flux:button wire:click="confirmDelete({{ $inventory->id }})" variant="danger"
                                                 size="sm" icon="trash" tooltip="Supprimer"/>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </x-ui.card>
    @endif

    {{-- Modal inventaire --}}
    <flux:modal wire:model="showModal" class="w-full">
        <form wire:submit.prevent="validateAndConfirm" class="space-y-6">
            <div class="mt-2 mb-6">
                <flux:heading size="lg">{{ $editing ? 'Modifier l\'inventaire' : 'Nouvel inventaire' }}</flux:heading>
                <flux:separator class="my-3"/>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:date-picker
                    wire:model="form.date_inventory"
                    label="Date d'inventaire *"
                    locale="fr-FR"

                    type="date" required
                />

                <flux:select wire:model.live="form.deposit_id" label="Dépôt *" searchable variant="listbox" placeholder="Sélectionner un dépôt" required>
                    @foreach($deposits as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select
                    wire:model.live="form.product_id"
                    label="Produit *" required
                    :disabled="!$form->deposit_id"
                    searchable
                    variant="listbox"
                    placeholder="Sélectionner un produit"
                >
                    @foreach($this->products as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input :value="$this->virtual_stock" label="Stock virtuel (L)" readonly disabled>
                    <x-slot name="helper">Stock actuel du compartiment</x-slot>
                </flux:input>

                <flux:input wire:model.blur="form.physical_stock" label="Stock physique (L) *" type="number" step="0.01"
                            min="0" required>
                    <x-slot name="helper">Nouveau stock réellement mesuré</x-slot>
                </flux:input>

                <div class="md:col-span-2">
                    <flux:input :value="$this->missing" label="Manquant/Excédent" readonly>
                        <x-slot name="leading">
                            @if($form->missing > 0)
                                <span class="text-red-600">-</span>
                            @elseif($form->missing < 0)
                                <span class="text-green-600">+</span>
                            @endif
                        </x-slot>
                    </flux:input>
                </div>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                <div class="flex">
                    <flux:icon name="exclamation-triangle" class="h-5 w-5 text-amber-400 mt-0.5"/>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-amber-800">Attention</h3>
                        <div class="mt-2 text-sm text-amber-700">
                            <p>La validation de cet inventaire mettra à jour la quantité du compartiment associé avec la
                                nouvelle valeur du stock physique.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showModal', false)" variant="ghost" class="pl-4">Annuler</flux:button>
                <flux:button type="submit" variant="primary" class="pl-4">Valider et continuer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal de confirmation --}}
    <flux:modal wire:model="showConfirmUpdateModal">
            <div class="space-y-4">
                <flux:heading size="lg">Confirmer la validation</flux:heading>
                <flux:separator class="my-3"/>

                <div class="space-y-3">
                    <x-ui.card>
                        <x-slot name="header">
                            <div>
                                <h2 class="text-sm font-semibold text-zinc-900"> Êtes-vous sûr de vouloir valider cet inventaire ?</h2>
                            </div>
                        </x-slot>
                        <div class="space-y-4 font-mono uppercase">
                            <div class="flex justify-between text-sm">
                                <span class="font-medium">Dépôt :</span>
                                <span>{{ Deposit::find($form->deposit_id)?->name ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="font-medium">Produit :</span>
                                <span>{{ Product::find($form->product_id)?->name ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="font-medium">Stock virtuel :</span>
                                <span>{{ number_format($form->virtual_stock ?? 0, 2) }} L</span>
                            </div>
                            <div class="flex justify-between text-sm font-semibold text-blue-600">
                                <span>Nouveau stock physique :</span>
                                <span>{{ number_format($form->physical_stock, 2) }} L</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="font-medium">Manquant/Excédent :</span>
                                <span class="{{ $form->missing > 0 ? 'text-red-600' : ($form->missing < 0 ? 'text-green-600' : 'text-zinc-600') }}">
                        {{ number_format($form->missing ?? 0, 2) }} L
                    </span>
                            </div>
                        </div>
                    </x-ui.card>
                    <div class="bg-amber-50 border-l-4 border-amber-400 p-3 rounded-lg">
                        <p class="text-sm text-amber-700">
                            <strong>Note importante :</strong> La quantité du compartiment sera mise à jour avec cette nouvelle valeur.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <flux:button wire:click="cancelSave" variant="ghost" class="pl-4">Annuler</flux:button>
                    <flux:button wire:click="confirmSave" variant="primary" class="pl-4">Confirmer et enregistrer</flux:button>
                </div>
            </div>
        </flux:modal>

    {{-- Confirmations de suppression --}}
    <flux:modal wire:model="showDeleteModal">
        <div class="space-y-4">
            <h3 class="text-lg font-semibold">Confirmer la suppression</h3>
            <p>Êtes-vous sûr ? Cette action est irréversible.</p>
            <div class="flex justify-end space-x-2">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost" class="pl-4">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger" class="pl-4">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showBulkDeleteModal">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer ({{ count($selected) }}) inventaire(s)</flux:heading>
            <flux:separator />
            <p>Êtes-vous sûr ? Cette action est irréversible.</p>
            <div class="flex justify-end space-x-2">
                <flux:button wire:click="$set('showBulkDeleteModal', false)" variant="ghost" class="pl-4">Annuler</flux:button>
                <flux:button wire:click="bulkDelete" variant="danger" class="pl-4">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
