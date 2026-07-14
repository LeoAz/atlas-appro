<?php

use App\Models\Sale\Sale;
use App\Models\Operation\Deposit;
use App\Enums\SaleType;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    // Filters
    public ?array $dateRange = [];
    public ?int $depositId = null;
    public ?string $saleType = null;

    // Sorting
    public string $sortField = 'sale_date';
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
    public function updatedSaleType(): void { $this->resetPage(); }

    public function sortBy(string $field): void
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    private function baseQuery()
    {
        return Sale::query()
            ->when($this->depositId, fn($q) => $q->where('deposit_id', $this->depositId))
            ->when($this->saleType, fn($q) => $q->where('type', $this->saleType))
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('sale_date', [$this->dateRange['start'], $this->dateRange['end']])
            );
    }

    private function filteredQuery()
    {
        return $this->baseQuery()->with(['deposit', 'client', 'items']);
    }

    public function with(): array
    {
        $filtered = $this->filteredQuery()->orderBy($this->sortField, $this->sortDirection);
        $page = (clone $filtered)->simplePaginate(30);

        // Compute totals with a single aggregate query (avoid loading all rows and duplicate eager loads)
        $totals = $this->baseQuery()
            ->selectRaw('SUM(CASE WHEN type = "LOADING_SALE" THEN (SELECT SUM(quantity) FROM items WHERE items.sale_id = sales.id) ELSE quantity END) as qty_sum, SUM(COALESCE(sale_total, unit_price * quantity)) as total_sum')
            ->first();
        $sumQty = (int) ($totals->qty_sum ?? 0);
        $sumTotal = (int) ($totals->total_sum ?? 0);

        return [
            'rows' => $page,
            'deposits' => Deposit::pluck('name', 'id'),
            'saleTypes' => collect(SaleType::cases())->mapWithKeys(fn($c) => [$c->value => $c->label()]),
            'totalCount' => Sale::count(),
            'sumQty' => $sumQty,
            'sumTotal' => $sumTotal,
        ];
    }
}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.sale')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Vente', 'url' => ''],
            ['label' => 'Rapport de chiffre d\'affaires', 'url' => ''],
        ]"/>
    @endsection

    <x-ui.card>
        <x-slot name="header">
            <div>
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                    Rapport de chiffre d'affaires
                </div>
                <p class="text-sm text-zinc-700">Filtrez par période, dépôt et type de vente</p>
            </div>
            <a
                href="{{ route('sale.turnover-reports.export', [
                    'start' => $dateRange['start'] ?? null,
                    'end' => $dateRange['end'] ?? null,
                    'deposit_id' => $depositId,
                    'sale_type' => $saleType,
                ]) }}"
                target="_blank"
            >
                <flux:button icon="arrow-down-tray" variant="primary">Exporter Excel</flux:button>
            </a>
        </x-slot>

        <div class="flex flex-wrap items-center gap-3 mb-4">
            <flux:date-picker mode="range" wire:model.live="dateRange" locale="fr-FR" placeholder="Filtrer par date" class="min-w-[240px]" />

            <flux:dropdown>
                <flux:button icon="building-storefront">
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
                <flux:button icon="tag">
                    {{ $saleType ? ($saleTypes[$saleType] ?? 'Type de vente') : 'Tous les types' }}
                </flux:button>
                <flux:menu>
                    <flux:menu.item wire:click="$set('saleType', null)">Tous les types</flux:menu.item>
                    <flux:menu.separator/>
                    @foreach($saleTypes as $value => $label)
                        <flux:menu.item wire:click="$set('saleType', '{{ $value }}')">{{ $label }}</flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>
        </div>

        <flux:table :paginate="$rows">
            <flux:table.columns>
                <flux:table.column>Code</flux:table.column>
                <flux:table.column sortable :sorted="$sortField === 'sale_date'" :direction="$sortDirection" wire:click="sortBy('sale_date')">Date</flux:table.column>
                <flux:table.column>Quantité</flux:table.column>
                <flux:table.column>Client</flux:table.column>
                <flux:table.column>P.Unitaire</flux:table.column>
                <flux:table.column>Prix total</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach($rows as $row)
                    @php
                        $is_loading_sale = $row->type === \App\Enums\SaleType::LOADING_SALE->value;
                        $display_qty = $is_loading_sale ? $row->items->sum('quantity') : $row->quantity;
                        $display_pu = $is_loading_sale ? ($row->items->first()?->unit_price ?? 0) : $row->unit_price;
                    @endphp
                    <flux:table.row :key="$row->id">
                        <flux:table.cell class="font-mono">{{ $row->code }}</flux:table.cell>
                        <flux:table.cell>{{ $row->sale_date?->format('d/m/Y') }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ number_format((float)$display_qty, 0, '', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ $row->client?->name }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ number_format((float)$display_pu, 0, '', ' ') }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ number_format((float)($row->sale_total ?? $row->unit_price * $row->quantity), 0, '', ' ') }}</flux:table.cell>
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
