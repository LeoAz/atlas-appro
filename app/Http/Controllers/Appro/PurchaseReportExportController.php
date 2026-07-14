<?php

namespace App\Http\Controllers\Appro;

use App\Exports\PurchaseReportExport;
use App\Http\Controllers\Controller;
use App\Models\Appro\Purchase;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class PurchaseReportExportController extends Controller
{
    public function __invoke(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');
        $depositId = $request->query('deposit_id');
        $productId = $request->query('product_id');
        $search = $request->query('search');

        if (!$start || !$end) {
            $start = now()->startOfMonth()->toDateString();
            $end = now()->endOfMonth()->toDateString();
        }

        $export = new PurchaseReportExport($start, $end, $depositId ? (int)$depositId : null, $productId ? (int)$productId : null, $search);
        $filename = 'rapport_achats_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download($export, $filename);
    }
}
