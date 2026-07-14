<?php

namespace App\Livewire\Reports;

use App\Models\Appro\Loading;
use App\Models\Operation\Deposit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LoadingMarginReportExport;

class LoadingMarginReport extends Component
{
    use WithPagination;

    #[Url]
    public $start_date;

    #[Url]
    public $end_date;

    #[Url]
    public $deposit_id;

    #[Url]
    public $vehicle_id;

    public function mount()
    {
        $this->start_date = $this->start_date ?? now()->startOfMonth()->toDateString();
        $this->end_date = $this->end_date ?? now()->endOfMonth()->toDateString();
    }

    public function exportExcel()
    {
        return Excel::download(
            new LoadingMarginReportExport($this->start_date, $this->end_date, $this->deposit_id, $this->vehicle_id),
            'rapport_marges_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['start_date', 'end_date', 'deposit_id', 'vehicle_id'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $query = Loading::query()
            ->with(['vehicle', 'deposit', 'product', 'expenses', 'items', 'cities'])
            ->whereBetween('date_loading', [$this->start_date, $this->end_date]);

        if ($this->deposit_id) {
            $query->where('deposit_id', $this->deposit_id);
        }

        if ($this->vehicle_id) {
            $query->where('vehicle_id', $this->vehicle_id);
        }

        $loadings = $query->latest('date_loading')->get(); // On récupère tout pour le total correct sur toutes les pages

        return view('livewire.reports.loading-margin-report', [
            'loadings' => $loadings,
            'deposits' => Deposit::all(),
            'vehicles' => \App\Models\Exploitation\Vehicle::all(),
            'stats' => $this->getStats(),
        ]);
    }

    protected function getStats()
    {
        setlocale(LC_TIME, 'fr_FR.UTF-8');
        Carbon::setLocale('fr');

        $now = now();

        // Marge du jour
        $marginDay = $this->calculateMarginForPeriod($now->copy()->startOfDay(), $now->copy()->endOfDay());

        // Marges mensuelles pour l'année en cours
        $monthlyMargins = [];
        $currentMonth = $now->month;
        $year = $now->year;

        for ($m = 1; $m <= $currentMonth; $m++) {
            $startOfMonth = Carbon::create($year, $m, 1)->startOfMonth()->toDateTimeString();
            $endOfMonth = Carbon::create($year, $m, 1)->endOfMonth()->toDateTimeString();

            $query = Loading::query()
                ->whereBetween('date_loading', [$startOfMonth, $endOfMonth]);

            if ($this->deposit_id) {
                $query->where('deposit_id', $this->deposit_id);
            }

            if ($this->vehicle_id) {
                $query->where('vehicle_id', $this->vehicle_id);
            }

            $margin = $query->get()
                ->sum(function ($loading) {
                    return $loading->margin;
                });

            $monthlyMargins[] = [
                'month_name' => Carbon::create($year, $m, 1)->translatedFormat('F'),
                'margin' => $margin
            ];
        }

        // Marge par an (cumul de tous les mois calculés)
        $marginYear = collect($monthlyMargins)->sum('margin');

        // Marge par dépôt
        $marginByDeposit = Deposit::query()
            ->select('id', 'name')
            ->get()
            ->map(function ($deposit) {
                $query = Loading::where('deposit_id', $deposit->id)
                    ->whereBetween('date_loading', [$this->start_date, $this->end_date]);

                if ($this->vehicle_id) {
                    $query->where('vehicle_id', $this->vehicle_id);
                }

                $loadings = $query->get();
                $deposit->margin = $loadings->sum(function ($loading) {
                    return $loading->margin;
                });
                return $deposit;
            });

        // Marge par axe (Ville de chargement)
        $marginByAxe = Loading::query()
            ->select('destination')
            ->whereNotNull('destination')
            ->whereBetween('date_loading', [$this->start_date, $this->end_date])
            ->distinct()
            ->get()
            ->map(function ($axe) {
                $query = Loading::where('destination', $axe->destination)
                    ->whereBetween('date_loading', [$this->start_date, $this->end_date]);

                if ($this->deposit_id) {
                    $query->where('deposit_id', $this->deposit_id);
                }

                if ($this->vehicle_id) {
                    $query->where('vehicle_id', $this->vehicle_id);
                }

                $loadings = $query->get();
                return (object)[
                    'name' => $axe->destination,
                    'margin' => $loadings->sum(function ($loading) {
                        return $loading->margin;
                    })
                ];
            });

        return [
            'day' => $marginDay,
            'monthly' => $monthlyMargins,
            'year' => $marginYear,
            'by_deposit' => $marginByDeposit,
            'by_axe' => $marginByAxe,
        ];
    }

    protected function calculateMarginForPeriod($start, $end)
    {
        $query = Loading::query()
            ->whereBetween('date_loading', [$start, $end]);

        if ($this->deposit_id) {
            $query->where('deposit_id', $this->deposit_id);
        }

        if ($this->vehicle_id) {
            $query->where('vehicle_id', $this->vehicle_id);
        }

        return $query->get()
            ->sum(function ($loading) {
                return $loading->margin;
            });
    }
}
