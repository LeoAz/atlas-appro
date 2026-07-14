<?php

namespace App\Http\Controllers\Appro;

use App\Http\Controllers\Controller;
use App\Models\Operation\Deposit;
use App\Models\Administration\Organisation;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class StockReportGlobalPdfController extends Controller
{
    public function __invoke(Request $request)
    {
        $depositType = $request->query('type');
        $depositId = $request->query('deposit_id');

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

        $query = Deposit::query()
            ->with(['compartments.product', 'provider'])
            ->when($depositType, function ($q) use ($depositType) {
                if ($depositType === 'storage') $q->where('is_stokage', true);
                if ($depositType === 'loading') $q->where('is_stokage', false);
            })
            ->when($depositId, fn($q) => $q->where('id', $depositId));

        $deposits = $query->get();

        $pdf = Pdf::loadView('pdf.appro.stock-report-global', [
            'deposits' => $deposits,
            'depositType' => $depositType,
            'depositId' => $depositId,
            'reportDate' => now()->format('d/m/Y H:i'),
            'org' => $org,
        ]);

        $pdf->setPaper('a4', 'portrait');

        $filename = 'rapport_stock_global_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }
}
