<?php

use App\Models\Appro\Purchase;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    // Filters
    public ?array $dateRange = [];
    public ?int $depositId = null;
    public ?int $productId = null;
    public string $search = '';

    // Sorting
    public string $sortField = 'date_purchase';
    public string $sortDirection = 'desc';

    public function mount(): void
    {
        if (!$this->dateRange || !isset($this->dateRange['start'], $this->dateRange['end'])) {
            $this->dateRange = [
                'start' => now()->startOfMonth()->toDateString(),
                'end' => now()->endOfMonth()->toDateString(),
            ];
        }
    }

    public function updatedDateRange(): void { $this->resetPage(); }
    public function updatedDepositId(): void { $this->resetPage(); }
    public function updatedProductId(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function sortBy(string $field): void
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    private function baseQuery()
    {
        return Purchase::query()
            ->when($this->search, fn($q) => $q
                ->whereHas('product', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('deposit', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
            )
            ->when($this->depositId, fn($q) => $q->where('deposit_id', $this->depositId))
            ->when($this->productId, fn($q) => $q->where('product_id', $this->productId))
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('date_purchase', [$this->dateRange['start'], $this->dateRange['end']])
            );
    }

    private function filteredQuery()
    {
        return $this->baseQuery()->with(['deposit', 'product']);
    }

    public function with(): array
    {
        $filtered = $this->filteredQuery()->orderBy($this->sortField, $this->sortDirection);
        $page = (clone $filtered)->simplePaginate(30);

        // totals via single aggregate query
        $totals = $this->baseQuery()
            ->selectRaw('SUM(quantity) as qty_sum, SUM(COALESCE(total_price, unit_price * quantity)) as total_sum')
            ->first();
        $sumQty = (int) ($totals->qty_sum ?? 0);
        $sumTotal = (int) ($totals->total_sum ?? 0);

        return [
            'rows' => $page,
            'deposits' => Deposit::pluck('name', 'id'),
            'products' => Product::pluck('name', 'id'),
            'totalCount' => Purchase::count(),
            'sumQty' => $sumQty,
            'sumTotal' => $sumTotal,
        ];
    }
}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.appro')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Approvisionnement', 'url' => ''],
            ['label' => 'Rapport des achats', 'url' => ''],
        ]"/>
    @endsection

    <x-ui.card>
        <x-slot name="header">
            <div>
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                    Rapports des achats
                </div>
                <p class="text-sm text-zinc-700">Filtrez par période, dépôt et produit</p>
            </div>
            <a
                href="{{ route('appro.purchase-reports.export', [
                    'start' => $dateRange['start'] ?? null,
                    'end' => $dateRange['end'] ?? null,
                    'deposit_id' => $depositId,
                    'product_id' => $productId,
                    'search' => $search ?: null,
                ]) }}"
                target="_blank"
            >
                <flux:button icon="arrow-down-tray" variant="primary" color="emerald">Exporter Excel</flux:button>
            </a>
        </x-slot>

        <div class="flex flex-wrap items-center gap-3 mb-4">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher..." icon="magnifying-glass" class="max-w-xs" />

            <flux:date-picker mode="range" wire:model.live="dateRange" locale="fr-FR" placeholder="Filtrer par date" class="min-w-[240px]" />

            <flux:dropdown>
                <flux:button icon="bars-2">
                    {{ $depositId ? ($deposits[$depositId] ?? 'Dépôt') : 'Tous les dépôts' }}
                </flux:button>
                <flux:menu>
                    <flux:menu.item wire:click="$set('depositId', null)">Tous les dépôts</flux:menu.item>
                    <flux:menu.separator/>
                    @foreach($deposits as $id => $name)
                        <flux:menu.item wire:click="$set('depositId', {{ $id }})">{{ $name }}</flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>

            <flux:dropdown>
                <flux:button icon="beaker">
                    {{ $productId ? ($products[$productId] ?? 'Produit') : 'Tous les produits' }}
                </flux:button>
                <flux:menu>
                    <flux:menu.item wire:click="$set('productId', null)">Tous les produits</flux:menu.item>
                    <flux:menu.separator/>
                    @foreach($products as $id => $name)
                        <flux:menu.item wire:click="$set('productId', {{ $id }})">{{ $name }}</flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>
        </div>

        <flux:table :paginate="$rows">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortField === 'date_purchase'" :direction="$sortDirection" wire:click="sortBy('date_purchase')">Date</flux:table.column>
                <flux:table.column>Dépôt</flux:table.column>
                <flux:table.column>Produit</flux:table.column>
                <flux:table.column>Quantité (L)</flux:table.column>
                <flux:table.column>P.U</flux:table.column>
                <flux:table.column>Total</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach($rows as $row)
                    <flux:table.row :key="$row->id">
                        <flux:table.cell>{{ $row->date_purchase?->format('d/m/Y') }}</flux:table.cell>
                        <flux:table.cell>{{ $row->deposit?->name }}</flux:table.cell>
                        <flux:table.cell>{{ $row->product?->name }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ number_format((float)$row->quantity, 0, '', ' ') }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ number_format((float)$row->unit_price, 0, '', ' ') }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ number_format((float)($row->total_price ?? $row->unit_price * $row->quantity), 0, '', ' ') }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>

        <div class="flex justify-end mt-2 text-sm">
            <div class="px-3 py-2 rounded bg-zinc-50 border border-zinc-200">
                <span class="mr-6"><span class="text-zinc-600">Total Quantité:</span> <span class="font-mono font-semibold">{{ number_format($sumQty, 0, '', ' ') }}</span></span>
                <span><span class="text-zinc-600">Total Montant:</span> <span class="font-mono font-semibold">{{ number_format($sumTotal, 0, '', ' ') }}</span></span>
            </div>
        </div>
    </x-ui.card>
</div>
