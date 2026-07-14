<?php

use App\Models\Appro\Storage;
use App\Models\Operation\Deposit;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    // Filters
    public ?array $dateRange = [];
    public ?int $depositId = null;
    public ?string $depositType = null; // 'storage' or 'loading'

    // Sorting
    public string $sortField = 'storage_date';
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
    public function updatedDepositType(): void
    {
        $this->depositId = null;
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    private function baseQuery()
    {
        return Storage::query()
            ->when($this->depositId, fn($q) => $q->where('deposit_id', $this->depositId))
            ->when($this->depositType, function ($q) {
                if ($this->depositType === 'storage') {
                    $q->whereHas('deposit', fn($dq) => $dq->where('is_stokage', true));
                } elseif ($this->depositType === 'loading') {
                    $q->whereHas('deposit', fn($dq) => $dq->where('is_stokage', false));
                }
            })
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('storage_date', [$this->dateRange['start'], $this->dateRange['end']])
            );
    }

    private function filteredQuery()
    {
        return $this->baseQuery()->with(['deposit', 'loading.product', 'loading.vehicle']);
    }

    public function with(): array
    {
        $filtered = $this->filteredQuery()->orderBy($this->sortField, $this->sortDirection);
        $page = (clone $filtered)->simplePaginate(30);

        $totals = $this->baseQuery()
            ->selectRaw('SUM(quantity) as qty_sum')
            ->first();
        $sumQty = (int) ($totals->qty_sum ?? 0);

        $depositsQuery = Deposit::query();
        if ($this->depositType === 'storage') {
            $depositsQuery->where('is_stokage', true);
        } elseif ($this->depositType === 'loading') {
            $depositsQuery->where('is_stokage', false);
        }
        $deposits = $depositsQuery->pluck('name', 'id');

        return [
            'rows' => $page,
            'deposits' => $deposits,
            'sumQty' => $sumQty,
            'totalCount' => Storage::count(),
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
            ['label' => 'Rapport dépôts (stockage)', 'url' => ''],
        ]"/>
    @endsection

    <x-ui.card>
        <x-slot name="header">
            <div>
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                    Rapports des dépôts
                </div>
                <p class="text-sm text-zinc-700">Filtrez par période et par dépôt</p>
            </div>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('appro.storage-reports.pdf', [
                        'start' => $dateRange['start'] ?? null,
                        'end' => $dateRange['end'] ?? null,
                        'deposit_id' => $depositId,
                        'deposit_type' => $depositType,
                    ]) }}"
                    target="_blank"
                >
                    <flux:button icon="printer" variant="ghost">Imprimer PDF</flux:button>
                </a>
                <a
                    href="{{ route('appro.storage-reports.export', [
                        'start' => $dateRange['start'] ?? null,
                        'end' => $dateRange['end'] ?? null,
                        'deposit_id' => $depositId,
                        'deposit_type' => $depositType,
                    ]) }}"
                    target="_blank"
                >
                    <flux:button icon="arrow-down-tray" variant="primary">Exporter Excel</flux:button>
                </a>
            </div>
        </x-slot>

        <div class="flex flex-wrap items-center gap-3 mb-4">
            <flux:date-picker mode="range" wire:model.live="dateRange" locale="fr-FR" placeholder="Filtrer par date" class="min-w-[240px]" />

            <flux:dropdown>
                <flux:button icon="tag">
                    @if($depositType === 'storage') Dépôts de stockage @elseif($depositType === 'loading') Dépôts de chargement @else Type de dépôt @endif
                </flux:button>
                <flux:menu>
                    <flux:menu.item wire:click="$set('depositType', null)">Tous les types</flux:menu.item>
                    <flux:menu.item wire:click="$set('depositType', 'storage')">Dépôts de stockage</flux:menu.item>
                    <flux:menu.item wire:click="$set('depositType', 'loading')">Dépôts de chargement</flux:menu.item>
                </flux:menu>
            </flux:dropdown>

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
        </div>

        <flux:table :paginate="$rows">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortField === 'storage_date'" :direction="$sortDirection" wire:click="sortBy('storage_date')">Date</flux:table.column>
                <flux:table.column>Véhicule / Citerne</flux:table.column>
                <flux:table.column>Quantité</flux:table.column>
                <flux:table.column>Produit</flux:table.column>
                <flux:table.column>Dépôt</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach($rows as $row)
                    @php
                        $veh = optional($row->loading?->vehicle)->registration_number;
                        $trl = optional($row->loading?->vehicle)->trailer_number;
                        $vehLabel = trim(($veh ?? '-') . ($trl ? ' / ' . $trl : ''));
                    @endphp
                    <flux:table.row :key="$row->id">
                        <flux:table.cell>{{ $row->storage_date?->format('d/m/Y') }}</flux:table.cell>
                        <flux:table.cell>{{ $vehLabel }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ number_format((float)$row->quantity, 0, '', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ optional($row->loading?->product)->name }}</flux:table.cell>
                        <flux:table.cell>{{ $row->deposit?->name }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>

        <div class="flex justify-end mt-2 text-sm">
            <div class="px-3 py-2 rounded bg-zinc-50 border border-zinc-200">
                <span><span class="text-zinc-600">Total Quantité:</span> <span class="font-mono font-semibold">{{ number_format($sumQty, 0, '', ' ') }}</span></span>
            </div>
        </div>
    </x-ui.card>
</div>
