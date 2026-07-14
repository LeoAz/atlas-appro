<?php

use App\Livewire\Forms\Operation\DepositForm;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Provider;
use App\Models\Exploitation\Product;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    public DepositForm $form;

    public ?Deposit $editing = null;
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public bool $showBulkDeleteModal = false;
    public int $deletingId = 0;

    public string $search = '';
    public string $sortField = 'code';
    public string $sortDirection = 'asc';
    public array $selected = [];
    public bool $selectAll = false;

    // Nouveau filtre pour le stockage
    public ?bool $filterStockage = null;
    protected static $statsCache = null;

    public function mount(): void
    {
        $this->form->setDeposit(null);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    // Reset page quand on change le filtre
    public function updatedFilterStockage(): void
    {
        $this->resetPage();
    }

    private function filteredQuery()
    {
        return Deposit::query()
            ->with('provider')
            ->when($this->search, fn($q) => $q
                ->where('code', 'like', "%{$this->search}%")
                ->orWhere('name', 'like', "%{$this->search}%")
            )
            // Filtre sur le stockage
            ->when($this->filterStockage !== null, fn($q) => $q
                ->where('is_stokage', $this->filterStockage)
            );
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
        $this->editing = $id ? Deposit::find($id) : null;
        $this->form->setDeposit($this->editing);
        $this->showModal = true;
    }

    public function save(): void
    {
        try {
            $products = collect($this->form->compartments)
                ->filter(fn($c) => !isset($c['_delete']))
                ->pluck('product_id')
                ->filter();

            $duplicates = $products->duplicates();

            if ($duplicates->isNotEmpty()) {
                Flux::toast('Erreur: Un produit ne peut être assigné qu\'une seule fois par dépôt.', variant: 'error');
                return;
            }

            if ($this->editing) {
                $this->form->update();
                Flux::toast('Dépôt mis à jour avec succès', variant: 'success');
            } else {
                $this->form->store();
                Flux::toast('Dépôt créé avec succès', variant: 'success');
            }

            $this->reset(['showModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur: ' . $e->getMessage(), variant: 'danger');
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
            Deposit::find($this->deletingId)?->delete();
            Flux::toast('Dépôt supprimé', variant: 'success');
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
            Deposit::whereIn('id', $this->selected)->delete();
            Flux::toast('Dépôts supprimés', variant: 'success');
            $this->reset(['showBulkDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur lors de la suppression', variant: 'error');
        }
    }

    public function addCompartment(): void
    {
        $this->form->addCompartment();
    }

    public function removeCompartment(int $index): void
    {
        $this->form->removeCompartment($index);
    }

    public function with(): array
    {
        if (self::$statsCache === null) {
            $stats = Deposit::selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN is_stokage = 1 THEN 1 ELSE 0 END) as stockage,
            SUM(CASE WHEN is_stokage = 0 THEN 1 ELSE 0 END) as non_stockage
        ')->first();

            self::$statsCache = [
                'total' => $stats->total,
                'stockage' => $stats->stockage,
                'non_stockage' => $stats->non_stockage,
            ];
        }

        $deposits = $this->filteredQuery()
            ->withCount('compartments')
            ->orderBy($this->sortField, $this->sortDirection)
            ->simplePaginate(30);

        return [
            'deposits' => $deposits,
            'stats' => self::$statsCache,
            'totalDeposits' => self::$statsCache['total'],
            'providers' => Provider::pluck('name', 'id'),
            'products' => Product::pluck('name', 'id'),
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
            ['label' => 'Liste des dépots', 'url' => ''],
        ]"/>
    @endsection

        @if($totalDeposits === 0)
            <x-ui.empty-state
                title="Aucun dépôt disponible"
                description="Créez votre premier dépôt pour commencer.">
                <flux:button wire:click="openModal()" icon="plus" variant="primary">
                    Nouveau dépôt
                </flux:button>
            </x-ui.empty-state>
        @else
            <x-ui.card>
                <x-slot name="header">
                    <div>
                        <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                            Liste des dépôts
                        </div>
                        <p class="text-sm text-zinc-500">Gérez vos dépôts et leurs compartiments</p>
                    </div>
                    <flux:button wire:click="openModal()" icon="plus" variant="primary">
                        Nouveau dépôt
                    </flux:button>
                </x-slot>

                {{-- Barre de filtres --}}
                <div class="flex flex-wrap items-center gap-4 mb-4">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Rechercher..."
                        icon="magnifying-glass"
                        class="max-w-xs"
                    />

                    {{-- Dropdown amélioré avec icônes --}}
                    <flux:dropdown>
                        <flux:button icon="funnel">
                            @if($filterStockage === null)
                                Type de dépôt
                            @elseif($filterStockage === true)
                                Stockage ({{ $stats['stockage'] }})
                            @else
                                Autre ({{ $stats['non_stockage'] }})
                            @endif
                        </flux:button>

                        <flux:menu>
                            <flux:menu.item wire:click="$set('filterStockage', null)" class="font-medium">
                                Tous les types ({{ $stats['total'] }})
                            </flux:menu.item>
                            <flux:menu.separator />
                            <flux:menu.item wire:click="$set('filterStockage', true)" class="font-medium">
                                <flux:badge color="red" size="sm" class="mr-2">Stockage</flux:badge>
                                STOCKAGE ({{ $stats['stockage'] }})
                            </flux:menu.item>
                            <flux:menu.item wire:click="$set('filterStockage', false)" class="font-medium">
                                <flux:badge color="blue" size="sm" class="mr-2">Externe</flux:badge>
                                EXTERNE ({{ $stats['non_stockage'] }})
                            </flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>

                    @if($this->selectedCount)
                        <flux:button
                            wire:click="confirmBulkDelete"
                            variant="danger"
                            icon="trash">
                            Supprimer ({{ $this->selectedCount }})
                        </flux:button>
                    @endif
                </div>

                {{-- Table --}}
                <flux:table :paginate="$deposits">
                    <flux:table.columns>
                        <flux:table.column><flux:checkbox wire:model.live="selectAll" /></flux:table.column>
                        <flux:table.column sortable :sorted="$sortField === 'code'" :direction="$sortDirection" wire:click="sortBy('code')">CODE</flux:table.column>
                        <flux:table.column sortable :sorted="$sortField === 'name'" :direction="$sortDirection" wire:click="sortBy('name')">NOM</flux:table.column>
                        <flux:table.column >Capacité (L)</flux:table.column>
                        <flux:table.column>Compartiments</flux:table.column>
                        <flux:table.column>Type</flux:table.column>
                        <flux:table.column>Fournisseur</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach($deposits as $deposit)
                            <flux:table.row :key="$deposit->id">
                                <flux:table.cell><flux:checkbox wire:model.live="selected" value="{{ $deposit->id }}" /></flux:table.cell>
                                <flux:table.cell class="font-semibold">{{ $deposit->code }}</flux:table.cell>
                                <flux:table.cell>{{ $deposit->name }}</flux:table.cell>
                                <flux:table.cell class="font-mono text-black">{{ number_format($deposit->capacity,0,'',' ') }}</flux:table.cell>
                                <flux:table.cell>{{ $deposit->compartments_count }}</flux:table.cell>
                                <flux:table.cell class="font-mono uppercase">
                                    @if($deposit->is_stokage)
                                        <flux:badge color="red" size="sm">Stockage</flux:badge>
                                    @else
                                        <flux:badge color="blue" size="sm">Externe</flux:badge>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>{{ $deposit->provider?->name ?? '-' }}</flux:table.cell>
                                <flux:table.cell>
                                    <div class="flex space-x-1">
                                        <flux:button wire:click="openModal({{ $deposit->id }})" size="sm" icon="pencil" tooltip="Modifier"/>
                                        <flux:button
                                            href="{{ route('operation.deposit-details', $deposit->id) }}"
                                            size="sm" icon="clipboard-document-list"
                                            tooltip="Details du dépôt"
                                        />
                                        <flux:button wire:click="confirmDelete({{ $deposit->id }})" variant="danger" size="sm" icon="trash" tooltip="Supprimer"/>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </x-ui.card>
        @endif

    {{-- Modal dépôt / compartiments --}}
    <flux:modal wire:model="showModal" class="w-200" variant="flyout">
        <form wire:submit="save" class="space-y-6">
            <div class="mt-2 mb-6">
                <flux:heading size="lg">{{ $editing ? 'Modifier le dépôt' : 'Ajouter un nouveau dépôt' }}</flux:heading>
                <flux:separator class="my-3"/>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:input wire:model="form.name" label="Nom *" required />
                <flux:input wire:model="form.city" label="Ville *" required />
                <flux:input wire:model="form.capacity" label="Capacité (L) *" type="number" min="1" required />
                <flux:select wire:model="form.provider_id" label="Fournisseur" searchable variant="listbox">
                    <flux:select.option value="">Aucun</flux:select.option>
                    @foreach($providers as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:checkbox wire:model="form.is_stokage" label="Est ce un depot de stockage ?" />

            {{-- Compartiments dynamiques --}}
            <x-ui.card>
                <div>
                    <x-slot name="header">
                        <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                            Liste des compartiments
                        </div>
                        <flux:button size="sm" wire:click="addCompartment" icon="plus">
                            Ajouter compartiment
                        </flux:button>
                    </x-slot>
                {{-- Tableau des compartiments existants --}}
                @if(count($form->compartments) > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-zinc-200">
                            <thead>
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-bold text-zinc-500 uppercase">Nom</th>
                                <th class="px-3 py-2 text-left text-xs font-bold text-zinc-500 uppercase">Quantité (L)</th>
                                <th class="px-3 py-2 text-left text-xs font-bold text-zinc-500 uppercase">Produit</th>
                                <th class="px-3 py-2 text-right text-xs font-bold text-zinc-500 uppercase">Actions</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200">
                            @foreach($form->compartments as $index => $compartment)
                                @if(!isset($compartment['_delete']))
                                    <tr>
                                        <td class="px-3 py-2">
                                            <flux:input
                                                wire:model="form.compartments.{{ $index }}.name"
                                                placeholder="Nom du compartiment"
                                                size="sm"
                                                required
                                            />
                                        </td>
                                        <td class="px-3 py-2">
                                            <flux:input
                                                wire:model="form.compartments.{{ $index }}.quantity"
                                                type="number"
                                                min="0"
                                                placeholder="Qté"
                                                size="sm"
                                                required
                                            />
                                        </td>
                                        <td class="px-3 py-2">
                                            <flux:select
                                                wire:model="form.compartments.{{ $index }}.product_id"
                                                size="sm"
                                                searchable
                                                variant="listbox"
                                                placeholder="Sélectionner un produit"
                                                required
                                            >
                                                @foreach($products as $id => $name)
                                                    <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                                                @endforeach
                                            </flux:select>
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <flux:button
                                                size="xs"
                                                wire:click="removeCompartment({{ $index }})"
                                                icon="trash"
                                                variant="danger"
                                            />
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-zinc-500 text-center py-4 font-mono uppercase">Aucun compartiment ajouté</p>
                @endif
            </div>
            </x-ui.card>

            <div class="flex justify-end space-x-3 pt-4">
                <flux:button type="button" wire:click="$set('showModal', false)" variant="ghost" class="pl-4">Annuler</flux:button>
                <flux:button type="submit" variant="primary" class="pl-4">Enregistrer</flux:button>
            </div>
        </form>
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
            <flux:heading size="lg">Supprimer ({{ count($selected) }}) dépôt(s)</flux:heading>
            <flux:separator />
            <p>Êtes-vous sûr ? Cette action est irréversible.</p>
            <div class="flex justify-end space-x-2">
                <flux:button wire:click="$set('showBulkDeleteModal', false)" variant="ghost" class="pl-4">Annuler</flux:button>
                <flux:button wire:click="bulkDelete" variant="danger" class="pl-4">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
