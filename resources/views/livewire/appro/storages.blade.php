<?php

use App\Enums\LoadingStatus;
use App\Enums\StorageStatus;
use App\Models\Appro\Storage;
use App\Models\Appro\StorageVoucher;
use App\Models\Operation\Deposit;
use App\Models\Operation\Compartement;
use App\Models\Exploitation\Product;
use App\Models\Exploitation\Vehicle;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

new class extends Component {
    use WithPagination;

    /* filtres */
    public string $search = '';
    public ?int $selectedDeposit = null;
    public ?int $selectedVehicle = null;
    public ?int $selectedProduct = null;
    public ?array $dateRange = [];
    public string $vehicleSearch = '';

    /* suppression */
    public bool $showConfirmDeleteModal = false;
    public bool $showConfirmBulkDeleteModal = false;
    public ?int $deletingId = null;

    /* validation */
    public bool $showValidateModal = false;
    public ?int $validateStorageId = null;

    /* édition */
    public bool $showEditModal = false;
    public ?int $editStorageId = null;
    public int $editQuantity = 0;
    public ?int $editDepositId = null;

    /* sélection pour actions groupées */
    public array $selected = [];
    public bool $selectAll = false;

    /* confirmation bulk validate */
    public bool $showBulkValidateModal = false;

    /* query filtrée */
    private function storages()
    {
        return Storage::with(['loading.product', 'loading.vehicle', 'deposit', 'voucher'])
            ->when($this->search, fn($q) => $q
                ->whereHas('loading.product', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('loading.vehicle', fn($b) => $b->where('registration_number', 'like', "%{$this->search}%"))
            )
            ->when($this->selectedDeposit, fn($q) => $q->where('deposit_id', $this->selectedDeposit))
            ->when($this->selectedVehicle, fn($q) => $q->whereHas('loading', fn($b) => $b->where('vehicle_id', $this->selectedVehicle)))
            ->when($this->selectedProduct, fn($q) => $q->whereHas('loading', fn($b) => $b->where('product_id', $this->selectedProduct)))
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('storage_date', [$this->dateRange['start'], $this->dateRange['end']])
            )
            ->orderByDesc('storage_date')
            ->simplePaginate(30);
    }

    /* ouvrir la modale de suppression */
    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showConfirmDeleteModal = true;
    }

    public function getFilteredVehiclesProperty()
    {
        return Vehicle::query()
            ->when($this->vehicleSearch, function ($query) {
                $query
                    ->where('registration_number', 'like', "%{$this->vehicleSearch}%")
                    ->orWhere('trailer_number', 'like', "%{$this->vehicleSearch}%");
            })
            ->limit(10)
            ->pluck('registration_number', 'id');
    }

    /* suppression réelle */
    public function delete(): void
    {
        $storage = Storage::find($this->deletingId);
        if ($storage) {
            $storage->delete();
            Flux::toast('Bon de stockage supprimé', variant: 'success');
        }
        $this->reset(['showConfirmDeleteModal', 'deletingId']);
    }

    /* ouvrir la modale de validation */
    public function openValidateModal(int $id): void
    {
        $this->validateStorageId = $id;
        $this->showValidateModal = true;
    }

    public function updatedSelectedVehicle(): void
    {
        $this->resetPage();
    }

    public function validateStorage(): void
    {
        $storage = Storage::with('loading')->findOrFail($this->validateStorageId);

        if ($storage->status === StorageStatus::VALIDATED->value) {
            Flux::toast('Déjà validé', variant: 'warning');
            return;
        }

        $this->performValidation($storage);

        Flux::toast('Stockage validé – quantité ajoutée, chargement marqué comme stocké & bon créé', variant: 'success');
        $this->reset(['showValidateModal', 'validateStorageId']);
    }

    private function performValidation(Storage $storage): void
    {
        DB::transaction(function () use ($storage) {
            // 1) Compartiment concerné
            $comp = Compartement::firstOrCreate(
                [
                    'deposit_id' => $storage->deposit_id,
                    'product_id' => $storage->loading->product_id,
                ],
                [
                    // Ensure required fields on creation
                    'name' => optional($storage->loading->product)->name ?? ('COMP-' . ($storage->loading->product_id ?? 'UNK')),
                    'quantity' => 0,
                ]
            );
            // Add the storage quantity to the compartment
            $comp->increment('quantity', $storage->quantity);

            // 2) Passer le stockage à validé
            $storage->update([
                'status' => StorageStatus::VALIDATED->value,
                'remaining_quantity' => $storage->quantity,
            ]);

            // 3) Marquer le chargement comme stocké
            $storage->loading->update([
                'status' => LoadingStatus::STORED,
            ]);

            // 4) Créer le StorageVoucher
            $latest = StorageVoucher::latest('id')->first();
            $nextId = $latest ? $latest->id + 1 : 1;
            StorageVoucher::create([
                'uuid' => Str::uuid()->toString(),
                'code' => 'BS-' . str_pad($nextId, 4, '0', STR_PAD_LEFT),
                'storage_id' => $storage->id,
                'date_voucher' => now(),
            ]);
        });
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            // Select all IDs on current page
            $this->selected = $this->storages()->pluck('id')->toArray();
        } else {
            $this->selected = [];
        }
    }

    public function openBulkValidateModal(): void
    {
        if (empty($this->selected)) {
            Flux::toast('Aucun élément sélectionné', variant: 'warning');
            return;
        }
        $this->showBulkValidateModal = true;
    }

    public function bulkValidate(): void
    {
        $ids = $this->selected;
        if (empty($ids)) {
            Flux::toast('Aucun élément sélectionné', variant: 'warning');
            return;
        }

        $storages = Storage::with('loading')
            ->whereIn('id', $ids)
            ->get();

        $validatedCount = 0;
        foreach ($storages as $storage) {
            if ($storage->status !== StorageStatus::VALIDATED->value) {
                $this->performValidation($storage);
                $validatedCount++;
            }
        }

        if ($validatedCount > 0) {
            Flux::toast("$validatedCount stockage(s) validé(s)", variant: 'success');
        } else {
            Flux::toast('Les éléments sélectionnés sont déjà validés', variant: 'warning');
        }

        $this->selected = [];
        $this->selectAll = false;
        $this->showBulkValidateModal = false;
    }

    /* ouvrir la modale d’édition */
    public function openEditModal(int $id): void
    {
        $storage = Storage::find($id);
        $this->editStorageId = $id;
        $this->editQuantity = $storage->quantity;
        $this->editDepositId = $storage->deposit_id;
        $this->showEditModal = true;
    }

    /* mise à jour du stockage */
    public function updateStorage(): void
    {
        $storage = Storage::with('loading')->findOrFail($this->editStorageId);
        if ($storage->status === StorageStatus::VALIDATED->value) {
            Flux::toast('Impossible de modifier un stockage déjà validé', variant: 'warning');
            return;
        }

        DB::transaction(function () use ($storage) {
            $storage->update([
                'quantity'          => $this->editQuantity,
                'remaining_quantity'=> $this->editQuantity,
                'deposit_id'        => $this->editDepositId,
            ]);
        });

        Flux::toast('Bon de stockage mis à jour', variant: 'success');
        $this->reset(['showEditModal', 'editStorageId', 'editQuantity', 'editDepositId']);
    }

    /* données passées à la vue */
    public function with(): array
    {
        return [
            'storages' => $this->storages(),
            'deposits' => Deposit::where('is_stokage', true)->pluck('name', 'id'),
            'vehicles' => Vehicle::pluck('registration_number', 'id'),
            'products' => Product::pluck('name', 'id'),
            'filteredVehicles' => $this->getFilteredVehiclesProperty(),
            'totalStorages' => Storage::count(),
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
            ['label' => 'Liste des chargements stockés', 'url' => ''],
        ]"/>
    @endsection

    {{-- empty-state --}}
    @if ($totalStorages === 0)
        <x-ui.empty-state
            title="Aucun bon de stockage"
            description="Aucun bon de stockage n'est disponible pour le moment."
            icon="document-text"/>
    @else
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Liste des chargements stockés
                    </div>
                    <p class="text-sm text-zinc-700">Gérez vos chargements stockés</p>
                </div>
            </x-slot>

            {{-- filtres --}}
            <div class="flex items-center gap-4 mb-4">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher…" class="flex-1 max-w-xs"/>

                {{-- Actions groupées --}}
                @if(count($selected) > 0)
                    <flux:button
                        wire:click="openBulkValidateModal"
                        icon="check"
                        variant="primary"
                    >
                        Valider la sélection ({{ count($selected) }})
                    </flux:button>
                @endif

                <flux:dropdown>
                    <flux:button icon="funnel">
                        {{ $selectedDeposit ? ($deposits[$selectedDeposit] ?? 'Dépôts') : 'Dépôts' }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item wire:click="$set('selectedDeposit', null)">Tous</flux:menu.item>
                        <flux:menu.separator/>
                        @foreach($deposits as $id => $name)
                            <flux:menu.item wire:click="$set('selectedDeposit', {{ $id }})">{{ $name }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                <!-- Filtre véhicule -->
                <flux:dropdown>
                    <flux:button icon="truck">
                        @if($selectedVehicle === null)
                            Tous les véhicules
                        @else
                            {{ $vehicles[$selectedVehicle] ?? 'Tous les véhicules' }}
                        @endif
                    </flux:button>

                    <flux:menu class="w-64">
                        <!-- Champ de recherche -->
                        <div class="p-2 border-b">
                            <flux:input
                                wire:model.live.debounce.300ms="vehicleSearch"
                                placeholder="Rechercher un véhicule..."
                                size="sm"
                                class="w-full"
                                icon="magnifying-glass"
                            />
                        </div>
                        <!-- Options de véhicules -->
                        <flux:menu.item wire:click="$set('selectedVehicle', null)">
                            Tous les véhicules
                        </flux:menu.item>

                        <flux:menu.separator/>

                        @if(count($filteredVehicles) > 0)
                            @foreach($filteredVehicles as $id => $registration)
                                <flux:menu.item wire:click="$set('selectedVehicle', {{ $id }})">
                                    <div class="flex items-center justify-between">
                                        <span>{{ $registration }}</span>
                                        @if($selectedVehicle == $id)
                                            <flux:icon name="check" class="w-4 h-4"/>
                                        @endif
                                    </div>
                                </flux:menu.item>
                            @endforeach

                            @if(count($filteredVehicles) === 10)
                                <flux:menu.item disabled class="text-sm text-gray-500">
                                    Affichage limité aux 10 premiers résultats
                                </flux:menu.item>
                            @endif
                        @else
                            <flux:menu.item disabled>
                                Aucun véhicule trouvé
                            </flux:menu.item>
                        @endif
                    </flux:menu>
                </flux:dropdown>

                <flux:dropdown>
                    <flux:button class="pl-4">
                        {{ $selectedProduct ? ($products[$selectedProduct] ?? 'Produits') : 'Produits' }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item wire:click="$set('selectedProduct', null)">Tous</flux:menu.item>
                        <flux:menu.separator/>
                        @foreach($products as $id => $name)
                            <flux:menu.item wire:click="$set('selectedProduct', {{ $id }})">{{ $name }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                <flux:date-picker mode="range" wire:model.live="dateRange" locale="fr-FR"
                                  placeholder="Filtrer par date" class="min-w-[240px]"/>
            </div>

            {{-- tableau --}}
            <flux:table :paginate="$storages">
                <flux:table.columns>
                    <flux:table.column>
                        <flux:checkbox wire:model.live="selectAll" />
                    </flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Bon</flux:table.column>
                    <flux:table.column>Véhicule</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Produit</flux:table.column>
                    <flux:table.column>Qté stockée (L)</flux:table.column>
                    <flux:table.column>Reste (L)</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($storages as $storage)
                        <flux:table.row :key="$storage->id">
                            <flux:table.cell>
                                <flux:checkbox value="{{ $storage->id }}" wire:model.live="selected" />
                            </flux:table.cell>
                            <flux:table.cell>{{ $storage->storage_date->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell
                                class="font-mono font-semibold">{{ $storage->loading->code ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $storage->loading->vehicle?->registration_number ?? '-' }}
                                / {{ $storage->loading->vehicle?->trailer_number ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $storage->deposit?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $storage->loading->product?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell
                                class="font-mono">{{ number_format($storage->quantity, 0, '', ' ') }}</flux:table.cell>
                            <flux:table.cell
                                class="font-mono">{{ number_format($storage->remaining_quantity, 0, '', ' ') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge
                                    size="sm"
                                    class="font-mono uppercase"
                                    :color="$storage->status === 'Validé' ? 'green' : 'amber'"
                                >
                                    {{ ucfirst($storage->status) }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown>
                                    <flux:button size="sm" icon="ellipsis-horizontal" variant="ghost"/>
                                    <flux:menu>
                                        @if($storage->status === \App\Enums\StorageStatus::PENDING->value)
                                            <flux:menu.item wire:click="openValidateModal({{ $storage->id }})"
                                                            icon="check">
                                                Valider
                                            </flux:menu.item>
                                            <flux:menu.item wire:click="openEditModal({{ $storage->id }})"
                                                            icon="pencil">
                                                Modifier
                                            </flux:menu.item>
                                        @endif
                                        @if($storage->voucher)
                                            <flux:menu.item tag="a"
                                                            href="#"
                                                            icon="arrow-down-tray">
                                                Télécharger
                                            </flux:menu.item>
                                        @endif
                                        <flux:menu.separator/>
                                        <flux:menu.item wire:click="confirmDelete({{ $storage->id }})"
                                                        variant="danger"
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

    {{-- Modal de confirmation suppression --}}
    <flux:modal wire:model="showConfirmDeleteModal" class="min-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer le bon de stockage</flux:heading>
            <flux:separator/>
            <p class="text-gray-600">
                Cette action est irréversible.<br>
                Le bon de stockage sera définitivement supprimé.
            </p>
            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showConfirmDeleteModal', false)" variant="ghost" class="pl-4">
                    Annuler
                </flux:button>
                <flux:button wire:click="delete" variant="danger" class="pl-4">
                    Supprimer
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal de validation --}}
    <flux:modal wire:model="showValidateModal" class="min-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">Valider le stockage</flux:heading>
            <flux:separator/>
            <p class="text-gray-600">
                Êtes-vous sûr de vouloir valider ce stockage ?<br>
                La quantité sera automatiquement ajoutée au compartiment.
            </p>
            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showValidateModal', false)" variant="ghost" class="pl-4">
                    Annuler
                </flux:button>
                <flux:button wire:click="validateStorage" variant="primary" class="pl-4">
                    Valider
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal de validation en lot --}}
    <flux:modal wire:model="showBulkValidateModal" class="min-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">Valider la sélection</flux:heading>
            <flux:separator/>
            <p class="text-gray-600">
                Vous êtes sur le point de valider {{ count($selected) }} stockage(s).
                Cette action ajoutera automatiquement les quantités aux compartiments correspondants
                et créera les bons de stockage pour chaque élément non encore validé.
            </p>
            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showBulkValidateModal', false)" variant="ghost" class="pl-4">
                    Annuler
                </flux:button>
                <flux:button wire:click="bulkValidate" variant="primary" class="pl-4">
                    Valider {{ count($selected) }}
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal d’édition --}}
    <flux:modal wire:model="showEditModal" class="min-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">Modifier le bon de stockage</flux:heading>
            <flux:separator/>

            <flux:select wire:model="editDepositId" label="Dépôt" searchable>
                @foreach($deposits as $id => $name)
                    <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input type="number" wire:model="editQuantity" label="Quantité stockée (L)"/>

            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showEditModal', false)" variant="ghost" class="pl-4">
                    Annuler
                </flux:button>
                <flux:button wire:click="updateStorage" variant="primary" class="pl-4">
                    Enregistrer
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
