<?php

use App\Models\Appro\PurchaseVoucher;
use App\Models\Operation\Compartement;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use App\Models\Exploitation\Provider;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    /* filtres */
    public string $search = '';
    public ?int $selectedDeposit = null;
    public ?int $selectedProvider = null;
    public ?int $selectedProduct = null;
    public ?array $dateRange = [];

    /* suppression */
    public bool $showConfirmDeleteModal = false;
    public ?int $deletingId = null;

    /* query filtrée */
    private function vouchers()
    {
        return PurchaseVoucher::whereHas('purchase')
            ->with(['purchase.product', 'purchase.deposit', 'purchase.provider'])
            ->when($this->search, fn($q) => $q
                ->whereHas('purchase.product', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('purchase.provider', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
            )
            ->when($this->selectedDeposit, fn($q) => $q->whereHas('purchase', fn($b) => $b->where('deposit_id', $this->selectedDeposit)))
            ->when($this->selectedProvider, fn($q) => $q->whereHas('purchase', fn($b) => $b->where('provider_id', $this->selectedProvider)))
            ->when($this->selectedProduct, fn($q) => $q->whereHas('purchase', fn($b) => $b->where('product_id', $this->selectedProduct)))
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('date', [$this->dateRange['start'], $this->dateRange['end']])
            )
            ->orderByDesc('date')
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
        $voucher = PurchaseVoucher::find($this->deletingId);
        if ($voucher) {
            /* on restitue la quantité dans le compartiment */
            Compartement::where([
                'deposit_id' => $voucher->purchase->deposit_id,
                'product_id' => $voucher->purchase->product_id,
            ])->decrement('quantity', $voucher->purchase->quantity);

            $voucher->purchase->delete();
            Flux::toast('Bon d\'achat supprimé', variant: 'success');
        }

        $this->reset(['showConfirmDeleteModal', 'deletingId']);
    }

    /* données passées à la vue */
    public function with(): array
    {
        return [
            'vouchers' => $this->vouchers(),
            'deposits' => Deposit::pluck('name', 'id'),
            'providers' => Provider::pluck('name', 'id'),
            'products' => Product::pluck('name', 'id'),
            'totalVouchers' => PurchaseVoucher::count(),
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
            ['label' => 'liste des borderaux d\'achat', 'url' => ''],
        ]"/>
    @endsection

    {{-- tableau / empty-state --}}
    @if ($totalVouchers === 0)
        <x-ui.empty-state
            title="Aucun bordereau"
            description="Aucun bordereau d'achat n'est disponible pour le moment."
            icon="document-text"
        >
        </x-ui.empty-state>
    @else
        <x-ui.card>
                <x-slot name="header">
                    <div>
                        <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                            les bordereaux d'achat
                        </div>
                        <p class="text-sm text-zinc-700">Gérez vos bordereaux d'achats</p>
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
                        <flux:button icon="users">
                            {{ $selectedProvider ? ($providers[$selectedProvider] ?? 'Fournisseurs') : 'Fournisseurs' }}
                        </flux:button>
                        <flux:menu>
                            <flux:menu.item wire:click="$set('selectedProvider', null)">Tous</flux:menu.item>
                            <flux:menu.separator/>
                            @foreach($providers as $id => $name)
                                <flux:menu.item wire:click="$set('selectedProvider', {{ $id }})">{{ $name }}</flux:menu.item>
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

                {{-- tableau --}}
                <flux:table :paginate="$vouchers">
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Bon</flux:table.column>
                        <flux:table.column>Fournisseur</flux:table.column>
                        <flux:table.column>Dépôt</flux:table.column>
                        <flux:table.column>Produit</flux:table.column>
                        <flux:table.column>Qté (L)</flux:table.column>
                        <flux:table.column>Total</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach($vouchers as $voucher)
                            <flux:table.row :key="$voucher->id">
                                <flux:table.cell>{{ $voucher->date->format('d/m/Y') }}</flux:table.cell>
                                <flux:table.cell class="font-mono font-semibold">{{ $voucher->code }}</flux:table.cell>
                                <flux:table.cell>{{ $voucher->purchase?->provider?->name ?? '-' }}</flux:table.cell>
                                <flux:table.cell>{{ $voucher->purchase?->deposit?->name ?? '-' }}</flux:table.cell>
                                <flux:table.cell>{{ $voucher->purchase?->product?->name ?? '-' }}</flux:table.cell>
                                <flux:table.cell class="font-mono">{{ number_format($voucher->purchase?->quantity ?? 0, 0, '', ' ') }}</flux:table.cell>
                                <flux:table.cell class="font-mono">{{ number_format($voucher->purchase?->total_price ?? 0, 0, '', ' ') }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:dropdown class="space-y-1">
                                        <flux:button size="sm" icon="ellipsis-horizontal" variant="ghost"/>
                                        <flux:menu>
                                            <flux:menu.item tag="a"
                                                            href="{{ route('appro.purchase-vouchers.print', $voucher->uuid) }}"
                                                            icon="arrow-down-tray">
                                                Telecharger
                                            </flux:menu.item>
                                            <flux:menu.separator/>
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
            <flux:heading size="lg">Supprimer le bon d’achat</flux:heading>
            <flux:separator/>
            <p class="text-gray-600">
                Cette action est irréversible.<br>
                Le bon ainsi que l’achat associé seront supprimés et la quantité sera retirée du compartiment.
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
