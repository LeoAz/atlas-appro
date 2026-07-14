<?php

namespace App\Http\Controllers\Appro;

use App\Http\Controllers\Controller;
use App\Models\Administration\Organisation;
use App\Models\Appro\StorageVoucher;
use Dompdf\Dompdf;

class StorageVoucherController extends Controller
{
    public function __invoke(StorageVoucher $voucher)
    {
        // Eager-load relations to ensure vehicle number and product name are available
        $voucher->load([
            'storage.deposit',
            'storage.loading.vehicle',
            'storage.loading.product',
        ]);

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
            $voucher->storage?->loading?->product?->name ?? 'N/A',
            $voucher->storage?->loading?->provider?->name ?? 'N/A',
            number_format($voucher->storage?->quantity ?? 0, 0, '', ' '),
            number_format(($voucher->storage?->quantity ?? 0) * ($voucher->storage?->loading?->product?->unit_price ?? 0), 0, ',', ' ')
        );
        $qrUrl = 'https://quickchart.io/qr?size=150x150&text=' . urlencode($qrData);

        // Vue à rendre
        $html = view('appro.storage-voucher-print', [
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
