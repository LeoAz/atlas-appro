<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon d’Achat</title>
    <style>
        @page { margin: 40px 30px; }
        body { font-family: monospace; font-size: 12px; line-height: 1.5; color: #000; }
        .header { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; }
        .header img.logo { height:80px; }
        .company-info { text-align:right; font-size:12px; line-height:1.6; }
        hr.blue { border:none; height:1px; background:#004A99; margin:15px 0 25px; }
        .details-table { width:100%; border-collapse:collapse; margin-bottom:25px; }
        .details-table td { padding:8px; vertical-align:middle; }
        .details-table strong { color:#004A99; }
        h2 { text-align:center; text-decoration:underline; color:#004A99; margin:0 0 25px; }
        .fuel-table { width:100%; border-collapse:collapse; margin-bottom:40px; }
        .fuel-table th, .fuel-table td { border:1px solid #000; padding:10px; text-align:center; }
        .fuel-table th { background:#f0f0f0; }
        .signature-table { width:100%; margin-top:40px; }
        .signature-table td { width:50%; text-align:center; padding:30px 10px 10px; }
        .signature-table .line { margin-top:50px; border-top:1px solid #000; width:80%; margin:50px auto 0; }
    </style>
</head>
<body>

<!-- Header -->
<div class="header">
    <img src="{{ asset('img/logo-color.png') }}" alt="Logo" style="max-height:100px;">
    <div class="company-info">
        <strong>{{ $org['name'] }}</strong><br>
        {{ $org['address'] }}<br>
        Tél : {{ $org['phone'] }} - Fax : {{ $org['fax'] }}<br>
        Cell: {{ $org['cell'] }} - B.P. 147 - Bamako, Mali<br>
        Email : {{ $org['email'] }}
    </div>
</div>

<hr class="blue">

<!-- QR-Code -->
<div style="text-align:right; margin-bottom:15px;">
    <img src="{{ $qrUrl }}" alt="QR-Code" style="height:90px;">
</div>

<h2>BON D’ACHAT N° {{ $voucher->code }} DU {{ $voucher->date->format('d/m/Y') }}</h2>

<!-- Détails -->
<table class="details-table">
    <tr><td><strong>Date :</strong> {{ $voucher->date->format('d/m/Y') }}</td></tr>
    <tr><td><strong>N° bon :</strong> {{ $voucher->code }}</td></tr>
</table>

<table class="fuel-table">
    <thead>
    <tr style="font-weight:bold; text-transform:uppercase;">
        <th>Fournisseur</th>
        <th>Dépôt</th>
        <th>Produit</th>
        <th>Qté (L)</th>
        <th>P.U (€)</th>
        <th>Total (€)</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td>{{ $voucher->purchase?->provider?->name ?? 'N/A' }}</td>
        <td>{{ $voucher->purchase?->deposit?->name ?? 'N/A' }}</td>
        <td>{{ $voucher->purchase?->product?->name ?? 'N/A' }}</td>
        <td>{{ number_format($voucher->purchase?->quantity ?? 0, 0, '', ' ') }}</td>
        <td>{{ number_format($voucher->purchase?->unit_price ?? 0, 2, ',', ' ') }}</td>
        <td>{{ number_format($voucher->purchase?->total_price ?? 0, 2, ',', ' ') }}</td>
    </tr>
    </tbody>
</table>

<!-- Signatures -->
<div style="bottom:25px; left:30px; width:180px; text-align:left;">
    <strong>P/LA DIRECTION</strong><br><br>
    <div style="margin-top:30px;"></div>
    <div style="border-top:1px solid #000; padding-top:5px;">Signature</div>
</div>

</body>
</html>
