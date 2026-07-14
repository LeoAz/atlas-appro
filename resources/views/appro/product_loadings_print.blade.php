<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Récapitulatif des chargements - {{ $productName }}</title>
    <style>
        @page { margin: 20px; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 10px; color: #333; line-height: 1.4; }
        .header { margin-bottom: 20px; text-align: center; }
        .company-name { font-size: 16px; font-weight: bold; color: #004A99; }
        .title { font-size: 14px; font-weight: bold; margin-top: 10px; text-decoration: underline; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 0.5px solid #ccc; padding: 6px 4px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; text-transform: uppercase; font-size: 8px; }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; }
        .footer { margin-top: 20px; text-align: right; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">APPRO</div>
        <div class="title">LISTE DES CHARGEMENTS – {{ $productName }}</div>
        <div style="margin-top: 5px;">Chargements non facturés</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Code</th>
                <th>Véhicule</th>
                <th>Citerne</th>
                <th>Dépôt</th>
                <th>Produit</th>
                <th>Position</th>
                <th class="text-right">Quantité (L)</th>
            </tr>
        </thead>
        <tbody>
            @php $total = 0; @endphp
            @foreach($rows as $row)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                    <td>{{ $row['code'] }}</td>
                    <td>{{ $row['vehicle'] }}</td>
                    <td>{{ $row['trailer'] }}</td>
                    <td>{{ $row['deposit'] }}</td>
                    <td>{{ $row['product'] }}</td>
                    <td>{{ $row['destination'] }}</td>
                    <td class="text-right font-mono">{{ number_format($row['quantity'], 0, '', ' ') }}</td>
                </tr>
                @php $total += $row['quantity']; @endphp
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="7" class="text-right">TOTAL</th>
                <th class="text-right font-mono">{{ number_format($total, 0, '', ' ') }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Imprimé le {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
