<div class="space-y-6">
    @section('secondary-menu')
        @include('components.layouts.app.menu.appro')
    @endsection
    <div class="flex items-center justify-between">
        <flux:heading size="xl">Rapport des marges par chargement</flux:heading>
        <div class="flex space-x-2">
            <flux:button wire:click="exportExcel" icon="document-text" variant="primary">Exporter Excel</flux:button>
            <flux:button href="{{ route('appro.loading-margin.print', ['start_date' => $start_date, 'end_date' => $end_date, 'deposit_id' => $deposit_id, 'vehicle_id' => $vehicle_id]) }}" target="_blank" icon="printer">Imprimer</flux:button>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <flux:date-picker wire:model.live="start_date" label="Date début" />
        <flux:date-picker wire:model.live="end_date" label="Date fin" />
        <flux:select wire:model.live="deposit_id" variant="listbox" searchable label="Dépôt" placeholder="Tous les dépôts">
            @foreach($deposits as $deposit)
                <flux:select.option value="{{ $deposit->id }}">{{ $deposit->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="vehicle_id" variant="listbox" searchable label="Camion" placeholder="Tous les camions">
            @foreach($vehicles as $vehicle)
                <flux:select.option value="{{ $vehicle->id }}">{{ $vehicle->registration_number }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <flux:card>
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Date</flux:table.column>
                <flux:table.column>Camion</flux:table.column>
                <flux:table.column>Capacité</flux:table.column>
                <flux:table.column>Axe</flux:table.column>
                <flux:table.column>Prix Dépôt</flux:table.column>
                <flux:table.column>Transport</flux:table.column>
                <flux:table.column>Droit Douane</flux:table.column>
                <flux:table.column>Frais Passage</flux:table.column>
                <flux:table.column>Frais Transit</flux:table.column>
                <flux:table.column>Autre Charge</flux:table.column>
                <flux:table.column>Charge Total</flux:table.column>
                <flux:table.column>Vente</flux:table.column>
                <flux:table.column>Total Marge</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach($loadings as $loading)
                    <flux:table.row :key="$loading->id">
                        <flux:table.cell>{{ $loading->date_loading?->format('d/m/Y') }}</flux:table.cell>
                        <flux:table.cell>{{ $loading->vehicle?->registration_number }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->quantity, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ $loading->destination ?? 'N/A' }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->total_purchase_amount, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->transport_expense, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->droit_douane_expense, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->frais_passage_expense, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->frais_transit_expense, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->autre_charge_expense, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->total_expenses, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($loading->total_sale, 0, ',', ' ') }}</flux:table.cell>
                        <flux:table.cell>
                            <span class="{{ $loading->margin >= 0 ? 'text-green-600' : 'text-red-600' }} font-bold">
                                {{ number_format($loading->margin, 0, ',', ' ') }}
                            </span>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>

            @if($loadings->isNotEmpty())
                <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                    <tr>
                        <flux:table.cell colspan="12" class="text-right font-bold uppercase py-4">Total Marges:</flux:table.cell>
                        <flux:table.cell class="py-4">
                            @php
                                $totalMargin = $loadings->sum(function($l) { return $l->margin; });
                            @endphp
                            <span class="{{ $totalMargin >= 0 ? 'text-green-600' : 'text-red-600' }} font-bold text-lg">
                                {{ number_format($totalMargin, 0, ',', ' ') }}
                            </span>
                        </flux:table.cell>
                    </tr>
                </tfoot>
            @endif
        </flux:table>
    </flux:card>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <flux:card class="space-y-4">
            <flux:heading size="lg">Récapitulatif Temporel</flux:heading>
            <div class="space-y-2">
                <div class="flex justify-between border-b pb-2">
                    <span class="font-medium">Marge du jour:</span>
                    <span class="font-bold {{ $stats['day'] >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ number_format($stats['day'], 0, ',', ' ') }}</span>
                </div>

                <div class="pt-2">
                    <div class="text-sm text-gray-500 uppercase font-bold mb-2">Détail mensuel ({{ now()->year }})</div>
                    <div class="space-y-1">
                        @foreach($stats['monthly'] as $monthData)
                            <div class="flex justify-between text-sm">
                                <span class="capitalize">{{ $monthData['month_name'] }}:</span>
                                <span class="font-semibold {{ $monthData['margin'] >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ number_format($monthData['margin'], 0, ',', ' ') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-between border-t pt-2 mt-2">
                    <span class="font-bold">Marge cumulée {{ now()->year }}:</span>
                    <span class="font-bold text-lg {{ $stats['year'] >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ number_format($stats['year'], 0, ',', ' ') }}</span>
                </div>
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading size="lg">Marge par Dépôt</flux:heading>
            <div class="space-y-2">
                @foreach($stats['by_deposit'] as $dep)
                    <div class="flex justify-between border-b pb-1 last:border-0">
                        <span>{{ $dep->name }}:</span>
                        <span class="font-bold {{ $dep->margin >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ number_format($dep->margin, 0, ',', ' ') }}</span>
                    </div>
                @endforeach
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading size="lg">Marge par Axe</flux:heading>
            <div class="space-y-2">
                @foreach($stats['by_axe'] as $axe)
                    <div class="flex justify-between border-b pb-1 last:border-0">
                        <span>{{ $axe->name }}:</span>
                        <span class="font-bold {{ $axe->margin >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ number_format($axe->margin, 0, ',', ' ') }}</span>
                    </div>
                @endforeach
            </div>
        </flux:card>
    </div>
</div>
