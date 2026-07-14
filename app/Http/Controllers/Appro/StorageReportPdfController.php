<?php

namespace App\Http\Controllers\Appro;

use App\Http\Controllers\Controller;
use App\Models\Administration\Organisation;
use App\Models\Appro\Storage;
use App\Models\Operation\Deposit;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class StorageReportPdfController extends Controller
{
    public function __invoke(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');
        $depositId = $request->query('deposit_id');
        $depositType = $request->query('deposit_type');

        $organisation = Organisation::first();
        $org = [
            'name'    => $organisation?->name ?? config('app.name', 'Société'),
            'address' => $organisation?->address,
            'tel'     => $organisation?->tel ?? $organisation?->cell,
            'email'   => $organisation?->email,
            'logo'    => $organisation?->logo
                ? 'storage/' . $organisation->logo
                : 'img/logo-color.png',
        ];

        if (!$start || !$end) {
            $start = now()->startOfMonth()->toDateString();
            $end = now()->endOfMonth()->toDateString();
        }

        $query = Storage::query()
            ->with(['deposit', 'loading.product', 'loading.vehicle'])
            ->when($depositId, fn($q) => $q->where('deposit_id', $depositId))
            ->when($depositType, function ($q) use ($depositType) {
                if ($depositType === 'storage') {
                    $q->whereHas('deposit', fn($dq) => $dq->where('is_stokage', true));
                } elseif ($depositType === 'loading') {
                    $q->whereHas('deposit', fn($dq) => $dq->where('is_stokage', false));
                }
            })
            ->whereBetween('storage_date', [$start, $end])
            ->orderBy('storage_date', 'desc');

        $rows = $query->get();
        $sumQty = $rows->sum('quantity');

        $depositName = $depositId ? Deposit::find($depositId)?->name : null;

        $pdf = Pdf::loadView('pdf.appro.storage-report', [
            'rows' => $rows,
            'start' => $start,
            'end' => $end,
            'depositType' => $depositType,
            'depositName' => $depositName,
            'sumQty' => $sumQty,
            'org' => $org,
        ]);

        $filename = 'rapport_stockage_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }
}
