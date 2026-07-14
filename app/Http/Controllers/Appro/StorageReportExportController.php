<?php

namespace App\Http\Controllers\Appro;

use App\Exports\StorageReportExport;
use App\Http\Controllers\Controller;
use App\Models\Appro\Storage;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class StorageReportExportController extends Controller
{
    public function __invoke(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');
        $depositId = $request->query('deposit_id');
        $depositType = $request->query('deposit_type');

        if (!$start || !$end) {
            $start = now()->startOfMonth()->toDateString();
            $end = now()->endOfMonth()->toDateString();
        }

        $export = new StorageReportExport($start, $end, $depositId ? (int)$depositId : null, null, $depositType);
        $filename = 'rapport_depots_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download($export, $filename);
    }
}
