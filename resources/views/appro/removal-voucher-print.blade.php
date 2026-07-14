<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon d'Enlèvement N° {{ $voucher->number }}</title>
    <style>
        @page { margin: 30px; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 13px; color: #2c3e50; line-height: 1.5; }
        .container { width: 100%; position: relative; }

        /* Header Styles */
        .header-table { width: 100%; margin-bottom: 20px; border: none; }
        .logo-cell { width: 33%; text-align: left; vertical-align: middle; }
        .title-cell { width: 34%; text-align: center; vertical-align: middle; }
        .date-cell { width: 33%; text-align: right; vertical-align: top; font-weight: bold; }

        .main-title { color: #004A99; font-size: 24px; font-weight: bold; margin: 0; }
        .main-title span { color: #e74c3c; }

        /* Info Boxes */
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        .info-table td { border: 1.5px solid #2c3e50; padding: 10px; width: 50%; vertical-align: top; }
        .info-label { display: block; color: #004A99; font-size: 11px; font-weight: bold; text-transform: uppercase; margin-bottom: 5px; border-bottom: 1px solid #eee; }
        .info-value { font-size: 16px; font-weight: bold; color: #000; }

        .instruction { margin: 15px 0; font-style: italic; color: #004A99; font-weight: bold; font-size: 14px; }

        /* Vehicles Table */
        .table { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1.5px solid #004A99; }
        .table th { background-color: #004A99; color: white; padding: 8px; text-align: left; font-size: 11px; text-transform: uppercase; }
        .table td { border: 1px solid #004A99; padding: 10px; text-align: left; font-size: 15px; font-weight: bold; }

        /* Main Content Grid (Products, Volume, Obs) */
        .main-grid { width: 100%; border-collapse: collapse; border: 1.5px solid #004A99; }
        .main-grid th { background-color: #004A99; color: white; padding: 8px; text-align: center; font-size: 11px; text-transform: uppercase; }
        .main-grid td { border: 1.5px solid #004A99; vertical-align: top; padding: 0; }

        .products-cell { width: 30%; }
        .volume-cell { width: 35%; text-align: center; vertical-align: middle; font-size: 55px; font-weight: bold; color: #2c3e50; }
        .obs-cell { width: 35%; padding: 10px; }

        .product-item { padding: 10px; border-bottom: 1px solid #004A99; position: relative; min-height: 40px; }
        .product-item:last-child { border-bottom: none; }
        .product-name { font-weight: bold; font-size: 16px; color: #004A99; line-height: 30px; }
        .checkbox { float: right; width: 30px; height: 30px; border: 2px solid #2c3e50; text-align: center; line-height: 30px; font-weight: bold; font-size: 20px; }

        /* Signature */
        .signature-table { width: 100%; margin-top: 30px; }
        .signature-box { border: 1.5px solid #004A99; width: 280px; height: 130px; padding: 0; margin-left: auto; }
        .signature-title { background-color: #004A99; color: white; padding: 5px 10px; font-weight: bold; font-size: 12px; }

        /* Footer */
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; border-top: 2px solid #004A99; padding-top: 15px; background: white; }
        .footer-org { font-weight: bold; font-size: 14px; margin-bottom: 3px; color: #004A99; }
        .footer-details { font-size: 10px; color: #34495e; }
        .footer-print { margin-top: 8px; font-size: 9px; color: #7f8c8d; }
    </style>
</head>
<body>

<div class="container">
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('img/logo-color.png'))) }}" alt="Logo" style="max-height: 80px;">
            </td>
            <td class="title-cell">
                <h1 class="main-title">BON D'ENLÈVEMENT N° : <span>{{ $voucher->number }}</span></h1>
            </td>
            <td class="date-cell">
                Date : {{ $voucher->date->format('d/m/Y') }}
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td>
                <span class="info-label">Provenance :</span>
                <span class="info-value">{{ $voucher->provenance }}</span>
            </td>
            <td>
                <span class="info-label">Fournisseur :</span>
                <span class="info-value">{{ $voucher->provider->name }}</span>
            </td>
        </tr>
    </table>

    <div class="instruction">Veuillez Charger le Camion</div>

    <table class="table">
        <thead>
            <tr>
                <th style="width: 33%">Marque</th>
                <th style="width: 34%">Matricule</th>
                <th style="width: 33%">Capacité Totale</th>
            </tr>
        </thead>
        <tbody>
            @foreach($voucher->vehicles as $vehicle)
            <tr>
                <td>{{ $vehicle->brand }}</td>
                <td>{{ $vehicle->registration_number }}</td>
                <td>{{ number_format((float)$vehicle->capacity, 0, ',', ' ') }} L</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="main-grid">
        <thead>
            <tr>
                <th style="width: 30%">Produit</th>
                <th style="width: 35%">Volume</th>
                <th style="width: 35%">Observations</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="products-cell">
                    @php
                        $allProducts = \App\Models\Exploitation\Product::all();
                        $selectedProductIds = $voucher->products->pluck('id')->toArray();
                    @endphp
                    @foreach($allProducts as $product)
                    <div class="product-item">
                        <span class="product-name">{{ $product->name }}</span>
                        <div class="checkbox">{{ in_array($product->id, $selectedProductIds) ? 'X' : '' }}</div>
                        <div style="clear: both;"></div>
                    </div>
                    @endforeach
                </td>
                <td class="volume-cell">
                    {{ number_format((float)$voucher->volume, 0, ',', ' ') }}
                </td>
                <td class="obs-cell">
                    {{ $voucher->observation }}
                </td>
            </tr>
        </tbody>
    </table>

    <table class="signature-table">
        <tr>
            <td></td>
            <td style="width: 280px;">
                <div class="signature-box">
                    <div class="signature-title">Signature Autorisée</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        <div class="footer-org">{{ $org['name'] }}</div>
        <div class="footer-details">
            {{ $org['address'] }} @if(!empty($org['email'])) | Email : {{ $org['email'] }}@endif @if(!empty($org['phone'])) | Tél : {{ $org['phone'] }}@endif<br>
            Registre Ma Bko 22 B 4246 / NIF : 083344146P / Compte BDM : N * 20401420860-70
        </div>
        <div class="footer-print">Document généré le {{ $printed_at->format('d/m/Y \à H:i') }}</div>
    </div>
</div>

</body>
</html>
