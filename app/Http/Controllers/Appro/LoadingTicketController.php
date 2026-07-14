<?php

namespace App\Http\Controllers\Appro;

use App\Http\Controllers\Controller;
use App\Models\Administration\Organisation;
use App\Models\Appro\Loading;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class LoadingTicketController extends Controller
{
    public function __invoke(Loading $loading)
    {
        $organisation = Organisation::first();

        $org = [
            'name'    => $organisation?->name ?? config('app.name', 'ATLAS LOGISTIQUE'),
            'address' => $organisation?->address ?? '123 Rue du Commerce',
            'phone'   => $organisation?->tel ?? '01 23 45 67 89',
            'email'   => $organisation?->email ?? 'info@xyz.com',
            'fax'   => $organisation?->fax ?? '01 23 45 67 89',
            'cell'   => $organisation?->cell ?? '01 23 45 67 89',
            'logo'    => $organisation?->logo
                ? 'storage/' . $organisation->logo
                : 'img/logo-color.png',
        ];

        $data = [
            'loading'     => $loading,
            'org'         => $org,
            'printed_at'  => now(),
            'code'        => $loading->code,
            'date'        => $loading->date_loading->format('d-m-Y'),
            'destination' => $loading->destination,
            'product'     => $loading->product?->name,
            'quantity'    => $loading->quantity,
            'vehicle'     => $loading->vehicle?->registration_number,
            'deposit'     => $loading->deposit?->name,
            'provider'    => $loading->provider?->name,
        ];

        // Données formatées pour le QR-Code : Code / Produit / Fournisseur / quantité / Montant total
        $qrData = sprintf(
            '%s / %s / %s / %s / %s',
            $loading->code,
            $loading->product?->name ?? 'N/A',
            $loading->provider?->name ?? 'N/A',
            number_format($loading->quantity ?? 0, 0, '', ' '),
            number_format($loading->total_price ?? 0, 0, ',', ' ')
        );
        $qrUrl = 'https://quickchart.io/qr?size=150x150&text=' . urlencode($qrData);

        $data = [
            'loading'    => $loading,
            'org'        => $org,
            'qrUrl'      => $qrUrl,
            'printed_at' => now(),
        ];

        $html = view('appro.bc_print', $data)->render();

        // Configuration Dompdf
        $dompdf = new Dompdf([
            'defaultFont' => 'Helvetica',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
        ]);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');

        // Rendu PDF
        $dompdf->render();

        return $dompdf->stream("{$loading->code}.pdf", ['Attachment' => 1]);
    }
}
