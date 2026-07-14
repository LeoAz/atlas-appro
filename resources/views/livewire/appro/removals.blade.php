<?php

use App\Models\Appro\Removal;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use App\Models\Exploitation\Vehicle;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    /* filtres */
    public string $search = '';
    public ?int $selectedDeposit = null;
    public ?int $selectedVehicle = null;
    public ?int $selectedProduct = null;
    public ?array $dateRange = [];

    /* suppression */
    public bool $showConfirmDeleteModal = false;
    public ?int $deletingId = null;

    /* query filtrée */
    private function removals()
    {
        return Removal::with(['loading.product', 'loading.deposit', 'loading.vehicle'])
            ->when($this->search, fn($q) => $q
                ->whereHas('loading.product', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('loading.vehicle', fn($b) => $b->where('registration_number', 'like', "%{$this->search}%"))
            )
            ->when($this->selectedDeposit, fn($q) => $q->whereHas('loading', fn($b) => $b->where('deposit_id', $this->selectedDeposit)))
            ->when($this->selectedVehicle, fn($q) => $q->whereHas('loading', fn($b) => $b->where('vehicle_id', $this->selectedVehicle)))
            ->when($this->selectedProduct, fn($q) => $q->whereHas('loading', fn($b) => $b->where('product_id', $this->selectedProduct)))
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('date_removal', [$this->dateRange['start'], $this->dateRange['end']])
            )
            ->orderByDesc('date_removal')
            ->simplePaginate(30);
    }

    /* ouvrir la modale de suppression */
    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showConfirmDeleteModal = true;
    }

    /* suppression réelle */
    public function delete(): void
    {
        $removal = Removal::find($this->deletingId);
        if ($removal) {
            $removal->delete();
            Flux::toast('Bon de chargemnt supprimé', variant: 'success');
        }

        $this->reset(['showConfirmDeleteModal', 'deletingId']);
    }

    /* données passées à la vue */
    public function with(): array
    {
        return [
            'removals' => $this->removals(),
            'deposits' => Deposit::pluck('name', 'id'),
            'vehicles' => Vehicle::pluck('registration_number', 'id'),
            'products' => Product::pluck('name', 'id'),
            'totalRemovals' => Removal::count(),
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
            ['label' => 'liste des bons de retrait', 'url' => ''],
        ]"/>
    @endsection

    {{-- empty-state --}}
    @if ($totalRemovals === 0)
        <x-ui.empty-state
            title="Aucun bon de retrait"
            description="Aucun bon de chargement n'est disponible pour le moment."
            icon="document-text"
        />
    @else
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        les bons de chargements
                    </div>
                    <p class="text-sm text-zinc-700">Gérez vos bons de chargements</p>
                </div>
            </x-slot>

            {{-- filtres --}}
            <div class="flex items-center gap-4 mb-4">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher…" class="flex-1 max-w-xs"/>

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

                <flux:dropdown>
                    <flux:button icon="truck">
                        {{ $selectedVehicle ? ($vehicles[$selectedVehicle] ?? 'Véhicules') : 'Véhicules' }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item wire:click="$set('selectedVehicle', null)">Tous</flux:menu.item>
                        <flux:menu.separator/>
                        @foreach($vehicles as $id => $registration)
                            <flux:menu.item wire:click="$set('selectedVehicle', {{ $id }})">{{ $registration }}</flux:menu.item>
                        @endforeach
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
            <flux:table :paginate="$removals">
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Bon</flux:table.column>
                    <flux:table.column>Véhicule</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Produit</flux:table.column>
                    <flux:table.column>Qté (L)</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($removals as $removal)
                        <flux:table.row :key="$removal->id">
                            <flux:table.cell>{{ $removal->date_removal->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="font-mono font-semibold">{{ $removal->code }}</flux:table.cell>
                            <flux:table.cell>{{ $removal?->loading?->vehicle?->registration_number ?? '-' }} / {{ $removal?->loading?->vehicle?->trailer_number ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $removal?->loading?->deposit?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $removal?->loading?->product?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ number_format($removal?->loading?->quantity, 0, '', ' ') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown>
                                    <flux:button size="sm" icon="ellipsis-horizontal" variant="ghost"/>
                                    <flux:menu>
                                        @php($loadingUuid = $removal?->loading?->uuid)
                                        @if($loadingUuid)
                                            <flux:menu.item tag="a"
                                                            href="{{ route('appro.loadings.bc', $loadingUuid) }}"
                                                            icon="arrow-down-tray">
                                                Télécharger
                                            </flux:menu.item>
                                        @else
                                            <flux:menu.item disabled icon="arrow-down-tray">
                                                Télécharger indisponible
                                            </flux:menu.item>
                                        @endif
                                        <flux:menu.separator/>
                                        <flux:menu.item wire:click="confirmDelete({{ $removal->id }})"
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
            <flux:heading size="lg">Supprimer le bon de retrait</flux:heading>
            <flux:separator/>
            <p class="text-gray-600">
                Cette action est irréversible.<br>
                Le bon de retrait sera définitivement supprimé.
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
</div>
