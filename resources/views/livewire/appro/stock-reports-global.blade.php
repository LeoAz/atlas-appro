<?php

use App\Models\Operation\Deposit;
use App\Models\Operation\Compartement;
use App\Models\Operation\DepositStockHistory;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public ?string $depositType = null;
    public ?int $depositId = null;

    public function updatedDepositType(): void
    {
        $this->depositId = null;
    }

    public function getDepositsProperty()
    {
        return Deposit::query()
            ->when($this->depositType, function ($q) {
                if ($this->depositType === 'storage') $q->where('is_stokage', true);
                if ($this->depositType === 'loading') $q->where('is_stokage', false);
            })
            ->get();
    }

    public function updateAllStocks(): void
    {
        $deposits = Deposit::all();
        foreach ($deposits as $deposit) {
            $deposit->updateStockHistory();
        }
        \Flux\Flux::toast('Tous les stocks ont été mis à jour dans l\'historique', variant: 'success');
    }

    public function with(): array
    {
        $query = Deposit::query()
            ->with(['compartments.product', 'provider'])
            ->when($this->depositType, function ($q) {
                if ($this->depositType === 'storage') $q->where('is_stokage', true);
                if ($this->depositType === 'loading') $q->where('is_stokage', false);
            })
            ->when($this->depositId, fn($q) => $q->where('id', $this->depositId));

        $deposits = $query->get();

        return [
            'deposits' => $deposits,
        ];
    }
}; ?>

@section('secondary-menu')
    @include('components.layouts.app.menu.appro')
@endsection

<div class="space-y-6">
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Approvisionnement', 'url' => ''],
            ['label' => 'Rapport de stock Global', 'url' => ''],
        ]"/>
    @endsection

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" class="mb-1">Rapport de Stock Global</flux:heading>
            <flux:subheading>Vue d'ensemble en temps réel de tous vos dépôts</flux:subheading>
        </div>
        <div class="flex items-center gap-2">
            <flux:button wire:click="updateAllStocks" icon="arrow-path" variant="subtle" size="sm">
                Actualiser l'historique
            </flux:button>
            <flux:button icon="printer" variant="subtle" tag="a" href="{{ route('appro.reports.stock.pdf', ['type' => $depositType, 'deposit_id' => $depositId]) }}" size="sm">
                Imprimer PDF
            </flux:button>
            <flux:button icon="arrow-down-tray" variant="primary" tag="a" href="{{ route('appro.reports.stock.export', ['type' => $depositType, 'deposit_id' => $depositId]) }}" size="sm">
                Exporter Excel
            </flux:button>
        </div>
    </div>

    {{-- Filtres et Actions --}}
    <x-ui.card class="overflow-hidden">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="flex items-center gap-3">
                <flux:select wire:model.live="depositType" searchable label="Type de dépôt" placeholder="Tous les types" class="flex-1">
                    <flux:select.option value="">Tous les types</flux:select.option>
                    <flux:select.option value="storage">Dépôts de stockage</flux:select.option>
                    <flux:select.option value="loading">Dépôts de chargement</flux:select.option>
                </flux:select>

                <flux:select wire:model.live="depositId" searchable label="Dépôt" placeholder="Choisir un dépôt" class="flex-1">
                    <flux:select.option value="">Tous les dépôts</flux:select.option>
                    @foreach($this->deposits as $dep)
                        <flux:select.option :value="$dep->id">{{ $dep->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="flex items-end justify-end text-sm text-gray-400 italic pb-2">
                Dernière mise à jour : {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>

        <div class="space-y-4">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Type</flux:table.column>
                    <flux:table.column align="right">Capacité Totale</flux:table.column>
                    <flux:table.column align="right">Stock Total</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($deposits as $deposit)
                        @php
                            $currentStock = $deposit->compartments->sum('quantity');
                        @endphp
                        <flux:table.row :key="$deposit->id">
                            <flux:table.cell>
                                <div class="flex items-center gap-3">
                                    <div @class([
                                        'p-2 rounded-lg shadow-inner shrink-0',
                                        'bg-blue-50 text-blue-600' => $deposit->is_stokage,
                                        'bg-purple-50 text-purple-600' => !$deposit->is_stokage,
                                    ])>
                                        <flux:icon :name="$deposit->is_stokage ? 'building-library' : 'truck'" variant="mini" />
                                    </div>
                                    <div class="flex flex-col text-left">
                                        <span class="font-bold text-gray-900">{{ $deposit->name }}</span>
                                        <span class="text-xs text-gray-400 flex items-center gap-1 uppercase tracking-tighter">
                                            {{ $deposit->city }} @if($deposit->code) • {{ $deposit->code }} @endif
                                        </span>
                                    </div>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" :color="$deposit->is_stokage ? 'blue' : 'purple'" variant="pill">
                                    {{ $deposit->is_stokage ? 'Stockage' : 'Chargement' }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell align="right">
                                <span class="text-sm font-medium text-gray-500 font-mono block text-right">
                                    {{ number_format($deposit->capacity, 0, '', ' ') }}
                                    <span class="text-xs font-normal text-gray-300 ml-0.5">L</span>
                                </span>
                            </flux:table.cell>

                            <flux:table.cell align="right">
                                <span class="font-mono font-bold text-lg text-gray-900 block text-right">
                                    {{ number_format($currentStock, 0, '', ' ') }}
                                    <span class="text-xs font-normal text-gray-400 ml-0.5">L</span>
                                </span>
                            </flux:table.cell>
                        </flux:table.row>

                        {{-- Sous-tableau pour les compartiments --}}
                        @if($deposit->compartments->isNotEmpty())
                            <flux:table.row class="bg-gray-50/50">
                                <flux:table.cell colspan="4" class="py-0 px-0">
                                    <div class="px-6 py-3 border-l-4 border-gray-200 ml-12">
                                        <flux:table variant="outline" class="!bg-white rounded-lg shadow-sm">
                                            <flux:table.columns>
                                                <flux:table.column class="text-[10px] uppercase tracking-wider !py-1">Compartiment</flux:table.column>
                                                <flux:table.column class="text-[10px] uppercase tracking-wider !py-1">Produit</flux:table.column>
                                                <flux:table.column align="right" class="text-[10px] uppercase tracking-wider !py-1">Stock actuel</flux:table.column>
                                            </flux:table.columns>
                                            <flux:table.rows>
                                                @foreach($deposit->compartments as $compartment)
                                                    <flux:table.row>
                                                        <flux:table.cell class="!py-1.5">
                                                            <span class="text-xs font-medium text-gray-700">
                                                                {{ $compartment->name ?: 'Compartiment' }}
                                                            </span>
                                                        </flux:table.cell>
                                                        <flux:table.cell class="!py-1.5">
                                                            <div class="flex items-center gap-2">
                                                                <div class="size-2 rounded-full bg-{{ $compartment->product?->color ?? 'blue' }}-500"></div>
                                                                <span class="text-xs text-gray-600">
                                                                    {{ $compartment->product?->name ?? 'N/A' }}
                                                                </span>
                                                            </div>
                                                        </flux:table.cell>
                                                        <flux:table.cell align="right" class="!py-1.5">
                                                            <div class="text-right">
                                                                <span class="font-mono text-xs font-bold text-gray-900">
                                                                    {{ number_format($compartment->quantity, 0, '', ' ') }} <span class="text-[10px] font-normal text-gray-400">L</span>
                                                                </span>
                                                            </div>
                                                        </flux:table.cell>
                                                    </flux:table.row>
                                                @endforeach
                                            </flux:table.rows>
                                        </flux:table>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endif
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4" class="text-center py-12">
                                <div class="flex flex-col items-center">
                                    <flux:icon name="building-office-2" class="size-8 text-gray-200 mb-2" />
                                    <span class="text-gray-400">Aucun dépôt trouvé</span>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </x-ui.card>
</div>
