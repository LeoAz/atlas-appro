<?php

use App\Models\Appro\StorageVoucher;
use App\Models\Appro\Storage;
use App\Models\Operation\Compartement;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    /* --------------------------
       FILTRES
    -------------------------- */
    public string $search = '';
    public ?int $selectedDeposit = null;
    public ?int $selectedProduct = null;
    public ?array $dateRange = [];

    /* --------------------------
       SUPPRESSION
    -------------------------- */
    public bool $showConfirmDeleteModal = false;
    public ?int $deletingId = null;

    /* --------------------------
       REQUÊTE FILTRÉE
    -------------------------- */
    private function vouchers()
    {
        return StorageVoucher::with(['storage.loading.product', 'storage.deposit'])
            ->when($this->search, fn($q) => $q
                ->whereHas('storage.loading.product', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
                ->orWhere('code', 'like', "%{$this->search}%")
            )
            ->when($this->selectedDeposit, fn($q) => $q->whereHas('storage', fn($b) => $b->where('deposit_id', $this->selectedDeposit)))
            ->when($this->selectedProduct, fn($q) => $q->whereHas('storage.loading', fn($b) => $b->where('product_id', $this->selectedProduct)))
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('date_voucher', [$this->dateRange['start'], $this->dateRange['end']])
            )
            ->orderByDesc('date_voucher')
            ->simplePaginate(30);
    }

    /* --------------------------
       ACTIONS
    -------------------------- */
    public function confirmDelete(int $id): void
    {
        $this->deletingId   = $id;
        $this->showConfirmDeleteModal = true;
    }

    public function delete(): void
    {
        $voucher = StorageVoucher::find($this->deletingId);

        if ($voucher) {
            /* On retire la quantité du compartiment */
            Compartement::where([
                'deposit_id' => $voucher->storage->deposit_id,
                'product_id' => $voucher->storage->loading->product_id,
            ])->decrement('quantity', $voucher->storage->quantity);

            $voucher->storage()->delete();   // supprime l’enregistrement storage lié
            $voucher->delete();              // supprime le voucher

            Flux::toast('Bon d\'entrepôt supprimé', variant: 'success');
        }

        $this->reset(['showConfirmDeleteModal', 'deletingId']);
    }

    /* --------------------------
       DONNÉES PASSÉES À LA VUE
    -------------------------- */
    public function with(): array
    {
        return [
            'vouchers'      => $this->vouchers(),
            'deposits'      => Deposit::pluck('name', 'id'),
            'products'      => Product::pluck('name', 'id'),
            'totalVouchers' => StorageVoucher::count(),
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
            ['label' => 'liste des bons d’entrepôt', 'url' => ''],
        ]"/>
    @endsection

    {{-- Empty state --}}
    @if ($totalVouchers === 0)
        <x-ui.empty-state
            title="Aucun bon d’entrepôt"
            description="Aucun bon d’entrepôt n'est disponible pour le moment."
            icon="document-text"
        />
    @else
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        les bons d’entrepôt
                    </div>
                    <p class="text-sm text-zinc-700">Gérez vos bordereaux de stockages</p>
                </div>
            </x-slot>

            {{-- Filtres --}}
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
                    <flux:button @class('pl-4')>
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

            {{-- Tableau --}}
            <flux:table :paginate="$vouchers">
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Bon</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Produit</flux:table.column>
                    <flux:table.column>Qté (L)</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($vouchers as $voucher)
                        <flux:table.row :key="$voucher->id">
                            <flux:table.cell>{{ $voucher->date_voucher->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="font-mono font-semibold">{{ $voucher->code }}</flux:table.cell>
                            <flux:table.cell>{{ $voucher->storage->deposit?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $voucher->storage->loading->product?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ number_format($voucher->storage->quantity, 0, '', ' ') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown class="space-y-1">
                                    <flux:button size="sm" icon="ellipsis-horizontal" variant="ghost"/>
                                    <flux:menu>
                                        <flux:menu.item tag="a" href="{{ route('appro.storage-vouchers.print', $voucher->uuid) }}" icon="arrow-down-tray">
                                            Télécharger
                                        </flux:menu.item>
                                        <flux:menu.item wire:click="confirmDelete({{ $voucher->id }})"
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
            <flux:heading size="lg">Supprimer le bon d’entrepôt</flux:heading>
            <flux:separator/>
            <p class="text-gray-600">
                Cette action est irréversible.<br>
                Le bon ainsi que l’enregistrement de stockage associé seront supprimés et la quantité sera retirée du compartiment.
            </p>
            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showConfirmDeleteModal', false)" variant="ghost" @class('pl-4')>
                    Annuler
                </flux:button>
                <flux:button wire:click="delete" variant="danger" @class('pl-4')>
                    Supprimer
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
