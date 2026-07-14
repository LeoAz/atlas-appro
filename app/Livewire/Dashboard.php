<?php

namespace App\Livewire;

use App\Enums\VehicleStatus;
use App\Models\Appro\Loading;
use App\Models\Exploitation\Vehicle;
use App\Models\Operation\Deposit;
use App\Models\Sale\Sale;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

class Dashboard extends Component
{
    #[Url(as: 'from')]
    public ?string $startDate = null;

    #[Url(as: 'to')]
    public ?string $endDate = null;



    public function mount(): void
    {
        $now = Carbon::now();
        if (!$this->startDate) {
            $this->startDate = $now->copy()->startOfMonth()->toDateString();
        }
        if (!$this->endDate) {
            $this->endDate = $now->toDateString();
        }
    }

    public function getKpis(): array
    {
        $totalDeposits = Deposit::count();
        $totalVehicles = Vehicle::count();

        $availableVehicles = Vehicle::where('status', VehicleStatus::AVAILABLE->value)->count();
        $onTripVehicles = Vehicle::where('status', VehicleStatus::ON_TRIP->value)->count();

        return [
            'deposits' => $totalDeposits,
            'vehicles' => $totalVehicles,
            'vehicles_available' => $availableVehicles,
            'vehicles_on_trip' => $onTripVehicles,
        ];
    }

    public function getMonthlyShipmentsSeries(): array
    {
        // Shipments by day for the current month (no date filters on UI)
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();

        $counts = Loading::query()
            ->whereBetween('date_loading', [$start, $end])
            ->selectRaw('DATE(date_loading) as d, COUNT(*) as c')
            ->groupBy('d')
            ->orderBy('d')
            ->pluck('c', 'd');

        $period = CarbonPeriod::create($start, $end);
        $labels = [];
        $values = [];
        foreach ($period as $date) {
            $d = $date->toDateString();
            $labels[] = $date->format('d');
            $values[] = (int) ($counts[$d] ?? 0);
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'max' => max(1, (int) (count($values) ? max($values) : 0)),
        ];
    }

    public function getTopTransportedProducts(): Collection
    {
        // Based on total quantity loaded per product
        return Loading::query()
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('product_id')
            ->with('product:id,name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get()
            ->map(fn($row) => [
                'product' => $row->product?->name ?? 'N/A',
                'quantity' => (float) $row->total_qty,
            ]);
    }

    public function getTopSellingProducts(): Collection
    {
        // Based on revenue
        return Sale::query()
            ->select('product_id', DB::raw('SUM(sale_total) as total_revenue'), DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('product_id')
            ->with('product:id,name')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get()
            ->map(fn($row) => [
                'product' => $row->product?->name ?? 'N/A',
                'revenue' => (float) $row->total_revenue,
                'quantity' => (float) $row->total_qty,
            ]);
    }

    public function getTopCustomers(): array
    {
        // Aggregate revenue, order count and total quantity per client
        $rows = Sale::query()
            ->select(
                'client_id',
                DB::raw('SUM(sale_total) as total_revenue'),
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(quantity) as total_qty')
            )
            ->groupBy('client_id')
            ->with('client:id,name')
            ->orderByDesc('total_revenue')
            ->get();

        $top = $rows->first();
        $topRevenue = (float) ($top->total_revenue ?? 0);

        $top5 = $rows->take(5)->map(function ($row) use ($topRevenue) {
            $revenue = (float) $row->total_revenue;
            $pctOfTop = $topRevenue > 0 ? ($revenue / $topRevenue) * 100.0 : 0.0;
            return [
                'client' => $row->client?->name ?? 'N/A',
                'revenue' => $revenue,
                'orders' => (int) ($row->orders_count ?? 0),
                'quantity' => (float) ($row->total_qty ?? 0),
                'pct_of_top' => $pctOfTop,
            ];
        });

        $topEntry = $top ? [
            'client' => $top->client?->name ?? 'N/A',
            'revenue' => (float) $top->total_revenue,
            'orders' => (int) ($top->orders_count ?? 0),
            'quantity' => (float) ($top->total_qty ?? 0),
            'pct_of_top' => 100.0,
        ] : null;

        return [
            'top' => $topEntry,
            'top5' => $top5,
        ];
    }

    public function getRevenueStats(): array
    {
        $from = Carbon::parse($this->startDate)->startOfDay();
        $to = Carbon::parse($this->endDate)->endOfDay();

        $current = (float) Sale::whereBetween('sale_date', [$from, $to])->sum('sale_total');

        // previous period with equal length right before $from
        $days = $from->diffInDays($to) + 1;
        $prevTo = $from->copy()->subDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();

        $previous = (float) Sale::whereBetween('sale_date', [$prevFrom, $prevTo->endOfDay()])->sum('sale_total');

        $change = null;
        if ($previous == 0.0 && $current == 0.0) {
            $change = 0.0;
        } elseif ($previous == 0.0) {
            $change = 100.0;
        } else {
            $change = (($current - $previous) / $previous) * 100.0;
        }

        // Build a series per day for the selected range
        $counts = Sale::query()
            ->whereBetween('sale_date', [$from, $to])
            ->selectRaw('DATE(sale_date) as d, SUM(sale_total) as s')
            ->groupBy('d')
            ->orderBy('d')
            ->pluck('s', 'd');

        $period = CarbonPeriod::create($from, $to);
        $labels = [];
        $values = [];
        foreach ($period as $date) {
            $d = $date->toDateString();
            $labels[] = $date->format('d');
            $values[] = (float) ($counts[$d] ?? 0);
        }

        return [
            'total' => $current,
            'previous' => $previous,
            'change' => $change,
            'labels' => $labels,
            'values' => $values,
            'max' => max(1, (int) (count($values) ? max($values) : 0)),
        ];
    }

    public function getDepositCompartmentStocks(): array
    {
        // Select only needed columns and eager load with constrained selects to avoid duplicity/overfetching
        $deposits = Deposit::query()
            ->select('id', 'name', 'capacity', 'is_stokage', 'provider_id')
            ->with([
                'provider:id,name',
                'compartments' => function ($q) {
                    $q->select('id', 'name', 'quantity', 'product_id', 'deposit_id')
                      ->with(['product' => function ($qp) {
                          $qp->select('id', 'name');
                      }])
                      ->orderBy('name');
                }
            ])
            ->orderBy('name')
            ->get();

        $globalCompartmentMax = 0.0; // kept for backward-compatibility if needed elsewhere
        $globalTotalMax = 0.0;       // max of per-deposit totals

        $data = $deposits->map(function ($dep) use (&$globalCompartmentMax, &$globalTotalMax) {
            $comps = $dep->compartments->map(function ($c) use (&$globalCompartmentMax) {
                $qty = (float) ($c->quantity ?? 0);
                $globalCompartmentMax = max($globalCompartmentMax, $qty);
                return [
                    'name' => $c->name,
                    'product' => $c->product?->name ?? '—',
                    'quantity' => $qty,
                ];
            })->values();

            $total = (float) $comps->sum('quantity');
            $globalTotalMax = max($globalTotalMax, $total);

            return [
                'deposit' => $dep->name,
                'type' => $dep->is_stokage ? 'Stockage' : 'Externe',
                'provider' => $dep->provider?->name ?? '—',
                'capacity' => (float) ($dep->capacity ?? 0),
                'total' => $total,
                'compartments' => $comps,
            ];
        })->values();

        return [
            'max' => max(1.0, (float) $globalCompartmentMax),
            'total_max' => max(1.0, (float) $globalTotalMax),
            'items' => $data,
        ];
    }

    public function getMarginStats(): array
    {
        $now = now();
        $marginDay = Loading::whereBetween('date_loading', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])->get()->sum('margin');
        $marginMonth = Loading::whereBetween('date_loading', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])->get()->sum('margin');
        $marginYear = Loading::whereBetween('date_loading', [$now->copy()->startOfYear(), $now->copy()->endOfYear()])->get()->sum('margin');

        // Evolution of margin for the 12 months of the current year
        $labels = [];
        $values = [];

        for ($m = 1; $m <= 12; $m++) {
            $date = Carbon::create($now->year, $m, 1);
            $monthName = $date->translatedFormat('F');
            $labels[] = ucfirst($monthName);

            if ($date->isAfter($now->endOfMonth())) {
                $values[] = 0;
                continue;
            }

            $monthlyMargin = Loading::whereBetween('date_loading', [
                $date->copy()->startOfMonth()->toDateTimeString(),
                $date->copy()->endOfMonth()->toDateTimeString()
            ])->get()->sum('margin');

            $values[] = (float) $monthlyMargin;
        }

        return [
            'day' => (float) $marginDay,
            'month' => (float) $marginMonth,
            'year' => (float) $marginYear,
            'labels' => $labels,
            'values' => $values,
        ];
    }

    public function render()
    {
        return view('livewire.dashboard', [
            'kpis' => $this->getKpis(),
            'shipments' => $this->getMonthlyShipmentsSeries(),
            'transportedProducts' => $this->getTopTransportedProducts(),
            'sellingProducts' => $this->getTopSellingProducts(),
            'customers' => $this->getTopCustomers(),
            'revenue' => $this->getRevenueStats(),
            'stocks' => $this->getDepositCompartmentStocks(),
            'margins' => $this->getMarginStats(),
        ]);
    }
}
