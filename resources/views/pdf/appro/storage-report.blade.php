<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport de Stockage</title>
    <style>
        @page {
            margin: 1cm;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }
        .header {
            margin-bottom: 20px;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            text-transform: uppercase;
            color: #000;
        }
        .header p {
            margin: 5px 0 0;
            color: #666;
        }
        .filters {
            margin-bottom: 20px;
            background: #f9f9f9;
            padding: 10px;
            border: 1px solid #eee;
        }
        .filters table {
            width: 100%;
        }
        .filters td {
            width: 33%;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .table th {
            background-color: #f2f2f2;
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
        }
        .table td {
            border: 1px solid #ddd;
            padding: 8px;
            vertical-align: middle;
        }
        .table tr:nth-child(even) {
            background-color: #fafafa;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .footer {
            margin-top: 30px;
            text-align: right;
        }
        .footer .total-box {
            display: inline-block;
            border: 2px solid #333;
            padding: 10px 20px;
            background: #f0f0f0;
        }
        .footer .total-label {
            font-size: 12px;
            margin-right: 10px;
        }
        .footer .total-value {
            font-size: 16px;
            font-weight: bold;
        }
        .page-number:after {
            content: counter(page);
        }
        .logo {
            float: left;
            max-height: 80px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <img src="{{ asset('img/logo-color.png') }}" alt="Logo" style="max-height: 80px;">
        </div>
        <div style="float: right; text-align: right;">
            <h1>Rapport de Stockage</h1>
            <p>Généré le {{ now()->format('d/m/Y à H:i') }}</p>
        </div>
        <div style="clear: both;"></div>
    </div>

    <div class="filters">
        <table>
            <tr>
                <td><strong>Période :</strong> Du {{ \Carbon\Carbon::parse($start)->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($end)->format('d/m/Y') }}</td>
                <td><strong>Type de dépôt :</strong>
                    @if($depositType === 'storage')
                        Dépôts de stockage
                    @elseif($depositType === 'loading')
                        Dépôts de chargement
                    @else
                        Tous les types
                    @endif
                </td>
                <td><strong>Dépôt :</strong> {{ $depositName ?? 'Tous les dépôts' }}</td>
            </tr>
        </table>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th width="12%">Date</th>
                <th width="28%">Véhicule / Citerne</th>
                <th width="20%">Produit</th>
                <th width="25%">Dépôt</th>
                <th width="15%" class="text-right">Quantité</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    $veh = optional($row->loading?->vehicle)->registration_number;
                    $trl = optional($row->loading?->vehicle)->trailer_number;
                    $vehLabel = trim(($veh ?? '-') . ($trl ? ' / ' . $trl : ''));
                @endphp
                <tr>
                    <td class="text-center">{{ $row->storage_date?->format('d/m/Y') }}</td>
                    <td>{{ $vehLabel }}</td>
                    <td>{{ optional($row->loading?->product)->name }}</td>
                    <td>{{ $row->deposit?->name }}</td>
                    <td class="text-right font-bold">{{ number_format((float)$row->quantity, 0, '', ' ') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Aucune donnée disponible pour cette période</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <div class="total-box">
            <span class="total-label">QUANTITÉ TOTALE :</span>
            <span class="total-value">{{ number_format($sumQty, 0, '', ' ') }}</span>
        </div>
        <p style="margin-top: 20px; font-size: 9px; color: #999;">
            Page <span class="page-number"></span>
        </p>
    </div>
</body>
</html>
