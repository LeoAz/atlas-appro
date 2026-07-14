<?php

namespace App\Http\Controllers\Appro;

use App\Http\Controllers\Controller;
use App\Models\Administration\Organisation;
use App\Models\Exploitation\RemovalVoucher;
use Dompdf\Dompdf;

class RemovalVoucherPrintController extends Controller
{
    public function __invoke(RemovalVoucher $voucher)
    {
        $organisation = Organisation::first();

        $org = [
            'name'    => $organisation?->name ?? config('app.name', 'APPRO'),
            'address' => $organisation?->address ?? '',
            'phone'   => $organisation?->tel ?? '',
            'email'   => $organisation?->email ?? '',
            'logo'    => $organisation?->logo
                ? 'storage/' . $organisation->logo
                : 'img/logo-color.png',
        ];

        // Vue à rendre
        $html = view('appro.removal-voucher-print', [
            'voucher'    => $voucher,
            'org'        => $org,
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

        return $dompdf->stream("Bon_Enlevement_{$voucher->number}.pdf", ['Attachment' => 1]);
    }
}
