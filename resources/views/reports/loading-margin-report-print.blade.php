<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport des marges par chargement</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 1cm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 10pt;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 18pt;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 6px 4px;
            text-align: right;
        }
        th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        td.text-left {
            text-align: left;
        }
        td.text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .text-green {
            color: #16a34a;
        }
        .text-red {
            color: #dc2626;
        }
        .footer {
            margin-top: 30px;
            text-align: right;
            font-size: 8pt;
        }
        .stats-container {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }
        .stats-card {
            width: 30%;
            border: 1px solid #ccc;
            padding: 10px;
        }
        .stats-card h2 {
            margin-top: 0;
            font-size: 12pt;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
            text-transform: uppercase;
        }
        .stats-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 9pt;
        }
        .stats-total {
            border-top: 1px solid #eee;
            margin-top: 10px;
            padding-top: 5px;
            font-weight: bold;
        }
        .capitalize {
            text-transform: capitalize;
        }
        @media print {
            .no-print {
                display: none;
            }
            body {
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="padding: 10px; background: #eee; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 8px 16px; cursor: pointer;">Imprimer</button>
        <button onclick="window.history.back()" style="padding: 8px 16px; cursor: pointer;">Retour</button>
    </div>

    <div class="header">
        <h1>Rapport des marges par chargement</h1>
        <p>Période : du {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</p>
        @if($deposit)
            <p>Dépôt : {{ $deposit->name }}</p>
        @endif
        @if($vehicle)
            <p>Camion : {{ $vehicle->registration_number }}</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Camion</th>
                <th>Capacité</th>
                <th>Axe</th>
                <th>Prix Dépôt</th>
                <th>Transport</th>
                <th>Douane</th>
                <th>Passage</th>
                <th>Transit</th>
                <th>Autre</th>
                <th>Total Charges</th>
                <th>Vente</th>
                <th>Marge</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalQty = 0;
                $totalPurchase = 0;
                $totalTransport = 0;
                $totalDouane = 0;
                $totalPassage = 0;
                $totalTransit = 0;
                $totalAutre = 0;
                $totalExpenses = 0;
                $totalSale = 0;
                $totalMargin = 0;
            @endphp
            @foreach($loadings as $loading)
                @php
                    $totalQty += $loading->quantity;
                    $totalPurchase += $loading->total_purchase_amount;
                    $totalTransport += $loading->transport_expense;
                    $totalDouane += $loading->droit_douane_expense;
                    $totalPassage += $loading->frais_passage_expense;
                    $totalTransit += $loading->frais_transit_expense;
                    $totalAutre += $loading->autre_charge_expense;
                    $totalExpenses += $loading->total_expenses;
                    $totalSale += $loading->total_sale;
                    $totalMargin += $loading->margin;
                @endphp
                <tr>
                    <td class="text-center">{{ $loading->date_loading?->format('d/m/Y') }}</td>
                    <td class="text-left">{{ $loading->vehicle?->registration_number }}</td>
                    <td>{{ number_format($loading->quantity, 0, ',', ' ') }}</td>
                    <td class="text-left">{{ $loading->destination ?? 'N/A' }}</td>
                    <td>{{ number_format($loading->total_purchase_amount, 0, ',', ' ') }}</td>
                    <td>{{ number_format($loading->transport_expense, 0, ',', ' ') }}</td>
                    <td>{{ number_format($loading->droit_douane_expense, 0, ',', ' ') }}</td>
                    <td>{{ number_format($loading->frais_passage_expense, 0, ',', ' ') }}</td>
                    <td>{{ number_format($loading->frais_transit_expense, 0, ',', ' ') }}</td>
                    <td>{{ number_format($loading->autre_charge_expense, 0, ',', ' ') }}</td>
                    <td class="font-bold">{{ number_format($loading->total_expenses, 0, ',', ' ') }}</td>
                    <td>{{ number_format($loading->total_sale, 0, ',', ' ') }}</td>
                    <td class="font-bold {{ $loading->margin >= 0 ? 'text-green' : 'text-red' }}">
                        {{ number_format($loading->margin, 0, ',', ' ') }}
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-bold" style="background-color: #f9f9f9;">
                <td colspan="2" class="text-center">TOTAUX</td>
                <td>{{ number_format($totalQty, 0, ',', ' ') }}</td>
                <td></td>
                <td>{{ number_format($totalPurchase, 0, ',', ' ') }}</td>
                <td>{{ number_format($totalTransport, 0, ',', ' ') }}</td>
                <td>{{ number_format($totalDouane, 0, ',', ' ') }}</td>
                <td>{{ number_format($totalPassage, 0, ',', ' ') }}</td>
                <td>{{ number_format($totalTransit, 0, ',', ' ') }}</td>
                <td>{{ number_format($totalAutre, 0, ',', ' ') }}</td>
                <td>{{ number_format($totalExpenses, 0, ',', ' ') }}</td>
                <td>{{ number_format($totalSale, 0, ',', ' ') }}</td>
                <td class="{{ $totalMargin >= 0 ? 'text-green' : 'text-red' }}">
                    {{ number_format($totalMargin, 0, ',', ' ') }}
                </td>
            </tr>
        </tfoot>
    </table>

    <div class="stats-container">
        <div class="stats-card">
            <h2>Récapitulatif Temporel</h2>
            <div class="stats-row">
                <span>Marge du jour:</span>
                <span class="font-bold {{ $stats['day'] >= 0 ? 'text-green' : 'text-red' }}">{{ number_format($stats['day'], 0, ',', ' ') }}</span>
            </div>

            <div style="margin-top: 10px; font-weight: bold; font-size: 8pt; text-transform: uppercase; color: #666;">Détail mensuel ({{ now()->year }})</div>
            @foreach($stats['monthly'] as $monthData)
                <div class="stats-row">
                    <span class="capitalize">{{ $monthData['month_name'] }}:</span>
                    <span class="{{ $monthData['margin'] >= 0 ? 'text-green' : 'text-red' }}">{{ number_format($monthData['margin'], 0, ',', ' ') }}</span>
                </div>
            @endforeach

            <div class="stats-row stats-total">
                <span>Marge cumulée {{ now()->year }}:</span>
                <span class="{{ $stats['year'] >= 0 ? 'text-green' : 'text-red' }}">{{ number_format($stats['year'], 0, ',', ' ') }}</span>
            </div>
        </div>

        <div style="width: 65%; display: flex; justify-content: space-between;">
            <!-- On pourrait rajouter ici les marges par dépôt ou par axe si nécessaire,
                 mais l'issue mettait l'accent sur le récapitulatif temporel -->
        </div>
    </div>

    <div class="footer">
        Imprimé le {{ now()->format('d/m/Y H:i') }}
    </div>

    <script>
        // Optionnel : lancer l'impression automatiquement
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>
