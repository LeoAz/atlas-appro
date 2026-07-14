<?php

namespace App\Http\Controllers\Appro;

use App\Http\Controllers\Controller;
use App\Models\Administration\Organisation;
use App\Models\Appro\PurchaseVoucher;
use Dompdf\Dompdf;

class PurchaseVoucherController extends Controller
{
    public function __invoke(PurchaseVoucher $voucher)
    {
        $organisation = Organisation::first();

        $org = [
            'name'    => $organisation?->name ?? config('app.name', 'ATLAS LOGISTIQUE'),
            'address' => $organisation?->address ?? '123 Rue du Commerce',
            'phone'   => $organisation?->tel ?? '01 23 45 67 89',
            'email'   => $organisation?->email ?? 'info@xyz.com',
            'fax'     => $organisation?->fax ?? '01 23 45 67 89',
            'cell'    => $organisation?->cell ?? '01 23 45 67 89',
            'logo'    => $organisation?->logo
                ? 'storage/' . $organisation->logo
                : 'img/logo-color.png',
        ];

        // Données formatées pour le QR-Code : Code / Produit / Fournisseur / quantité / Montant total
        $qrData = sprintf(
            '%s / %s / %s / %s / %s',
            $voucher->code,
            $voucher->purchase?->product?->name ?? 'N/A',
            $voucher->purchase?->provider?->name ?? 'N/A',
            number_format($voucher->purchase?->quantity ?? 0, 0, '', ' '),
            number_format($voucher->purchase?->total_price ?? 0, 0, ',', ' ')
        );
        $qrUrl = 'https://quickchart.io/qr?size=150x150&text=' . urlencode($qrData);

        // Vue à rendre
        $html = view('appro.purchase-voucher-print', [
            'voucher'    => $voucher,
            'org'        => $org,
            'qrUrl'      => $qrUrl,
            'printed_at' => now(),
        ])->render();

        $dompdf = new Dompdf([
            'defaultFont'        => 'Helvetica',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'    => true,
        ]);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->stream("{$voucher->code}.pdf", ['Attachment' => 1]);
    }
}
