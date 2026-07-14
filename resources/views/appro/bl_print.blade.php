<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de Livraison</title>
    <style>
        @page { margin: 40px 30px; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 12px; color: #000; line-height: 1.5; }
        .header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .company-info { text-align: right; font-size: 12px; line-height: 1.6; }
        hr.blue { border: none; height: 1px; background-color: #004A99; margin-top: 15px; margin-bottom: 25px; }
        .details-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        .details-table td { padding: 8px; vertical-align: middle; }
        .details-table strong { color: #004A99; }
        h2 { text-align:center; text-decoration:underline; color:#004A99; margin: 15px 0 10px 0; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 30px; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 10px; text-align: center; }
        .data-table th { background-color: #f0f0f0; text-transform: uppercase; }
        .signature-table { width: 100%; border-collapse: collapse; margin-top: 30px; margin-bottom: 50px; }
        .signature-table td { width: 25%; text-align: center; padding: 24px 10px 8px 10px; }
        .signature-table .line { margin-top: 30px; border-top: 1px solid #000; width: 80%; margin-left: auto; margin-right: auto; }
    </style>
</head>
<body>

<!-- Header -->
<div class="header">
    <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('img/logo-color.png'))) }}" alt="Logo" style="max-height: 100px;">
    <div class="company-info">
        <strong>{{ $org['name'] }}</strong><br>
        {{ $org['address'] }}<br>
        Tél : {{ $org['phone'] }}@if(!empty($org['fax'])) - Fax : {{ $org['fax'] }}@endif<br>
        Email : {{ $org['email'] }}
    </div>
</div>

<hr class="blue">

<table class="details-table">
    <tr>
        <td style="text-align:right;">
            <img src="{{ $qrUrl }}" alt="QR-Code" style="height:90px;width:90px;">
        </td>
    </tr>
</table>

<h2>
    BON DE LIVRAISON N° {{ $delivery->code }} DU {{ $delivery->date_delivery ? \Illuminate\Support\Carbon::parse($delivery->date_delivery)->format('d/m/Y') : '' }}
</h2>

<!-- Date / BL -->
<table class="details-table">
    <tr><td><strong>Date :</strong> {{ $delivery->date_delivery ? \Illuminate\Support\Carbon::parse($delivery->date_delivery)->format('d/m/Y') : '' }}</td></tr>
    <tr><td><strong>N° de BL :</strong> {{ $delivery->code }}</td></tr>
    <tr><td><strong>Client :</strong> {{ $delivery->customer }}</td></tr>
</table>

<table class="data-table">
    <thead>
    <tr style="font-weight: bold; text-transform: uppercase;">
        <th>Véhicule</th>
        <th>Produit</th>
        <th>Qté (L)</th>
        <th>Livré (L)</th>
        <th>Manquant (L)</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td>{{ $delivery->vehicle ?: ($loading?->vehicle?->registration_number ) }} / {{ $delivery->vehicle ?: ($loading?->vehicle?->trailer_number ) }}</td>
        <td>{{ $delivery->product ?: ($loading?->product?->name) }}</td>
        <td>{{ number_format((float) $delivery->quantity, 0, '', ' ') }}</td>
        <td></td>
        <td></td>
    </tr>
    </tbody>
</table>

<!-- Signatures -->
<table class="signature-table">
    <tr>
        <td>
            RECEPTIONNAIRE
            <div class="line"></div>
            Signature
        </td>
        <td>
            LE FOURNISSEUR
            <div class="line"></div>
            Signature
        </td>
    </tr>
</table>

</body>
</html>
