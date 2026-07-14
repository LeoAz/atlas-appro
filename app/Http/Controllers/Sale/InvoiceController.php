<?php

namespace App\Http\Controllers\Sale;

use App\Http\Controllers\Controller;
use App\Models\Administration\Organisation;
use App\Models\Sale\Sale;
use Dompdf\Dompdf;
use Illuminate\Support\Carbon;

class InvoiceController extends Controller
{
    public function __invoke(Sale $sale)
    {
        // Load needed relations
        $sale->load([
            'client',
            'items.loading.vehicle',
            'items.loading.product',
        ]);

        // Organisation block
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

        // Données formatées pour le QR-Code : Code / Produit / Client / quantité / Montant total
        $qrData = sprintf(
            '%s / %s / %s / %s / %s',
            $sale->code,
            $sale->items->first()?->loading?->product?->name ?? $sale->items->first()?->product?->name ?? 'N/A',
            $sale->client?->name ?? 'N/A',
            number_format($sale->items->sum('quantity'), 0, '', ' '),
            number_format($sale->items->sum('total_price'), 0, ',', ' ')
        );
        $qrUrl = 'https://quickchart.io/qr?size=150x150&text=' . urlencode($qrData);

        // Render HTML
        $html = view('sale.invoice_print', [
            'sale'       => $sale,
            'org'        => $org,
            'qrUrl'      => $qrUrl,
            'printed_at' => now(),
        ])->render();

        $dompdf = new Dompdf([
            'defaultFont' => 'Helvetica',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
        ]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->stream($sale->code . '.pdf', ['Attachment' => 1]);
    }
}
