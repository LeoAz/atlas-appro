<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de Chargement</title>
    <style>
        @page {
            margin: 40px 30px;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 12px;
            color: #000;
            line-height: 1.5;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .header img.logo {
            height: 80px;
        }
        .company-info {
            text-align: right;
            font-size: 12px;
            line-height: 1.6;
        }
        hr.blue {
            border: none;
            height: 1px;
            background-color: #004A99;
            margin-top: 15px;
            margin-bottom: 25px;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .details-table td {
            padding: 8px;
            vertical-align: middle;
        }
        .details-table strong {
            color: #004A99;
        }
        h3 {
            margin: 25px 0 20px 0;
        }
        h4 {
            margin-top: 30px;
            margin-bottom: 15px;
            color: #004A99;
        }
        .fuel-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }
        .fuel-table th, .fuel-table td {
            border: 1px solid #000;
            padding: 10px;
            text-align: center;
        }
        .fuel-table th {
            background-color: #f0f0f0;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 40px;
            margin-bottom: 60px;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            padding: 30px 10px 10px 10px;
        }
        .signature-table .line {
            margin-top: 50px;
            border-top: 1px solid #000;
            width: 80%;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>

<!-- Header -->
<div class="header">
    <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('img/logo-color.png'))) }}" alt="Logo" style="max-height: 100px;">
    <div class="company-info">
        <strong>{{ $org['name'] }}</strong><br>
        {{ $org['address'] }}<br>
        Tél : {{ $org['phone'] }} - Fax : {{ $org['fax'] }}<br>
        Cell: {{ $org['phone'] }} - B.P. 147 - Bamako, Mali<br>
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
<h2 style="text-align:center; text-decoration:underline; color:#004A99;">
    BORDEAU DE CHARGEMENT N° {{ $loading->code }} DU {{ $loading->date_loading->format('d/m/Y') }}
</h2>

<!-- Date / N° / Code-barres -->
<table class="details-table">
    <tr><td><strong>Date :</strong> {{ $loading->date_loading->format('d/m/Y') }}</td></tr>
    <tr><td><strong>N° de chargement :</strong> {{ $loading->code }}</td></tr>
</table>

<table class="fuel-table">
    <thead>
    <tr style="font-weight: bold; text-transform: uppercase;">
        <th>Véhicule</th>
        <th>Produit</th>
        <th>Dépôt</th>
        <th>Fournisseur</th>
        <th>Quantité</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td>{{ $loading->vehicle?->registration_number }}</td>
        <td>{{ $loading->product?->name }}</td>
        <td>{{ $loading->deposit?->name }}</td>
        <td>{{ $loading->provider?->name }}</td>
        <td>{{ number_format($loading->quantity, 0, '', ' ') }} Litres</td>
    </tr>
    </tbody>
</table>

<!-- Signatures -->
<div style="margin-top: 30px;">
    <table class="signature-table">
        <tr>
            <td>
                LE TRANSPORTEUR
                <div class="line"></div>
                Signature
            </td>
            <td>
                BON DE SORTIE DEPOT
                <div class="line"></div>
                Signature
            </td>
        </tr>
    </table>
</div>


</body>
</html>
