<?php

namespace App\Http\Controllers\Sale;

use App\Http\Controllers\Controller;
use App\Models\Administration\Organisation;
use App\Models\Sale\Delivery;
use Dompdf\Dompdf;

class DeliverySlipController extends Controller
{
    public function __invoke(Delivery $delivery)
    {
        $delivery->load(['item.loading.vehicle', 'item.loading.product', 'item.sale.client']);

        // Use the related Loading record for the bc_print template
        $loading = optional($delivery->item)->loading;

        // Build organisation info compatible with appro/bc_print.blade.php (expects 'phone', 'fax', etc.)
        $organisation = Organisation::first();
        $org = [
            'name'    => $organisation?->name ?? config('app.name', 'Société'),
            'address' => $organisation?->address,
            'phone'   => $organisation?->tel ?? $organisation?->cell,
            'fax'     => $organisation?->fax,
            'email'   => $organisation?->email,
            'logo'    => $organisation?->logo
                ? 'storage/' . $organisation->logo
                : 'img/logo-color.png',
        ];

        // Données formatées pour le QR-Code : Code / Produit / Client / quantité / Montant total
        $qrData = sprintf(
            '%s / %s / %s / %s / %s',
            $delivery->code,
            $delivery->product ?? 'N/A',
            $delivery->customer ?? 'N/A',
            number_format($delivery->delivery_quantity ?? 0, 0, '', ' '),
            number_format(($delivery->delivery_quantity ?? 0) * (optional($delivery->item)->unit_price ?? 0), 0, ',', ' ')
        );
        $qrUrl = 'https://quickchart.io/qr?size=150x150&text=' . urlencode($qrData);

        // Render the requested template for the delivery slip
        $html = view('appro.bl_print', [
            'delivery'   => $delivery,
            'loading'    => $loading,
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

        return $dompdf->stream($delivery->code . '.pdf', ['Attachment' => 1]);
    }
}
