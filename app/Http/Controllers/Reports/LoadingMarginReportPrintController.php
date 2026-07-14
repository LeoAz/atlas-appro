<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Appro\Loading;
use App\Models\Operation\Deposit;
use Illuminate\Http\Request;

class LoadingMarginReportPrintController extends Controller
{
    public function __invoke(Request $request)
    {
        $startDate = $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->endOfMonth()->toDateString());
        $depositId = $request->query('deposit_id');
        $vehicleId = $request->query('vehicle_id');

        $query = Loading::with(['vehicle', 'deposit', 'expenses', 'items'])
            ->whereBetween('date_loading', [$startDate, $endDate]);

        if ($depositId) {
            $query->where('deposit_id', $depositId);
        }

        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }

        $loadings = $query->latest('date_loading')->get();
        $deposit = $depositId ? Deposit::find($depositId) : null;
        $vehicle = $vehicleId ? \App\Models\Exploitation\Vehicle::find($vehicleId) : null;

        return view('reports.loading-margin-report-print', [
            'loadings' => $loadings,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'deposit' => $deposit,
            'vehicle' => $vehicle,
            'stats' => $this->getStats($depositId, $vehicleId),
        ]);
    }

    protected function getStats($deposit_id, $vehicle_id)
    {
        setlocale(LC_TIME, 'fr_FR.UTF-8');
        \Carbon\Carbon::setLocale('fr');

        $now = now();

        // Marge du jour
        $marginDay = $this->calculateMarginForPeriod($now->copy()->startOfDay(), $now->copy()->endOfDay(), $deposit_id, $vehicle_id);

        // Marges mensuelles pour l'année en cours
        $monthlyMargins = [];
        $currentMonth = $now->month;
        $year = $now->year;

        for ($m = 1; $m <= $currentMonth; $m++) {
            $startOfMonth = \Carbon\Carbon::create($year, $m, 1)->startOfMonth()->toDateTimeString();
            $endOfMonth = \Carbon\Carbon::create($year, $m, 1)->endOfMonth()->toDateTimeString();

            $query = Loading::query()
                ->whereBetween('date_loading', [$startOfMonth, $endOfMonth]);

            if ($deposit_id) {
                $query->where('deposit_id', $deposit_id);
            }

            if ($vehicle_id) {
                $query->where('vehicle_id', $vehicle_id);
            }

            $margin = $query->get()
                ->sum(function ($loading) {
                    return $loading->margin;
                });

            $monthlyMargins[] = [
                'month_name' => \Carbon\Carbon::create($year, $m, 1)->translatedFormat('F'),
                'margin' => $margin
            ];
        }

        // Marge par an (cumul de tous les mois calculés)
        $marginYear = collect($monthlyMargins)->sum('margin');

        return [
            'day' => $marginDay,
            'monthly' => $monthlyMargins,
            'year' => $marginYear,
        ];
    }

    protected function calculateMarginForPeriod($start, $end, $deposit_id, $vehicle_id)
    {
        $query = Loading::query()
            ->whereBetween('date_loading', [$start, $end]);

        if ($deposit_id) {
            $query->where('deposit_id', $deposit_id);
        }

        if ($vehicle_id) {
            $query->where('vehicle_id', $vehicle_id);
        }

        return $query->get()
            ->sum(function ($loading) {
                return $loading->margin;
            });
    }
}
