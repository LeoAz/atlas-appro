<?php

use App\Models\Operation\Deposit;
use App\Models\Appro\Loading;
use App\Models\Appro\Purchase;
use App\Models\Appro\Storage;
use App\Models\Appro\PurchaseVoucher;
use App\Models\Appro\StorageVoucher;
use App\Models\Sale\Sale;
use Illuminate\Pagination\Paginator;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public Deposit $deposit;

    public function mount(Deposit $deposit): void
    {
        $this->deposit = $deposit->load([
            'compartments.product',
        ]);
    }

    public function with(): array
    {
        return [
            'depositsList' => Deposit::orderBy('name')->pluck('name', 'id'),
        ];
    }

    /* Chart config: current stock per compartment (Highcharts options) */
    public function getChartConfigProperty()
    {
        $compartments = $this->deposit->compartments;
        $colors = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6'];

        return [
            'chart' => [
                'type' => 'column',
                'spacing' => [8, 8, 8, 8],
                'style' => ['fontFamily' => 'ui-sans-serif, system-ui'],
            ],
            'title' => ['text' => null],
            'credits' => ['enabled' => false],
            'legend' => ['enabled' => false],
            'colors' => $colors,
            'xAxis' => [
                'categories' => $compartments->pluck('product.name')->toArray(),
                'tickWidth' => 0,
                'lineColor' => 'rgba(148,163,184,0.25)',
                'labels' => ['style' => ['color' => '#64748b', 'fontSize' => '11px']],
            ],
            'yAxis' => [
                'min' => 0,
                'title' => ['text' => null],
                'gridLineColor' => 'rgba(148,163,184,0.15)',
                'labels' => ['style' => ['color' => '#64748b', 'fontSize' => '11px']],
            ],
            'tooltip' => [
                'backgroundColor' => 'rgba(15,23,42,0.92)',
                'borderWidth' => 0,
                'style' => ['color' => '#e2e8f0'],
                'headerFormat' => '<span style="color:#f8fafc">{point.key}</span><br/>',
                'pointFormat' => '{point.y:,.0f} L',
            ],
            'plotOptions' => [
                'column' => [
                    'borderRadius' => 10,
                    'pointPadding' => 0.1,
                    'groupPadding' => 0.15,
                    'colorByPoint' => true,
                ]
            ],
            'series' => [[
                'name' => 'Stock actuel',
                'data' => $compartments->pluck('quantity')->toArray(),
            ]],
        ];
    }

    /* Paginated lists */
    public function getLoadingsProperty()
    {
        return $this->deposit->loadings()
            ->with(['product', 'vehicle'])
            ->latest('date_loading')
            ->simplePaginate(10, pageName: 'loadingsPage');
    }

    public function getPurchasesProperty()
    {
        return $this->deposit->purchases()
            ->with(['product', 'provider'])
            ->latest('date_purchase')
            ->simplePaginate(10, pageName: 'purchasesPage');
    }

    public function getStoragesProperty()
    {
        return $this->deposit->is_stokage
            ? $this->deposit->storages()
                ->with(['loading.vehicle', 'loading.product'])
                ->latest('storage_date')
                ->simplePaginate(10, pageName: 'storagesPage')
            : collect();
    }

    public function getSalesProperty()
    {
        return Sale::query()
            ->where('deposit_id', $this->deposit->id)
            ->with(['client'])
            ->latest('sale_date')
            ->simplePaginate(10, pageName: 'salesPage');
    }

    public function getVouchersProperty()
    {
        $purchaseVouchers = PurchaseVoucher::query()
            ->whereHas('purchase', fn($q) => $q->where('deposit_id', $this->deposit->id))
            ->with(['purchase.product', 'purchase.provider'])
            ->latest('date')
            ->simplePaginate(10, pageName: 'purchaseVouchersPage');

        $storageVouchers = $this->deposit->is_stokage
            ? StorageVoucher::query()
                ->whereHas('storage', fn($q) => $q->where('deposit_id', $this->deposit->id))
                ->with(['storage.loading.product', 'storage.loading.vehicle'])
                ->latest('date_voucher')
                ->simplePaginate(10, pageName: 'storageVouchersPage')
            : collect();

        return [
            'purchase' => $purchaseVouchers,
            'storage' => $storageVouchers,
        ];
    }

    /* Stats */
    public function getStatsProperty()
    {
        $compartments = $this->deposit->compartments;

        $salesBase = Sale::query()->where('deposit_id', $this->deposit->id);
        $salesCount = (clone $salesBase)->count();
        $salesTurnover = (float)(clone $salesBase)
            ->selectRaw('SUM(COALESCE(sale_total, unit_price * quantity)) as total_sum')
            ->value('total_sum') ?? 0;

        $purchaseVoucherCount = PurchaseVoucher::query()
            ->whereHas('purchase', fn($q) => $q->where('deposit_id', $this->deposit->id))
            ->count();
        $storageVoucherCount = $this->deposit->is_stokage
            ? StorageVoucher::query()->whereHas('storage', fn($q) => $q->where('deposit_id', $this->deposit->id))->count()
            : 0;

        return [
            'capacity' => $this->deposit->capacity,
            'quantity' => $compartments->sum('quantity'),
            'utilization' => $this->deposit->capacity
                ? round($compartments->sum('quantity') / $this->deposit->capacity * 100, 1)
                : 0,
            'loadings' => $this->deposit->loadings()->count(),
            'purchases' => $this->deposit->purchases()->count(),
            'storages' => $this->deposit->is_stokage ? $this->deposit->storages()->count() : 0,
            'sales' => $salesCount,
            'turnover' => (int)$salesTurnover,
            'vouchers' => $purchaseVoucherCount + $storageVoucherCount,
        ];
    }
}; ?>

<div class="space-y-6">
    @section('secondary-menu')
        @include('components.layouts.app.menu.appro')
    @endsection

    @section('breadcrumbs')
        <div class="flex items-center justify-between gap-4">
            <x-ui.breadcrumbs :items="[
                ['label' => 'Opérations', 'url' => ''],
                ['label' => 'Liste des dépots', 'url' => ''],
            ]"/>
            <div class="min-w-[260px]">
                <flux:dropdown>
                    <flux:button icon="building">
                        {{ $depositsList[$deposit->id] ?? 'Changer de dépôt' }}
                    </flux:button>
                    <flux:menu class="max-h-72 overflow-auto">
                        @foreach($depositsList as $id => $name)
                            <flux:menu.item href="{{ route('operation.deposit-details', $id) }}"
                                            wire:navigate>{{ $name }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </div>
        </div>
    @endsection
    <!-- Header -->
    <x-ui.card>
        <x-slot name="header">
            <div>
                <div class="flex items-center gap-3">
                    <flux:heading size="lg">{{ $deposit->name }}</flux:heading>
                    @if($deposit->is_stokage)
                        <flux:badge color="green" class="mt-1">Dépôt de stockage</flux:badge>
                    @endif
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <p class="text-gray-600 font-mono uppercase">{{ $deposit->city }}</p>
                </div>
            </div>
            <div class="w-xl text-center">
                <div class="relative h-4 rounded-1xl overflow-hidden bg-slate-100">
                    @php
                        $compartments = $this->deposit->compartments()->with('product')->get();
                        $total = max($compartments->sum('quantity'), 1);
                        $colors = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#6366f1'];
                    @endphp

                        <!-- Segments de produits -->
                    <div class="flex h-full w-full gap-1">
                        @foreach($compartments as $index => $compartment)
                            <div
                                class="h-full transition-all duration-500 ease-out"
                                style="
                                        width: {{ ($compartment->quantity / $total) * 100 }}%;
                                        background-color: {{ $colors[$index % count($colors)] }};
                                        border-radius: 0.35rem;
                                    "
                                title="{{ $compartment->product->name }}: {{ number_format($compartment->quantity, 0, '', ' ') }} L"
                            >
                            </div>
                        @endforeach
                    </div>

                    <!-- Légende -->
                    <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-xs font-semibold text-white ">
                                {{ $this->stats['utilization'] }} %
                            </span>
                    </div>
                </div>

                <!-- Légende détaillée -->
                <div class="mt-2 grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                    @foreach($compartments as $index => $compartment)
                        <div class="flex items-center gap-1">
                            <div
                                class="w-3 h-3 rounded-full"
                                style="background-color: {{ $colors[$index % count($colors)] }}"
                            ></div>
                            <span class="text-gray-600 truncate">
                                    {{ $compartment->product->name }}: {{ number_format($compartment->quantity, 0, '', ' ') }} L
                                </span>
                        </div>
                    @endforeach
                </div>
                <span
                    class="text-sm text-gray-700 mt-2 block font-mono uppercase">Utilisation de la capacité du depôt</span>
            </div>
        </x-slot>
        <div class="bg-white">
            <div class="max-w-7xl">
                <dl class="mx-auto grid grid-cols-1 gap-px bg-gray-900/5 sm:grid-cols-2 lg:grid-cols-5">
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 bg-white px-4 py-4 sm:px-6 xl:px-8">
                        <dt class="text-sm/6 font-medium text-gray-800 uppercase tracking-wide">Capacité totale</dt>
                        <dd class="w-full flex-none text-xl/10 font-semibold text-slate-500">{{ number_format($this->stats['capacity'], 0, ' ', ' ') }}
                            L
                        </dd>
                    </div>
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 bg-white px-4 py-4 sm:px-6 xl:px-8">
                        <dt class="text-sm/6 font-medium text-gray-800 uppercase tracking-wide">Stock actuel</dt>
                        <dd class="w-full flex-none text-xl/10 font-semibold text-slate-500">{{ number_format($this->stats['quantity'], 0, ' ', ' ') }}
                            L
                        </dd>
                    </div>
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 bg-white px-4 py-4 sm:px-6 xl:px-8">
                        <dt class="text-sm/6 font-medium text-gray-800 uppercase tracking-wide">Chargements</dt>
                        <dd class="w-full flex-none text-xl/10 font-semibold text-slate-500">{{ $this->stats['loadings'] }}</dd>
                    </div>
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 bg-white px-4 py-4 sm:px-6 xl:px-8">
                        <dt class="text-sm/6 font-medium text-gray-800 uppercase tracking-wide">Achats</dt>
                        <dd class="w-full flex-none text-xl/10 font-semibold text-slate-500">{{ $this->stats['purchases'] }}</dd>
                    </div>
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 bg-white px-4 py-4 sm:px-6 xl:px-8">
                        <dt class="text-sm/6 font-medium text-gray-800 uppercase tracking-wide">Ventes</dt>
                        <dd class="w-full flex-none text-xl/10 font-semibold text-slate-500">{{ $this->stats['sales'] }}</dd>
                    </div>
                </dl>
                <div class="px-4 py-3 text-center">
                    <span class="text-sm text-gray-700 font-mono uppercase">Chiffre d'affaires:</span>
                    <span
                        class="text-xl font-semibold text-slate-500">{{ number_format($this->stats['turnover'], 0, ' ', ' ') }}</span>
                </div>
            </div>
        </div>
    </x-ui.card>
    <x-ui.card>
        <x-slot name="header">
            <div>
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                    Etats du stock par compartiments
                </div>
                <p class="text-sm text-zinc-700">Ci-dessous le graphique des stocks</p>
            </div>
        </x-slot>
        <div class="h-80">
            <div
                x-data="{
                        init() {
                            const render = () => Highcharts.chart(this.$el, @js($this->chartConfig));
                            if (window.Highcharts) { render(); return; }
                            if (window.__loadingHighcharts) {
                                const once = () => { document.removeEventListener('highcharts:ready', once); render(); };
                                document.addEventListener('highcharts:ready', once);
                                return;
                            }
                            window.__loadingHighcharts = true;
                            const s = document.createElement('script');
                            s.src = 'https://code.highcharts.com/highcharts.js';
                            s.async = true;
                            s.onload = () => { window.__loadingHighcharts = false; document.dispatchEvent(new Event('highcharts:ready')); };
                            document.head.appendChild(s);
                            const once = () => { document.removeEventListener('highcharts:ready', once); render(); };
                            document.addEventListener('highcharts:ready', once);
                        }
                    }"
                class="w-full h-full"
            ></div>
        </div>
    </x-ui.card>

    <!-- Tabs -->
    <div class="mt-5">
        <flux:tab.group>
            <flux:tabs variant="segmented">
                <flux:tab name="loadings">Liste des chargements ({{ $this->stats['loadings'] }})</flux:tab>
                <flux:tab name="purchases">Liste des achats ({{ $this->stats['purchases'] }})</flux:tab>
                @if($deposit->is_stokage)
                    <flux:tab name="storages">Liste des stockages ({{ $this->stats['storages'] }})</flux:tab>
                @endif
                <flux:tab name="sales">Liste des ventes ({{ $this->stats['sales'] }})</flux:tab>
                <flux:tab name="vouchers">Bordereaux ({{ $this->stats['vouchers'] }})</flux:tab>
            </flux:tabs>
            <flux:tab.panel name="loadings">
                @if($this->loadings->isEmpty())
                    <x-ui.empty-state
                        title="Aucun chargement de disponible pour ce dépôt"
                        description="Créez des chargemnents liés à ce depôt pour les voir apparaitre ici"
                        icon="clipboard-document-list"
                    >
                    </x-ui.empty-state>
                @else
                    <x-ui.card>
                        <x-slot name="header">
                            <div>
                                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                                    Liste des chargements
                                </div>
                                <p class="text-sm text-zinc-700">L'ensemble des chargement de ce dépôt</p>
                            </div>
                        </x-slot>
                        <flux:table :paginate="$this->loadings">
                            <flux:table.columns>
                                <flux:table.column>Date</flux:table.column>
                                <flux:table.column>Produit</flux:table.column>
                                <flux:table.column>Véhicule</flux:table.column>
                                <flux:table.column>Quantité</flux:table.column>
                                <flux:table.column>Destination</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach($this->loadings as $loading)
                                    <flux:table.row>
                                        <flux:table.cell>{{ $loading->date_loading->format('d/m/Y') }}</flux:table.cell>
                                        <flux:table.cell>{{ $loading->product->name }}</flux:table.cell>
                                        <flux:table.cell>{{ $loading->vehicle->registration_number }}</flux:table.cell>
                                        <flux:table.cell
                                            class="font-mono">{{ number_format($loading->quantity, 0, ' ', ' ') }} L
                                        </flux:table.cell>
                                        <flux:table.cell>{{ $loading->destination }}</flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </x-ui.card>
                @endif
            </flux:tab.panel>
            <flux:tab.panel name="purchases">
                @if($this->purchases->isEmpty())
                    <x-ui.empty-state
                        title="Aucun achat de disponible pour ce dépôt"
                        description="Créez des achats liés à ce depôt pour les voir apparaitre ici"
                        icon="clipboard-document-list"
                    >
                    </x-ui.empty-state>
                @else
                    <x-ui.card>
                        <x-slot name="header">
                            <div>
                                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                                    Liste des achats de carburants
                                </div>
                                <p class="text-sm text-zinc-700">L'ensemble des achats de ce dépôt</p>
                            </div>
                        </x-slot>
                        <flux:table :paginate="$this->purchases">
                            <flux:table.columns>
                                <flux:table.column>Date</flux:table.column>
                                <flux:table.column>Fournisseur</flux:table.column>
                                <flux:table.column>Produit</flux:table.column>
                                <flux:table.column>Quantité</flux:table.column>
                                <flux:table.column>Prix</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach($this->purchases as $purchase)
                                    <flux:table.row>
                                        <flux:table.cell>{{ $purchase->date_purchase->format('d/m/Y') }}</flux:table.cell>
                                        <flux:table.cell>{{ $purchase->provider->name }}</flux:table.cell>
                                        <flux:table.cell>{{ $purchase->product->name }}</flux:table.cell>
                                        <flux:table.cell
                                            class="font-mono">{{ number_format($purchase->quantity, 0, ' ', ' ') }} L
                                        </flux:table.cell>
                                        <flux:table.cell
                                            class="font-mono">{{ number_format($purchase->total_price, 0, '', ' ') }}
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </x-ui.card>
                @endif
            </flux:tab.panel>
            @if($deposit->is_stokage)
                <flux:tab.panel name="storages">
                    @if($this->storages->isEmpty())
                        <x-ui.empty-state
                            title="Aucun stockage de disponible pour ce dépôt"
                            description="Créez des stockage de carburant liés à ce depôt pour les voir apparaitre ici"
                            icon="clipboard-document-list"
                        >
                        </x-ui.empty-state>
                    @else
                        <x-ui.card>
                            <x-slot name="header">
                                <div>
                                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                                        Liste des stockage de carburants
                                    </div>
                                    <p class="text-sm text-zinc-700">L'ensemble des stockages de carburants de ce
                                        dépôt</p>
                                </div>
                            </x-slot>
                            <flux:table :paginate="$this->storages">
                                <flux:table.columns>
                                    <flux:table.column>Date</flux:table.column>
                                    <flux:table.column>Véhicule</flux:table.column>
                                    <flux:table.column>Produit</flux:table.column>
                                    <flux:table.column>Quantité</flux:table.column>
                                    <flux:table.column>Statut</flux:table.column>
                                </flux:table.columns>
                                <flux:table.rows>
                                    @foreach($this->storages as $storage)
                                        <flux:table.row>
                                            <flux:table.cell>{{ $storage->storage_date->format('d/m/Y') }}</flux:table.cell>
                                            <flux:table.cell>{{ $storage->loading->vehicle->registration_number }}</flux:table.cell>
                                            <flux:table.cell>{{ $storage->loading->product->name }}</flux:table.cell>
                                            <flux:table.cell
                                                class="font-mono">{{ number_format($storage->quantity, 0, ' ', ' ') }} L
                                            </flux:table.cell>
                                            <flux:table.cell>
                                                <flux:badge color="blue">{{ $storage->status }}</flux:badge>
                                            </flux:table.cell>
                                        </flux:table.row>
                                    @endforeach
                                </flux:table.rows>
                            </flux:table>
                        </x-ui.card>
                    @endif
                </flux:tab.panel>
            @endif
            <flux:tab.panel name="sales">
                @if($this->sales->isEmpty())
                    <x-ui.empty-state
                        title="Aucune vente pour ce dépôt"
                        description="Les ventes liées à ce dépôt apparaîtront ici"
                        icon="clipboard-document-list"
                    />
                @else
                    <x-ui.card>
                        <x-slot name="header">
                            <div>
                                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                                    Liste des ventes
                                </div>
                                <p class="text-sm text-zinc-700">L'ensemble des ventes de carburants de ce dépôt</p>
                            </div>
                        </x-slot>
                        <flux:table :paginate="$this->sales">
                            <flux:table.columns>
                                <flux:table.column>Code</flux:table.column>
                                <flux:table.column>Date</flux:table.column>
                                <flux:table.column>Quantité</flux:table.column>
                                <flux:table.column>Client</flux:table.column>
                                <flux:table.column>P.U</flux:table.column>
                                <flux:table.column>Total</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach($this->sales as $sale)
                                    <flux:table.row>
                                        <flux:table.cell class="font-mono">{{ $sale->code }}</flux:table.cell>
                                        <flux:table.cell>{{ $sale->sale_date?->format('d/m/Y') }}</flux:table.cell>
                                        <flux:table.cell
                                            class="font-mono">{{ number_format((float)$sale->quantity, 0, '', ' ') }}</flux:table.cell>
                                        <flux:table.cell>{{ $sale->client?->name }}</flux:table.cell>
                                        <flux:table.cell
                                            class="font-mono">{{ number_format((float)$sale->unit_price, 0, '', ' ') }}</flux:table.cell>
                                        <flux:table.cell
                                            class="font-mono">{{ number_format((float)($sale->sale_total ?? $sale->unit_price * $sale->quantity), 0, '', ' ') }}</flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </x-ui.card>
                @endif
            </flux:tab.panel>

            <flux:tab.panel name="vouchers">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <x-ui.card>
                        <x-slot name="header">
                            <div>
                                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                                    Bordereaux d'achat
                                </div>
                                <p class="text-sm text-zinc-700">L'ensemble des borderaux d'achats de carburants de ce
                                    dépôt</p>
                            </div>
                        </x-slot>
                        @php $purchaseVouchers = $this->vouchers['purchase']; @endphp
                        @if($purchaseVouchers->isEmpty())
                            <x-ui.empty-state
                                title="Aucun bordereau d'achat"
                                description="Les bordereaux d'achat liés à ce dépôt apparaîtront ici"
                                icon="file-text"
                            />
                        @else
                            <flux:table :paginate="$purchaseVouchers">
                                <flux:table.columns>
                                    <flux:table.column>Code</flux:table.column>
                                    <flux:table.column>Date</flux:table.column>
                                    <flux:table.column>Fournisseur</flux:table.column>
                                    <flux:table.column>Produit</flux:table.column>
                                </flux:table.columns>
                                <flux:table.rows>
                                    @foreach($purchaseVouchers as $voucher)
                                        <flux:table.row>
                                            <flux:table.cell class="font-mono">{{ $voucher->code }}</flux:table.cell>
                                            <flux:table.cell>{{ $voucher->date?->format('d/m/Y') }}</flux:table.cell>
                                            <flux:table.cell>{{ $voucher->purchase?->provider?->name }}</flux:table.cell>
                                            <flux:table.cell>{{ $voucher->purchase?->product?->name }}</flux:table.cell>
                                        </flux:table.row>
                                    @endforeach
                                </flux:table.rows>
                            </flux:table>
                        @endif
                    </x-ui.card>

                    @if($deposit->is_stokage)
                        <x-ui.card>
                            <x-slot name="header">
                                <div>
                                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                                        Bordereaux de stockage
                                    </div>
                                    <p class="text-sm text-zinc-700">L'ensemble des stockage d'achats de carburants de
                                        ce dépôt</p>
                                </div>
                            </x-slot>
                            @php $storageVouchers = $this->vouchers['storage']; @endphp
                            @if($storageVouchers instanceof Paginator && $storageVouchers->isEmpty())
                                <x-ui.empty-state
                                    title="Aucun bordereau de stockage"
                                    description="Les bordereaux de stockage liés à ce dépôt apparaîtront ici"
                                    icon="file-text"
                                />
                            @elseif(is_iterable($storageVouchers) && count($storageVouchers) === 0)
                                <x-ui.empty-state
                                    title="Aucun bordereau de stockage"
                                    description="Les bordereaux de stockage liés à ce dépôt apparaîtront ici"
                                    icon="file-text"
                                />
                            @else
                                <flux:table :paginate="$storageVouchers">
                                    <flux:table.columns>
                                        <flux:table.column>Code</flux:table.column>
                                        <flux:table.column>Date</flux:table.column>
                                        <flux:table.column>Véhicule</flux:table.column>
                                        <flux:table.column>Produit</flux:table.column>
                                    </flux:table.columns>
                                    <flux:table.rows>
                                        @foreach($storageVouchers as $voucher)
                                            <flux:table.row>
                                                <flux:table.cell
                                                    class="font-mono">{{ $voucher->code }}</flux:table.cell>
                                                <flux:table.cell>{{ $voucher->date_voucher?->format('d/m/Y') }}</flux:table.cell>
                                                <flux:table.cell>{{ optional($voucher->storage?->loading?->vehicle)->registration_number }}</flux:table.cell>
                                                <flux:table.cell>{{ optional($voucher->storage?->loading?->product)->name }}</flux:table.cell>
                                            </flux:table.row>
                                        @endforeach
                                    </flux:table.rows>
                                </flux:table>
                            @endif
                        </x-ui.card>
                    @endif
                </div>
            </flux:tab.panel>
        </flux:tab.group>
    </div>
</div>

