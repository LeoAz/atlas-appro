<?php

use App\Models\Appro\Loading;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Vehicle;
use App\Enums\LoadingStatus;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    // Filters
    public ?array $dateRange = [];
    public ?int $depositId = null;
    public ?int $vehicleId = null;

    // Sorting
    public string $sortField = 'date_loading';
    public string $sortDirection = 'desc';

    public function mount(): void
    {
        // Default to current month if no date range specified
        if (!$this->dateRange || !isset($this->dateRange['start'], $this->dateRange['end'])) {
            $this->dateRange = [
                'start' => now()->startOfMonth()->toDateString(),
                'end' => now()->endOfMonth()->toDateString(),
            ];
        }
    }

    public function updatedDateRange(): void { $this->resetPage(); }
    public function updatedDepositId(): void { $this->resetPage(); }
    public function updatedVehicleId(): void { $this->resetPage(); }

    public function sortBy(string $field): void
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    private function baseQuery()
    {
        return Loading::query()
            ->when($this->depositId, fn($q) => $q->where('deposit_id', $this->depositId))
            ->when($this->vehicleId, fn($q) => $q->where('vehicle_id', $this->vehicleId))
            ->when(
                $this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('date_loading', [$this->dateRange['start'], $this->dateRange['end']])
            );
    }

    private function filteredQuery()
    {
        return $this->baseQuery()->with(['vehicle', 'product', 'deposit', 'items.sale.client', 'expenses']);
    }

    public function with(): array
    {
        $filtered = $this->filteredQuery()->orderBy($this->sortField, $this->sortDirection);
        $page = (clone $filtered)->paginate(30);

        $totals = $this->baseQuery()
            ->selectRaw('SUM(quantity) as qty_sum')
            ->first();
        $sumQty = (int) ($totals->qty_sum ?? 0);

        // Calcul des totaux financiers pour la période
        $allLoadings = $this->baseQuery()->with(['items', 'expenses'])->get();
        $sumVente = $allLoadings->sum(fn($l) => $l->total_sale);
        $sumCharges = $allLoadings->sum(fn($l) => $l->total_expenses);
        $sumMarge = $sumVente - $sumCharges;

        return [
            'rows' => $page,
            'deposits' => Deposit::pluck('name', 'id'),
            'vehicles' => Vehicle::orderBy('registration_number')->get(),
            'sumQty' => $sumQty,
            'sumVente' => $sumVente,
            'sumCharges' => $sumCharges,
            'sumMarge' => $sumMarge,
            'totalCount' => Loading::count(),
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
            ['label' => 'Rapport chargements (véhicules)', 'url' => ''],
        ]"/>
    @endsection

    <x-ui.card>
        <x-slot name="header">
            <div>
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                    Rapports des chargements (véhicules)
                </div>
                <p class="text-sm text-zinc-700">Filtrez par période, dépôt et véhicule</p>
            </div>
            <a
                href="{{ route('appro.loading-reports.export', [
                    'start' => $dateRange['start'] ?? null,
                    'end' => $dateRange['end'] ?? null,
                    'deposit_id' => $depositId,
                    'vehicle_id' => $vehicleId,
                ]) }}"
                target="_blank"
            >
                <flux:button icon="arrow-down-tray" variant="primary">Exporter Excel</flux:button>
            </a>
        </x-slot>

        <div class="flex flex-wrap items-center gap-3 mb-4">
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
                <flux:button icon="truck">
                    {{ $vehicleId ? ($vehicles->where('id', $vehicleId)->first()?->registration_number ?? 'Véhicule') : 'Tous les véhicules' }}
                </flux:button>
                <flux:menu>
                    <flux:menu.item wire:click="$set('vehicleId', null)">Tous les véhicules</flux:menu.item>
                    <flux:menu.separator/>
                    @foreach($vehicles as $vehicle)
                        <flux:menu.item wire:click="$set('vehicleId', {{ $vehicle->id }})">{{ $vehicle->registration_number }}</flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>
        </div>

        <flux:table :paginate="$rows">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortField === 'date_loading'" :direction="$sortDirection" wire:click="sortBy('date_loading')">Date</flux:table.column>
                <flux:table.column>Véhicule</flux:table.column>
                <flux:table.column>Produit - Qté</flux:table.column>
                <flux:table.column>Vente</flux:table.column>
                <flux:table.column>Charges</flux:table.column>
                <flux:table.column>Marge</flux:table.column>
                <flux:table.column>Rentabilité</flux:table.column>
                <flux:table.column>État</flux:table.column>
                <flux:table.column>Client</flux:table.column>
                <flux:table.column align="right">Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach($rows as $row)
                    @php $clientName = optional(optional($row->items->first())->sale?->client)->name; @endphp
                    <flux:table.row :key="$row->id">
                        <flux:table.cell>{{ $row->date_loading?->format('d/m/Y') }}</flux:table.cell>
                        <flux:table.cell>{{ $row->vehicle?->registration_number }}</flux:table.cell>
                        <flux:table.cell>{{ $row->product?->name }} - {{ number_format((float)$row->quantity, 0, '', ' ') }} L</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ number_format($row->total_sale, 0, '', ' ') }}</flux:table.cell>
                        <flux:table.cell class="font-mono text-red-600">{{ number_format($row->total_expenses, 0, '', ' ') }}</flux:table.cell>
                        <flux:table.cell class="font-mono font-bold {{ $row->margin >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format($row->margin, 0, '', ' ') }}
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge :variant="$row->margin >= 0 ? 'success' : 'danger'" size="sm">
                                {{ $row->margin >= 0 ? 'Rentable' : 'Perte' }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            @php $statusEnum = LoadingStatus::tryFrom($row->status); @endphp
                            <flux:badge size="sm" color="zinc" inset="top bottom">
                                {{ $statusEnum?->label() ?? $row->status }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>{{ $clientName }}</flux:table.cell>
                        <flux:table.cell align="right">
                            <flux:button size="sm" variant="ghost" icon="eye" href="{{ route('appro.loadings.details', $row->uuid) }}" inset="top bottom" />
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>

        <div class="flex flex-wrap justify-end gap-4 mt-4 text-sm">
            <div class="px-3 py-2 rounded bg-zinc-50 border border-zinc-200">
                <span><span class="text-zinc-600">Total Quantité:</span> <span class="font-mono font-semibold">{{ number_format($sumQty, 0, '', ' ') }} L</span></span>
            </div>
            <div class="px-3 py-2 rounded bg-blue-50 border border-blue-200">
                <span><span class="text-blue-600">Total Vente:</span> <span class="font-mono font-semibold">{{ number_format($sumVente, 0, '', ' ') }} FCFA</span></span>
            </div>
            <div class="px-3 py-2 rounded bg-red-50 border border-red-200">
                <span><span class="text-red-600">Total Charges:</span> <span class="font-mono font-semibold">{{ number_format($sumCharges, 0, '', ' ') }} FCFA</span></span>
            </div>
            <div class="px-3 py-2 rounded {{ $sumMarge >= 0 ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' }}">
                <span><span class="{{ $sumMarge >= 0 ? 'text-green-600' : 'text-red-600' }}">Total Marge:</span> <span class="font-mono font-semibold">{{ number_format($sumMarge, 0, '', ' ') }} FCFA</span></span>
            </div>
        </div>
    </x-ui.card>
</div>
