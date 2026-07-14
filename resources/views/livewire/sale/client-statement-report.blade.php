<?php

use App\Models\Exploitation\Client;
use Livewire\Volt\Component;
use Illuminate\Support\Carbon;

new class extends Component {
    public $clientId;
    public $dateRange = [];

    public function mount()
    {
        $this->dateRange = [
            'start' => now()->startOfMonth()->format('Y-m-d'),
            'end' => now()->endOfDay()->format('Y-m-d'),
        ];
    }

    public function with(): array
    {
        $clients = Client::orderBy('name')->get();
        $transactions = collect();
        $selectedClient = null;
        $totalDebit = 0;
        $totalCredit = 0;
        $reportBalance = 0;

        if ($this->clientId) {
            $selectedClient = Client::find($this->clientId);
            if ($selectedClient && isset($this->dateRange['start'], $this->dateRange['end'])) {
                $start = $this->dateRange['start'];
                $end = $this->dateRange['end'];

                // Calcul du report de solde (transactions strictement avant $start)
                $oldSales = $selectedClient->sales()->where('sale_date', '<', $start)->sum('sale_total');
                $oldPayments = $selectedClient->payments()->where('payment_date', '<', $start)->sum('amount');
                $oldAdvances = $selectedClient->advances()->where('advance_date', '<', $start)->sum('amount');
                $reportBalance = $oldSales - ($oldPayments + $oldAdvances);

                // On récupère les ventes (débit)
                $sales = $selectedClient->sales()
                    ->with(['items.loading.vehicle'])
                    ->whereBetween('sale_date', [$start, $end])
                    ->get();
                foreach ($sales as $sale) {
                    $vehicleNumbers = $sale->items->map(function($item) {
                        return $item->loading?->vehicle?->registration_number;
                    })->filter()->unique()->implode(', ');

                    $quantity = $sale->items->sum('quantity');
                    $operation = "Facture #{$sale->code}";
                    if ($vehicleNumbers) {
                        $operation .= " / ({$vehicleNumbers})";
                    }
                    $operation .= " / " . number_format($quantity, 0, ',', ' ') . " Litres";

                    $transactions->push([
                        'date' => $sale->sale_date,
                        'operation' => $operation,
                        'debit' => $sale->sale_total,
                        'credit' => 0,
                    ]);
                }

                // On récupère les paiements (crédit)
                $payments = $selectedClient->payments()
                    ->whereBetween('payment_date', [$this->dateRange['start'], $this->dateRange['end']])
                    ->get();
                foreach ($payments as $payment) {
                    $transactions->push([
                        'date' => $payment->payment_date,
                        'operation' => "Paiement " . ($payment->reference ? "#{$payment->reference}" : ""),
                        'debit' => 0,
                        'credit' => $payment->amount,
                    ]);
                }

                // On récupère les avances (crédit)
                $advances = $selectedClient->advances()
                    ->whereBetween('advance_date', [$this->dateRange['start'], $this->dateRange['end']])
                    ->get();
                foreach ($advances as $advance) {
                    $transactions->push([
                        'date' => $advance->advance_date,
                        'operation' => "Avance client " . ($advance->reason ? "- {$advance->reason}" : ""),
                        'debit' => 0,
                        'credit' => $advance->amount,
                    ]);
                }

                $transactions = $transactions->sortBy('date');
                $periodDebit = $transactions->sum('debit');
                $periodCredit = $transactions->sum('credit');

                $totalDebit = $periodDebit + ($reportBalance > 0 ? $reportBalance : 0);
                $totalCredit = $periodCredit + ($reportBalance < 0 ? abs($reportBalance) : 0);
            }
        }

        return [
            'clients' => $clients,
            'transactions' => $transactions,
            'selectedClient' => $selectedClient,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'reportBalance' => $reportBalance,
        ];
    }

    public function print()
    {
        if (!$this->clientId) return;

        return redirect()->route('exploitation.clients.print', [
            'client' => $this->clientId,
            'start_date' => $this->dateRange['start'] ?? null,
            'end_date' => $this->dateRange['end'] ?? null,
        ]);
    }
}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.sale')
    @endsection

    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Vente', 'url' => ''],
            ['label' => 'Situation Client', 'url' => ''],
        ]"/>
    @endsection

    <div class="flex flex-col gap-6">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Rapport de Situation Client</h1>
                <p class="text-sm text-gray-500">Relevé de compte détaillé (Factures, Avances, Règlements)</p>
            </div>

            @if($clientId)
            <flux:button wire:click="print" icon="printer" variant="primary">Imprimer le rapport</flux:button>
            @endif
        </div>

        <x-ui.card>
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <flux:select wire:model.live="clientId" label="Client" placeholder="Sélectionner un client" variant="listbox" searchable class="max-w-md">
                    @foreach($clients as $client)
                        <flux:select.option :value="$client->id">{{ $client->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:date-picker mode="range" wire:model.live="dateRange" locale="fr-FR" label="Période" class="min-w-[240px]" />
            </div>

            @if($clientId)
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Opération</flux:table.column>
                        <flux:table.column class="text-right">Débit</flux:table.column>
                        <flux:table.column class="text-right">Crédit</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @if($clientId)
                            <flux:table.row class="bg-gray-50/50">
                                <flux:table.cell>{{ isset($dateRange['start']) ? Carbon::parse($dateRange['start'])->format('d/m/Y') : '-' }}</flux:table.cell>
                                <flux:table.cell><span class="font-bold uppercase text-xs">Report de solde</span></flux:table.cell>
                                <flux:table.cell class="text-right font-mono font-bold">
                                    {{ $reportBalance >= 0 ? number_format($reportBalance, 0, ',', ' ') : '-' }}
                                </flux:table.cell>
                                <flux:table.cell class="text-right font-mono font-bold">
                                    {{ $reportBalance < 0 ? number_format(abs($reportBalance), 0, ',', ' ') : '-' }}
                                </flux:table.cell>
                            </flux:table.row>
                        @endif

                        @forelse($transactions as $trans)
                            <flux:table.row>
                                <flux:table.cell>{{ Carbon::parse($trans['date'])->format('d/m/Y') }}</flux:table.cell>
                                <flux:table.cell>{{ $trans['operation'] }}</flux:table.cell>
                                <flux:table.cell class="text-right font-mono">{{ $trans['debit'] > 0 ? number_format($trans['debit'], 0, ',', ' ') : '-' }}</flux:table.cell>
                                <flux:table.cell class="text-right font-mono">{{ $trans['credit'] > 0 ? number_format($trans['credit'], 0, ',', ' ') : '-' }}</flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="4" class="text-center py-8 text-gray-500">Aucune opération sur cette période</flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>

                <div class="mt-6 flex justify-end">
                    <div class="w-full md:w-1/3 space-y-2">
                        <div class="flex justify-between border-b pb-1">
                            <span class="text-gray-600">Total Débit:</span>
                            <span class="font-bold font-mono">{{ number_format($totalDebit, 0, ',', ' ') }}</span>
                        </div>
                        <div class="flex justify-between border-b pb-1">
                            <span class="text-gray-600">Total Crédit:</span>
                            <span class="font-bold font-mono">{{ number_format($totalCredit, 0, ',', ' ') }}</span>
                        </div>
                        <div class="flex justify-between pt-2">
                            <span class="text-lg font-bold text-blue-900 uppercase">Solde du compte:</span>
                            <span class="text-lg font-bold font-mono {{ $selectedClient->balance > 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ number_format($selectedClient->balance, 0, ',', ' ') }} FCFA
                            </span>
                        </div>
                        <p class="text-[10px] text-gray-500 italic text-right">
                            * Solde réel à ce jour. Un solde positif indique une dette du client.
                        </p>
                    </div>
                </div>
            @else
                <div class="py-12 text-center text-gray-500">
                    <flux:icon name="user-group" class="mx-auto h-12 w-12 text-gray-300 mb-4" />
                    <p>Veuillez sélectionner un client pour afficher son rapport de situation.</p>
                </div>
            @endif
        </x-ui.card>
    </div>
</div>
