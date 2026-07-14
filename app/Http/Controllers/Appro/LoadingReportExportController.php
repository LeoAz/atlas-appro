<?php

namespace App\Http\Controllers\Appro;

use App\Exports\LoadingReportExport;
use App\Http\Controllers\Controller;
use App\Models\Appro\Loading;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class LoadingReportExportController extends Controller
{
    public function __invoke(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');
        $depositId = $request->query('deposit_id');
        $vehicleId = $request->query('vehicle_id');

        // Default to current month if dates not provided
        if (!$start || !$end) {
            $start = now()->startOfMonth()->toDateString();
            $end = now()->endOfMonth()->toDateString();
        }

        $export = new LoadingReportExport(
            $start,
            $end,
            $depositId ? (int)$depositId : null,
            $vehicleId ? (int)$vehicleId : null
        );
        $filename = 'rapport_chargements_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download($export, $filename);
    }
}
