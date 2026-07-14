<?php

namespace App\Http\Controllers\Sale;

use App\Exports\TurnoverReportExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class TurnoverReportExportController extends Controller
{
    public function __invoke(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');
        $depositId = $request->query('deposit_id');
        $saleType = $request->query('sale_type');

        if (!$start || !$end) {
            $start = now()->startOfMonth()->toDateString();
            $end = now()->endOfMonth()->toDateString();
        }

        $export = new TurnoverReportExport(
            $start,
            $end,
            $depositId ? (int)$depositId : null,
            $saleType ?: null,
        );
        $filename = 'rapport_chiffre_affaires_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download($export, $filename);
    }
}
