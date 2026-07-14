<?php

use App\Models\Sale\Payment;
use App\Models\Exploitation\Client;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithPagination;

    // Filters
    public $search = '';
    public ?int $filterClient = null;
    public ?array $dateRange = [];
    public string $sortField = 'payment_date';
    public string $sortDirection = 'desc';

    public function mount()
    {
        if (!$this->dateRange || !isset($this->dateRange['start'], $this->dateRange['end'])) {
            $this->dateRange = [
                'start' => now()->startOfMonth()->toDateString(),
                'end' => now()->endOfMonth()->toDateString(),
            ];
        }
    }

    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterClient() { $this->resetPage(); }
    public function updatedDateRange() { $this->resetPage(); }

    public function sortBy($field)
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    public function with(): array
    {
        $query = Payment::query()
            ->with(['client', 'sale.client'])
            ->when($this->search, function ($q) {
                $q->whereHas('sale', function ($sq) {
                    $sq->where('code', 'like', '%' . $this->search . '%');
                })->orWhere('reference', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterClient, function ($q) {
                $q->whereHas('sale', function ($sq) {
                    $sq->where('client_id', $this->filterClient);
                });
            })
            ->when($this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']), function ($q) {
                $q->whereBetween('payment_date', [$this->dateRange['start'], $this->dateRange['end']]);
            })
            ->orderBy($this->sortField, $this->sortDirection);

        $totals = Payment::query()
            ->when($this->search, function ($q) {
                $q->whereHas('sale', function ($sq) {
                    $sq->where('code', 'like', '%' . $this->search . '%');
                })->orWhere('reference', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterClient, function ($q) {
                $q->whereHas('sale', function ($sq) {
                    $sq->where('client_id', $this->filterClient);
                });
            })
            ->when($this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']), function ($q) {
                $q->whereBetween('payment_date', [$this->dateRange['start'], $this->dateRange['end']]);
            })
            ->selectRaw('SUM(amount) as total_amount')
            ->first();

        return [
            'payments' => $query->paginate(30),
            'clients' => Client::orderBy('name')->get(),
            'totalAmount' => $totals->total_amount ?? 0,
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
            ['label' => 'Rapport des règlements', 'url' => ''],
        ]"/>
    @endsection

    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Rapport des règlements</h1>
            <p class="text-sm text-gray-500">Analyse détaillée des encaissements sur une période donnée</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-ui.card class="bg-emerald-50 border-emerald-200">
                <div class="flex flex-col">
                    <span class="text-xs font-bold text-emerald-600 uppercase">Total Encaissé (période)</span>
                    <span class="text-2xl font-mono font-bold text-emerald-900">{{ number_format($totalAmount, 0, '', ' ') }} FCFA</span>
                </div>
            </x-ui.card>
        </div>

        <x-ui.card>
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <flux:date-picker mode="range" wire:model.live="dateRange" locale="fr-FR" placeholder="Filtrer par date" class="min-w-[240px]" />

                <flux:input wire:model.live="search" placeholder="Vente ou réf..." icon="magnifying-glass" class="max-w-xs" />

                <flux:select wire:model.live="filterClient" placeholder="Filtrer par client" class="max-w-md">
                    <option value="">Tous les clients</option>
                    @foreach($clients as $client)
                        <option value="{{ $client->id }}">{{ $client->name }}</option>
                    @endforeach
                </flux:select>
            </div>

            <flux:table :paginate="$payments">
                <flux:table.columns>
                    <flux:table.column sortable :sorted="$sortField === 'payment_date'" :direction="$sortDirection" wire:click="sortBy('payment_date')">Date</flux:table.column>
                    <flux:table.column>Vente</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column>Méthode</flux:table.column>
                    <flux:table.column>Référence</flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'amount'" :direction="$sortDirection" wire:click="sortBy('amount')">Montant</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($payments as $payment)
                        <flux:table.row :key="$payment->id">
                            <flux:table.cell>{{ $payment->payment_date->format('d/m/Y H:i') }}</flux:table.cell>
                            <flux:table.cell>
                                @if($payment->sale)
                                    <div class="font-mono text-xs">{{ $payment->sale->code }}</div>
                                    <div class="text-[10px] text-gray-500">{{ $payment->sale->type }}</div>
                                @else
                                    <div class="text-xs text-red-500">Vente manquante</div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ $payment->client?->name ?? $payment->sale?->client?->name ?? 'N/A' }}</flux:table.cell>
                            <flux:table.cell>{{ $payment->payment_method }}</flux:table.cell>
                            <flux:table.cell>{{ $payment->reference }}</flux:table.cell>
                            <flux:table.cell class="font-mono font-bold">{{ number_format($payment->amount, 0, '', ' ') }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </x-ui.card>
    </div>
</div>
