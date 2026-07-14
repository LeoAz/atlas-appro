<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des chargements</title>
    <style>
        @page { margin: 20px; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 10px; color: #333; line-height: 1.4; }
        .header { margin-bottom: 20px; text-align: center; }
        .company-name { font-size: 16px; font-weight: bold; color: #004A99; }
        .title { font-size: 14px; font-weight: bold; margin-top: 10px; text-decoration: underline; }
        .filters { margin-bottom: 10px; font-style: italic; font-size: 9px; }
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
        <div class="title">LISTE DES CHARGEMENTS</div>
        @if($dateRange)
            <div class="filters">Période : Du {{ \Carbon\Carbon::parse($dateRange['start'])->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($dateRange['end'])->format('d/m/Y') }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Code</th>
                <th>Véhicule</th>
                <th>Citerne</th>
                <th>Produit</th>
                <th>Dépôt</th>
                <th>Position</th>
                <th class="text-right">Qté (L)</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($loadings as $loading)
                <tr>
                    <td>{{ $loading->date_loading ? $loading->date_loading->format('d/m/Y') : '-' }}</td>
                    <td>{{ $loading->code }}</td>
                    <td>{{ $loading->vehicle?->registration_number }}</td>
                    <td>{{ $loading->vehicle?->trailer_number }}</td>
                    <td>{{ $loading->product?->name }}</td>
                    <td>{{ $loading->deposit?->name }}</td>
                    <td>{{ $loading->lastCity?->name ?? $loading->destination }}</td>
                    <td class="text-right font-mono">{{ number_format($loading->quantity, 0, '', ' ') }}</td>
                    <td>{{ $loading->status }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="7" class="text-right">TOTAL</th>
                <th class="text-right font-mono">{{ number_format($loadings->sum('quantity'), 0, '', ' ') }}</th>
                <th></th>
            </tr>
        </tfoot>
    </table>

    <div style="margin-top: 30px; width: 300px;">
        <div style="font-weight: bold; margin-bottom: 10px; text-decoration: underline;">RÉCAPITULATIF PAR PRODUIT</div>
        <table style="width: 100%;">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th class="text-right">Nombre de chargements</th>
                </tr>
            </thead>
            <tbody>
                @foreach($loadings->groupBy(fn($l) => $l->product?->name)->sortKeys() as $productName => $group)
                    <tr>
                        <td>{{ $productName ?: 'Inconnu' }}</td>
                        <td class="text-right font-mono">{{ $group->count() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        Imprimé le {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
