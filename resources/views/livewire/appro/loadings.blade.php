<?php

use App\Enums\StorageStatus;
use App\Enums\VehicleStatus;
use App\Livewire\Forms\Appro\LoadingForm;
use App\Models\Appro\Loading;
use App\Models\Operation\Compartement;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use App\Models\Exploitation\Vehicle;
use App\Models\Exploitation\Provider;
use App\Enums\LoadingStatus;
use Flux\Flux;
use App\Exports\ProductVehiclesExport;
use App\Exports\LoadingsExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public LoadingForm $form;

    public ?Loading $editing = null;
    public bool $showModal = false;
    public bool $showConfirmModal = false;
    public bool $showBulkDeleteModal = false;
    public bool $showDeleteModal = false;

    public string $search = '';
    public string $citySearch = '';
    public ?string $confirmVehicle = null;
    public ?string $confirmDeposit = null;
    public ?string $confirmProduct = null;
    public ?string $confirmQuantity = null;
    public ?int $selectedDeposit = null;
    public ?int $selectedVehicle = null;
    public ?int $selectedProduct = null;
    public ?string $selectedStatus = null;
    public string $vehicleSearch = '';
    public ?int $deletingId = null;
    public array $selected = [];
    public bool $selectAll = false;
    public ?array $dateRange = [];

    // Filters UI management
    public bool $showFiltersModal = false;
    public array $visibleFilters = [];

    // Filter for closed/unclosed loadings (all|closed|unclosed)
    public ?string $closedFilter = 'unclosed';

    //storage
    public bool $showStorageModal = false;
    public ?int $storageLoadingId = null;
    public array $storageForm = [
        'date' => '',
        'deposit_id' => null,
        'quantity' => '',
    ];

    //closed
    public bool $showCloseModal = false;
    public ?int $closingLoadingId = null;

    //open
    public bool $showReopenModal = false;
    public ?int $reopeningLoadingId = null;

    // Product stats modal
    public bool $showProductVehiclesModal = false;
    public ?int $statsProductId = null;
    public string $statsProductName = '';
    public array $statsVehicleRows = [];
    public int $statsTotal = 0;


    public function mount(): void
    {
        $this->form->setLoading(null);
    }

    public function updatedCitySearch(): void
    {
        $this->resetPage();
    }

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

    public function updatedSelectedVehicle(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedProduct(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedClosedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSelected(): void
    {
        // Only consider the items visible on the current paginated page
        $pageIds = $this->getCurrentPageIds();
        $selectedOnPage = array_intersect($this->selected, $pageIds);
        $this->selectAll = !empty($pageIds) && count($selectedOnPage) === count($pageIds);
    }

    public function updatedSelectAll(bool $value): void
    {
        // Toggle selection only for the currently visible (paginated) items
        $pageIds = $this->getCurrentPageIds();
        if ($value) {
            // Merge current page IDs into the existing selection
            $this->selected = array_values(array_unique(array_merge($this->selected, $pageIds)));
        } else {
            // Remove current page IDs from the selection, keep selections from other pages
            $this->selected = array_values(array_diff($this->selected, $pageIds));
        }
    }

    public function getSelectedCountProperty(): int
    {
        return count($this->selected);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if (!$this->deletingId) {
            return;
        }

        $loading = Loading::with(['product', 'deposit'])->find($this->deletingId);

        if ($loading) {
            try {
                // Restaurer la quantité dans le compartiment
                $compartment = Compartement::where('product_id', $loading->product_id)
                    ->where('deposit_id', $loading->deposit_id)
                    ->first();
                if ($compartment) {
                    $compartment->increment('quantity', $loading->quantity);
                }

                $loading->delete();
                Flux::toast('Chargement supprimé avec succès', variant: 'success');
            } catch (\Exception $e) {
                Flux::toast('Erreur lors de la suppression', variant: 'danger');
            }
        }

        $this->reset(['showDeleteModal', 'deletingId', 'selected', 'selectAll']);
    }

    public function openStorageModal(int $loadingId): void
    {
        $this->storageLoadingId = $loadingId;
        $this->storageForm['date'] = now()->format('Y-m-d');
        $this->storageForm['deposit_id'] = null;
        $this->storageForm['quantity'] = '';
        $this->showStorageModal = true;
    }

    public function storeStorage(): void
    {
        $this->validate([
            'storageForm.date' => ['required', 'date'],
            'storageForm.deposit_id' => ['required', 'exists:deposits,id'],
            'storageForm.quantity' => ['required', 'numeric', 'min:0.01'],
        ]);

        $loading = Loading::findOrFail($this->storageLoadingId);
        if ($loading->status === LoadingStatus::BILLED->value) {
            Flux::toast(
                'Impossible de stocker : ce chargement est déjà facturé',
                variant: 'danger'
            );
            return;
        }

        $enteredQty = (float)$this->storageForm['quantity'];
        $remaining = $loading->quantity - $enteredQty;

        \App\Models\Appro\Storage::create([
            'storage_date' => $this->storageForm['date'],
            'quantity' => $enteredQty,
            'remaining_quantity' => max($remaining, 0),
            'loading_id' => $loading->id,
            'deposit_id' => $this->storageForm['deposit_id'],
            'status' => StorageStatus::PENDING,
        ]);

        Flux::toast(
            'Stockage créé avec succès. Veuillez valider pour mettre à jour les compartiments.',
            variant: 'info'
        );

        $this->reset(['showStorageModal', 'storageLoadingId', 'storageForm']);
    }

    public function confirmClose(int $loadingId): void
    {
        $this->closingLoadingId = $loadingId;
        $this->showCloseModal = true;
    }

    public function closeLoading(): void
    {
        $loading = Loading::with('vehicle')->findOrFail($this->closingLoadingId);
        $loading->update(['is_closed' => true]);

        $loading->vehicle->update(['status' => VehicleStatus::AVAILABLE]);
        Flux::toast('Chargement clôturé – véhicule de nouveau disponible', variant: 'success');

        $this->reset(['showCloseModal', 'closingLoadingId']);
    }

    public function confirmReopen(int $loadingId): void
    {
        $this->reopeningLoadingId = $loadingId;
        $this->showReopenModal = true;
    }

    public function reopenLoading(): void
    {
        $loading = Loading::with('vehicle')->findOrFail($this->reopeningLoadingId);
        $loading->update(['is_closed' => false]);

        $loading->vehicle->update(['status' => VehicleStatus::ON_TRIP]);
        Flux::toast('Chargement ré-ouvert – véhicule de nouveau indisponible', variant: 'info');

        $this->reset(['showReopenModal', 'reopeningLoadingId']);
    }

    private function filteredQuery()
    {
        return Loading::with(['deposit', 'product', 'vehicle', 'provider', 'lastCity'])
            ->when($this->search, function ($q) {
                $q->where(function ($qq) {
                    $term = "%{$this->search}%";
                    $qq->where('code', 'like', $term)
                        ->orWhere('destination', 'like', $term)
                        ->orWhereHas('vehicle', function ($vq) use ($term) {
                            $vq->where('registration_number', 'like', $term)
                                ->orWhere('trailer_number', 'like', $term);
                        })
                        ->orWhereHas('product', function ($pq) use ($term) {
                            $pq->where('name', 'like', $term);
                        });
                });
            })
            ->when($this->citySearch, function ($q) {
                $q->whereHas('lastCity', function ($cq) {
                    $cq->where('name', 'like', "%{$this->citySearch}%");
                });
            })
            ->when($this->selectedDeposit, fn($q) => $q->where('deposit_id', $this->selectedDeposit))
            ->when($this->selectedVehicle, fn($q) => $q->where('vehicle_id', $this->selectedVehicle))
            ->when($this->selectedProduct, fn($q) => $q->where('product_id', $this->selectedProduct))
            ->when($this->selectedStatus, fn($q) => $q->where('status', $this->selectedStatus))
            // Apply closed/unclosed filter (default: unclosed)
            // If 'BILLED' or 'PARTIAL' status is selected, we show both closed and unclosed
            ->when($this->selectedStatus === LoadingStatus::BILLED->value || $this->selectedStatus === LoadingStatus::PARTIAL->value, function ($q) {
                return $q; // No additional closure filter
            }, function ($q) {
                // Otherwise apply the closedFilter
                return $q->when($this->closedFilter === 'closed', fn($q) => $q->where('is_closed', true))
                    ->when($this->closedFilter === 'unclosed', fn($q) => $q->where('is_closed', false));
            })
            ->when(
                $this->dateRange && is_array($this->dateRange) && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('date_loading', [
                    $this->dateRange['start'],
                    $this->dateRange['end']
                ])
            )
            ->orderByDesc('date_loading')
            ->orderByDesc('created_at');
    }

    private function getCurrentPageIds(): array
    {
        // Use the same pagination size as in with(): simplePaginate(30)
        return $this->filteredQuery()->simplePaginate(30)->pluck('id')->toArray();
    }

    public function updatedPage(): void
    {
        // Re-evaluate the selectAll checkbox when the page changes
        $this->updatedSelected();
    }

    public function openModal(?int $id = null): void
    {
        $this->editing = $id ? Loading::find($id) : null;
        $this->form->setLoading($this->editing);
        $this->reset('selectedDeposit');
        $this->showModal = true;
    }

    public function validateAndConfirm(): void
    {
        try {
            $this->form->validate();
            $this->form->assertQuantityValid();
            $this->fillConfirmData();
            $this->showConfirmModal = true;
        } catch (\Illuminate\Validation\ValidationException) {
        }
    }

    public function confirmSave(): void
    {
        try {
            $this->editing ? $this->form->update() : $this->form->store();
            $this->reset(['showModal', 'showConfirmModal', 'selected', 'selectAll', 'vehicleSearch']);
        } catch (\Illuminate\Validation\ValidationException) {
        }
    }

    public function confirmBulkDelete(): void
    {
        $this->showBulkDeleteModal = true;
    }

    public function bulkDelete(): void
    {
        if (empty($this->selected)) {
            return;
        }

        try {
            foreach ($this->selected as $loadingId) {
                $loading = Loading::with(['product', 'deposit'])->find($loadingId);

                if ($loading) {
                    $compartment = Compartement::where('product_id', $loading->product_id)
                        ->where('deposit_id', $loading->deposit_id)
                        ->first();

                    if ($compartment) {
                        $compartment->increment('quantity', $loading->quantity);
                    }

                    $loading->delete();
                }
            }

            Flux::toast('Chargements supprimés avec succès', variant: 'success');
        } catch (\Exception $e) {
            Flux::toast('Erreur lors de la suppression', variant: 'danger');
        }

        $this->reset(['showBulkDeleteModal', 'selected', 'selectAll']);
    }

    public function bulkClose(): void
    {
        if (empty($this->selected)) return;

        $count = Loading::whereIn('id', $this->selected)
            ->where('is_closed', false)
            ->with('vehicle')
            ->get()
            ->each(function ($loading) {
                $loading->update(['is_closed' => true]);
                $loading->vehicle->update(['status' => VehicleStatus::AVAILABLE]);
            })
            ->count();

        Flux::toast("$count chargement(s) clôturé(s)", 'success');
        $this->reset(['selected','selectAll']);
    }

    public function bulkReopen(): void
    {
        if (empty($this->selected)) return;

        $count = Loading::whereIn('id', $this->selected)
            ->where('is_closed', true)
            ->with('vehicle')
            ->get()
            ->each(function ($loading) {
                $loading->update(['is_closed' => false]);
                $loading->vehicle->update(['status' => VehicleStatus::ON_TRIP]);
            })
            ->count();

        Flux::toast("$count chargement(s) ré-ouvert(s)", 'info');
        $this->reset(['selected','selectAll']);
    }

    private function fillConfirmData(): void
    {
        $this->confirmVehicle = Vehicle::find($this->form->vehicle_id)?->registration_number;
        $this->confirmDeposit = Deposit::find($this->form->deposit_id)?->name;
        $this->confirmProduct = Product::find($this->form->product_id)?->name;
        $this->confirmQuantity = number_format($this->form->quantity, 0, '', ' ');
    }

    public function getAvailableVehiclesProperty()
    {
        return Vehicle::where('status', 'Disponible')->get();
    }

    public function getAllVehiclesProperty()
    {
        return Vehicle::pluck('registration_number', 'id');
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

    public function getStatusStatsProperty()
    {
        $stats = [];
        foreach (LoadingStatus::cases() as $status) {
            $stats[$status->value] = Loading::where('status', $status->value)->count();
        }
        return $stats;
    }

    public function getUnbilledPerProductProperty(): array
    {
        $results = Loading::selectRaw('product_id, COUNT(*) as total')
            ->where('status', LoadingStatus::UNBILLED->value)
            ->groupBy('product_id')
            ->get();

        $data = [];
        foreach ($results as $row) {
            $product = Product::find($row->product_id);
            if ($product) {
                $data[$row->product_id] = [
                    'name' => $product->name,
                    'count' => (int)$row->total,
                ];
            }
        }
        return $data;
    }

    public function openProductVehicles(int $productId): void
    {
        $this->statsProductId = $productId;
        $this->statsProductName = Product::find($productId)?->name ?? '';

        $rows = Loading::with(['vehicle', 'deposit', 'product', 'lastCity'])
            ->where('product_id', $productId)
            ->where('status', LoadingStatus::UNBILLED->value)
            ->orderByDesc('date_loading')
            ->limit(1000)
            ->get();

        $this->statsVehicleRows = $rows->map(function ($loading) {
            return [
                'date' => optional($loading->date_loading)->format('Y-m-d'),
                'code' => $loading->code,
                'vehicle' => $loading->vehicle?->registration_number,
                'trailer' => $loading->vehicle?->trailer_number,
                'deposit' => $loading->deposit?->name,
                'product' => $loading->product?->name,
                'destination' => $loading->lastCity?->name ?? $loading->destination,
                'quantity' => (float)$loading->quantity,
            ];
        })->toArray();

        $this->statsTotal = count($this->statsVehicleRows);
        $this->showProductVehiclesModal = true;
    }

    public function exportProductVehicles()
    {
        if (!$this->statsProductId) {
            return;
        }

        $safeName = trim(preg_replace('/[^A-Za-z0-9_-]+/u', '_', $this->statsProductName)) ?: 'produit';
        $filename = 'vehicules_' . $safeName . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new ProductVehiclesExport($this->statsVehicleRows, $this->statsProductName),
            $filename
        );
    }

    public function printProductVehicles()
    {
        if (!$this->statsProductId) {
            return;
        }

        $pdf = Pdf::loadView('appro.product_loadings_print', [
            'rows' => $this->statsVehicleRows,
            'productName' => $this->statsProductName,
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'liste_chargements_' . str($this->statsProductName)->slug() . '.pdf');
    }

    public function exportLoadings()
    {
        $filename = 'chargements_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(new LoadingsExport($this->filteredQuery()), $filename);
    }

    public function printLoadings()
    {
        $loadings = $this->filteredQuery()->get();
        $pdf = Pdf::loadView('appro.loadings_print', [
            'loadings' => $loadings,
            'dateRange' => $this->dateRange,
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'liste_chargements_' . now()->format('Ymd_His') . '.pdf');
    }

    public function with(): array
    {
        return [
            'loadings' => $this->filteredQuery()->simplePaginate(30),
            'deposits' => Deposit::pluck('name', 'id'),
            'vehicles' => $this->availableVehicles,
            'allVehicles' => $this->allVehicles,
            'filteredVehicles' => $this->getFilteredVehiclesProperty(),
            'products' => Product::pluck('name', 'id'),
            'providers' => Provider::pluck('name', 'id'),
            'totalLoadings' => Loading::count(),
            'statusStats' => $this->getStatusStatsProperty(),
            'statusOptions' => LoadingStatus::cases(),
            'unbilledPerProduct' => $this->getUnbilledPerProductProperty(),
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
            ['label' => 'Approvionnement', 'url' => ''],
            ['label' => 'Liste des chargements', 'url' => ''],
        ]"/>
    @endsection

    @if($totalLoadings === 0)
        <x-ui.empty-state
            title="Aucun chargement"
            description="Créez votre premier chargement pour commencer.">
            <flux:button wire:click="openModal()" icon="plus" variant="primary">
                Nouveau chargement
            </flux:button>
        </x-ui.empty-state>
    @else
        <!-- Cartes de statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            @foreach($statusOptions as $status)
                <x-ui.card>
                    <x-slot name="header">
                        <div class="text-sm text-slate-500 font-bold font-mono uppercase">
                            {{ $status->label() }}
                        </div>
                    </x-slot>
                    <div class="text-2xl font-mono text-primary text-sky-800">
                        {{ number_format($statusStats[$status->value],0,'',' ') ?? 0 }}
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <!-- Statistiques: Nombre de chargements (non facturés) par produit -->
        @if(count($unbilledPerProduct) > 0)
            <flux:separator  text="Récapitulatifs des chargements par produits" class="my-10"/>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-10">
                @foreach($unbilledPerProduct as $productId => $info)
                    <x-ui.card>
                        <x-slot name="header">
                            <div>
                                <div class="text-sm text-slate-700 font-bold font-mono uppercase">
                                    {{ $info['name'] }}
                                </div>
                            </div>
                            <flux:button size="sm" variant="filled" icon="magnifying-glass" wire:click="openProductVehicles({{ $productId }})">
                                Voir
                            </flux:button>
                        </x-slot>
                        <div class="text-2xl font-mono text-sky-800 text-primary">
                            {{ number_format($info['count'] ?? 0,0,'',' ') }}
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif

        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Liste des chargements
                    </div>
                    <p class="text-sm text-zinc-700">Gérez vos chargements</p>
                </div>
                <div class="flex items-center gap-2">
                    <flux:dropdown>
                        <flux:button icon="arrow-down-tray" variant="ghost">Actions</flux:button>
                        <flux:menu>
                            <flux:menu.item icon="table-cells" wire:click="exportLoadings">Excel</flux:menu.item>
                            <flux:menu.item icon="printer" wire:click="printLoadings">Imprimer</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                    <flux:button wire:click="openModal()" icon="plus" variant="primary">
                        Nouveau chargement
                    </flux:button>
                </div>
            </x-slot>

            {{-- Barre de filtres + sélection --}}
            <div class="flex items-center flex-wrap gap-4 mb-4">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher..."
                            class="flex-1 max-w-xs"/>

                <flux:input wire:model.live.debounce.300ms="citySearch" placeholder="Filtrer par ville..."
                            icon="map-pin" class="flex-1 max-w-xs"/>

                <!-- Bouton d'options d'affichage des filtres -->
                <flux:button icon="adjustments-vertical" wire:click="$set('showFiltersModal', true)">
                    Filtres
                </flux:button>

                @if(in_array('deposit', $visibleFilters))
                    <flux:dropdown>
                        <flux:button icon="funnel">
                            @if($selectedDeposit === null)
                                Tous les dépôts
                            @else
                                {{ $deposits[$selectedDeposit] ?? 'Tous les dépôts' }}
                            @endif
                        </flux:button>
                        <flux:menu>
                            <flux:menu.item wire:click="$set('selectedDeposit', null)">Tous les dépôts</flux:menu.item>
                            <flux:menu.separator/>
                            @foreach($deposits as $id => $name)
                                <flux:menu.item wire:click="$set('selectedDeposit', {{ $id }})">{{ $name }}</flux:menu.item>
                            @endforeach
                        </flux:menu>
                    </flux:dropdown>
                @endif

                @if(in_array('date', $visibleFilters))
                    <flux:date-picker
                        mode="range"
                        wire:model.live="dateRange"
                        locale="fr-FR"
                        placeholder="Filtrer par date"
                        class="min-w-[240px]"
                    />
                @endif

                @if(in_array('vehicle', $visibleFilters))
                    <!-- Filtre véhicule -->
                    <flux:dropdown>
                        <flux:button icon="truck">
                            @if($selectedVehicle === null)
                                Tous les véhicules
                            @else
                                {{ $allVehicles[$selectedVehicle] ?? 'Tous les véhicules' }}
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
                @endif

                @if(in_array('product', $visibleFilters))
                    <!-- Filtre produit -->
                    <flux:dropdown>
                        <flux:button icon="cube">
                            @if($selectedProduct === null)
                                Tous les produits
                            @else
                                {{ $products[$selectedProduct] ?? 'Tous les produits' }}
                            @endif
                        </flux:button>
                        <flux:menu>
                            <flux:menu.item wire:click="$set('selectedProduct', null)">Tous les produits</flux:menu.item>
                            <flux:menu.separator/>
                            @foreach($products as $id => $name)
                                <flux:menu.item wire:click="$set('selectedProduct', {{ $id }})">{{ $name }}</flux:menu.item>
                            @endforeach
                        </flux:menu>
                    </flux:dropdown>
                @endif

                @if(in_array('status', $visibleFilters))
                    <!-- Filtre statut -->
                    <flux:dropdown>
                        <flux:button icon="tag">
                            @if($selectedStatus === null)
                                Tous les statuts
                            @else
                                {{ \App\Enums\LoadingStatus::tryFrom($selectedStatus)?->label() ?? 'Inconnu' }}
                            @endif
                        </flux:button>
                        <flux:menu>
                            <flux:menu.item wire:click="$set('selectedStatus', null)">Tous les statuts</flux:menu.item>
                            <flux:menu.separator/>
                            @foreach($statusOptions as $status)
                                <flux:menu.item wire:click="$set('selectedStatus', '{{ $status->value }}')">
                                    {{ $status->label() }}
                                </flux:menu.item>
                            @endforeach
                        </flux:menu>
                    </flux:dropdown>
                @endif

                @if(in_array('closed', $visibleFilters))
                    <!-- Filtre clôturé / non clôturé -->
                    <flux:dropdown>
                        <flux:button icon="lock-closed">
                            @switch($closedFilter)
                                @case('closed') Clôturés @break
                                @case('unclosed') Non clôturés @break
                                @default Tous
                            @endswitch
                        </flux:button>
                        <flux:menu>
                            <flux:menu.item wire:click="$set('closedFilter', null)">Tous</flux:menu.item>
                            <flux:menu.item wire:click="$set('closedFilter', 'closed')">Clôturés</flux:menu.item>
                            <flux:menu.item wire:click="$set('closedFilter', 'unclosed')">Non clôturés</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                @endif
            </div>
                @if($this->selectedCount)
                    <flux:dropdown>
                        <flux:button variant="filled" icon="ellipsis-horizontal">
                            Actions ({{ $this->selectedCount }})
                        </flux:button>

                        <flux:menu class="space-y-2">
                            <flux:menu.item wire:click="bulkClose" icon="lock-closed">
                                Clôturer la sélection
                            </flux:menu.item>

                            <flux:menu.item wire:click="bulkReopen" icon="lock-open">
                                Ré-ouvrir la sélection
                            </flux:menu.item>

                            <flux:menu.separator />

                            <flux:menu.item wire:click="confirmBulkDelete" icon="trash" variant="danger">
                                Supprimer la sélection
                            </flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                @endif

            <!-- Modal de sélection des filtres -->
            <flux:modal wire:model="showFiltersModal" class="min-w-md">
                <flux:heading size="xl">Choisir les filtres à afficher</flux:heading>
                <flux:separator/>
                <div class="mt-4 space-y-4">
                    <flux:checkbox.group label="Liste des filtres disponible" variant="cards" class="flex-col">
                        <flux:checkbox wire:model.live="visibleFilters" value="deposit">
                            <flux:checkbox.indicator />
                            <div class="flex-1">
                                <flux:heading class="leading-4">Dépôt</flux:heading>
                                <flux:text size="sm" class="mt-2">Filtrer les chargements par dépôt d’origine.</flux:text>
                            </div>
                        </flux:checkbox>
                        <flux:checkbox wire:model.live="visibleFilters" value="date">
                            <flux:checkbox.indicator />
                            <div class="flex-1">
                                <flux:heading class="leading-4">Période de date</flux:heading>
                                <flux:text size="sm" class="mt-2">Afficher le sélecteur de dates pour limiter la période.</flux:text>
                            </div>
                        </flux:checkbox>
                        <flux:checkbox wire:model.live="visibleFilters" value="vehicle">
                            <flux:checkbox.indicator />
                            <div class="flex-1">
                                <flux:heading class="leading-4">Véhicule</flux:heading>
                                <flux:text size="sm" class="mt-2">Filtrer par véhicule (immatriculation / remorque)</flux:text>
                            </div>
                        </flux:checkbox>
                        <flux:checkbox wire:model.live="visibleFilters" value="product">
                            <flux:checkbox.indicator />
                            <div class="flex-1">
                                <flux:heading class="leading-4">Produit</flux:heading>
                                <flux:text size="sm" class="mt-2">Filtrer les chargements par produit.</flux:text>
                            </div>
                        </flux:checkbox>
                        <flux:checkbox wire:model.live="visibleFilters" value="status">
                            <flux:checkbox.indicator />
                            <div class="flex-1">
                                <flux:heading class="leading-4">Statut</flux:heading>
                                <flux:text size="sm" class="mt-2">Filtrer par statut du chargement (ex. Non facturé, Facturé)</flux:text>
                            </div>
                        </flux:checkbox>
                        <flux:checkbox wire:model.live="visibleFilters" value="closed">
                            <flux:checkbox.indicator />
                            <div class="flex-1">
                                <flux:heading class="leading-4">Filtre par état</flux:heading>
                                <flux:text size="sm" class="mt-2">Afficher le filtre pour chargements clôturés ou non.</flux:text>
                            </div>
                        </flux:checkbox>
                    </flux:checkbox.group>
                </div>
                <x-slot name="footer">
                    <div class="flex justify-end gap-2">
                        <flux:button variant="ghost" wire:click="$set('showFiltersModal', false)">Fermer</flux:button>
                    </div>
                </x-slot>
            </flux:modal>

            {{-- Tableau avec checkboxes --}}
            <flux:table :paginate="$loadings">
                <flux:table.columns>
                    <flux:table.column>
                        <flux:checkbox wire:model.live="selectAll"/>
                    </flux:table.column>
                    <flux:table.column></flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Tracteur</flux:table.column>
                    <flux:table.column>Citerne</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Produit</flux:table.column>
                    <flux:table.column>Quantité</flux:table.column>
                    <flux:table.column>Position</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($loadings as $loading)
                        <flux:table.row :key="$loading->id">
                            <flux:table.cell>
                                <flux:checkbox wire:model.live="selected" value="{{ $loading->id }}"/>
                            </flux:table.cell>
                            <flux:table.cell class="text-center">
                                @if($loading->is_closed)
                                    <flux:icon name="check-circle" variant="solid" class="w-5 h-5 text-green-600" />
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ $loading->date_loading->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $loading->code }}</flux:table.cell>
                            <flux:table.cell>{{ $loading->vehicle?->registration_number }}</flux:table.cell>
                            <flux:table.cell>{{ $loading->vehicle?->trailer_number }}</flux:table.cell>
                            <flux:table.cell>{{ $loading->deposit?->name }}</flux:table.cell>
                            <flux:table.cell>{{ $loading->product?->name }}</flux:table.cell>
                            <flux:table.cell class="font-mono font-semibold">{{ number_format((float)$loading->quantity, 0, '', ' ') }}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $loading->lastCity ? $loading->lastCity->name : $loading->destination }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown>
                                    <flux:button size="sm" icon="ellipsis-horizontal" variant="filled"/>
                                    <flux:menu class="space-y-1">
                                        <flux:menu.item wire:click="openModal({{ $loading->id }})" icon="pencil">
                                            Modifier
                                        </flux:menu.item>
                                        <flux:menu.item tag="a" href="{{ route('appro.loadings.details', $loading->uuid) }}" icon="eye">
                                            Détails & Villes
                                        </flux:menu.item>
                                        <flux:menu.item tag="a" href="{{ route('appro.loadings.bc', $loading->uuid) }}"
                                                        icon="arrow-down-tray">
                                            Télécharger
                                        </flux:menu.item>
                                        @if(!$loading->is_closed)
                                            <flux:menu.item wire:click="confirmClose({{ $loading->id }})" icon="lock-closed">
                                                Clôturer
                                            </flux:menu.item>
                                        @else
                                            <flux:menu.item wire:click="confirmReopen({{ $loading->id }})" icon="lock-open">
                                                Ouvrir
                                            </flux:menu.item>
                                        @endif
                                        <flux:menu.item wire:click="openStorageModal({{ $loading->id }})"
                                                        icon="circle-stack">
                                            Stocker
                                        </flux:menu.item>
                                        <flux:menu.separator/>
                                        <flux:menu.item wire:click="confirmDelete({{ $loading->id }})" variant="danger"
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
            <flux:heading size="lg">{{ $editing ? 'Modifier' : 'Nouveau' }} chargement</flux:heading>
            <flux:separator class="my-3"/>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:date-picker wire:model="form.date_loading" label="Date" required locale="fr-FR"/>
                <flux:input wire:model="form.destination" label="Ville" required/>

                <flux:select
                    wire:model.live="form.deposit_id"
                    variant="listbox"
                    searchable
                    label="Dépôt" required
                    placeholder="-- Sélectionner --"
                >
                    @foreach($deposits as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select
                    wire:model.live="form.product_id"
                    label="Produit"
                    variant="listbox"
                    searchable required
                    :disabled="!$form->deposit_id"
                    placeholder="-- Sélectionner --"
                >
                    @foreach(Product::whereHas('compartments', fn($q) => $q->where('deposit_id', $form->deposit_id))->pluck('name', 'id') as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select
                    wire:model.live="form.vehicle_id"
                    variant="listbox"
                    searchable
                    label="Véhicule" required
                    placeholder="-- Sélectionner --"
                >
                    @foreach($this->availableVehicles as $vehicle)
                        <flux:select.option value="{{ $vehicle->id }}">{{ $vehicle->registration_number }} / {{ $vehicle->trailer_number }} </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select
                    wire:model.live="form.provider_id"
                    variant="listbox"
                    searchable
                    label="Fournisseur" required
                    placeholder="-- Sélectionner --"
                >
                    @foreach($providers as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model.blur="form.quantity" label="Quantité (L)" type="number" step="0.01" min="0"
                            required/>
            </div>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showModal', false)" variant="ghost" class="pl-4">Annuler
                </flux:button>
                <flux:button type="submit" variant="primary" class="pl-4">Valider</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal de confirmation --}}
    <flux:modal wire:model="showConfirmModal" class="min-w-xl">
        <div class="space-y-4">
            <flux:heading size="lg">Confirmer la création</flux:heading>
            <flux:separator/>
            <x-ui.card>
                <x-slot name="header">
                    <h2>
                        Details du chargement
                    </h2>
                </x-slot>
                <div class="space-y-2 font-mono">
                    <div class="flex justify-between"><span>Dépôt :</span><span>{{ $confirmDeposit ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between"><span>Produit :</span><span>{{ $confirmProduct ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Quantité :</span><span>{{ $confirmQuantity ?? '-' }} L</span></div>
                    <div class="flex justify-between"><span>Véhicule :</span><span>{{ $confirmVehicle ?? '-' }}</span>
                    </div>
                </div>
            </x-ui.card>

            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showConfirmModal', false)" variant="ghost" class="pl-4">Annuler
                </flux:button>
                <flux:button wire:click="confirmSave" variant="primary" class="pl-4">Confirmer</flux:button>
            </div>
        </div>
    </flux:modal>

    <!-- Modal de confirmation pour suppression individuelle -->
    <flux:modal wire:model="showDeleteModal" class="w-full">
        <div class="space-y-4">
            <flux:heading size="lg">Confirmer la suppression</flux:heading>

            <flux:callout icon="question-mark-circle" color="red">
                <flux:callout.heading>Etes-vous sur de vouloir supprimer ce chargement ?</flux:callout.heading>

                <flux:callout.text>
                    Êtes-vous sûr de vouloir supprimer ce chargement ?
                    La quantité sera automatiquement restituée au compartiment concerné.
                </flux:callout.text>
            </flux:callout>

            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost" @class('pl-4')>
                    Annuler
                </flux:button>
                <flux:button wire:click="delete" variant="danger" @class('pl-4')>
                    Supprimer
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal de suppression massive --}}
    <flux:modal wire:model="showBulkDeleteModal">
        <div class="space-y-4">
            <flux:heading size="lg">
                Supprimer {{ count($selected) }} chargement(s)
            </flux:heading>

            <flux:separator/>

            <p class="text-red-600">
                Êtes-vous sûr ? Cette action est irréversible.
                Les quantités seront automatiquement restituées aux compartiments concernés.
            </p>

            <div class="bg-red-50 border border-red-200 rounded-md p-3">
                <p class="text-sm text-red-800">
                    <strong>Attention :</strong> Les quantités des chargements supprimés seront automatiquement ajoutées
                    aux compartiments correspondants.
                </p>
            </div>

            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showBulkDeleteModal', false)" variant="ghost" class="pl-4">
                    Annuler
                </flux:button>
                <flux:button wire:click="bulkDelete" variant="danger" class="pl-4">
                    Supprimer tout de même
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal de stokage --}}
    <flux:modal wire:model="showStorageModal" class="w-full max-w-md">
        <form wire:submit.prevent="storeStorage" class="space-y-6">
            <flux:heading size="lg">Stocker le chargement</flux:heading>
            <flux:separator class="my-3"/>

            <flux:date-picker wire:model="storageForm.date" label="Date de stockage" required/>
            <flux:select wire:model="storageForm.deposit_id" label="Dépôt de stockage" required searchable>
                <flux:select.option value="">-- Sélectionner --</flux:select.option>
                @foreach(Deposit::where('is_stokage', true)->pluck('name', 'id') as $id => $name)
                    <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="storageForm.quantity" label="Quantité stockée (L)" type="number" step="0.01"
                        min="0.01" required/>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showStorageModal', false)" variant="ghost" class="pl-4">Annuler
                </flux:button>
                <flux:button type="submit" variant="primary" class="pl-4">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Modal: Liste des véhicules (chargements non facturés) pour un produit -->
    <flux:modal wire:model="showProductVehiclesModal" class="min-w-5xl">
        <div class="space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <flux:heading size="lg">Liste des chargements  – {{ $statsProductName }}</flux:heading>
                    <flux:text class="text-gray-600">Chargements non facturés: {{ $statsTotal }}</flux:text>
                </div>
                <div class="flex items-center gap-2">
                    <flux:button icon="printer" variant="ghost" wire:click="printProductVehicles">
                        Imprimer
                    </flux:button>
                    <flux:button icon="arrow-down-tray" variant="primary" wire:click="exportProductVehicles" class="mr-10">
                        Exporter en Excel
                    </flux:button>
                </div>
            </div>
            <flux:separator />

            <div class="overflow-x-auto max-h-[70vh]">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Véhicule</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Citerne</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dépôt</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Produit</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Position</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Quantité (L)</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($statsVehicleRows as $row)
                            <tr>
                                <td class="px-4 py-2 text-sm">{{ \Carbon\Carbon::parse($row['date'])->format('d-m-Y') ?? '' }}</td>
                                <td class="px-4 py-2 text-sm">{{ $row['code'] ?? '' }}</td>
                                <td class="px-4 py-2 text-sm">{{ $row['vehicle'] ?? '' }}</td>
                                <td class="px-4 py-2 text-sm">{{ $row['trailer'] ?? '' }}</td>
                                <td class="px-4 py-2 text-sm">{{ $row['deposit'] ?? '' }}</td>
                                <td class="px-4 py-2 text-sm">{{ $row['product'] ?? '' }}</td>
                                <td class="px-4 py-2 text-sm">{{ $row['destination'] ?? '' }}</td>
                                <td class="px-4 py-2 text-sm text-right font-mono">{{ number_format($row['quantity'] ?? 0, 0, '', ' ') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-6 text-center text-gray-500">Aucune donnée</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showCloseModal" class="min-w-lg">
            <div class="space-y-4">
                <flux:heading size="lg">Clôturer le chargement</flux:heading>
                <flux:separator class="my-3"/>

                <flux:callout icon="exclamation-triangle" color="amber">
                    Cette action marquera le chargement comme terminé
                    et remettra le véhicule en statut « Disponible ».
                </flux:callout>

                <div class="flex justify-end space-x-3">
                    <flux:button wire:click="$set('showCloseModal', false)" variant="ghost" class="pl-4">
                        Annuler
                    </flux:button>
                    <flux:button wire:click="closeLoading" variant="primary" class="pl-4">
                        Confirmer la clôture
                    </flux:button>
                </div>
            </div>
        </flux:modal>

    <flux:modal wire:model="showReopenModal" class="min-w-lg">
            <div class="space-y-4">
                <flux:heading size="lg">Ré-ouvrir le chargement</flux:heading>
                <flux:separator class="my-3"/>

                <flux:callout icon="exclamation-triangle" color="amber">
                    Cette action ré-ouvrira le chargement
                    et remettra le véhicule comme « Indisponible » pour un futur chargement.
                </flux:callout>

                <div class="flex justify-end space-x-3">
                    <flux:button wire:click="$set('showReopenModal', false)" variant="ghost" class="pl-4">
                        Annuler
                    </flux:button>
                    <flux:button wire:click="reopenLoading" variant="primary" class="pl-4">
                        Confirmer la ré-ouverture
                    </flux:button>
                </div>
            </div>
        </flux:modal>
</div>
