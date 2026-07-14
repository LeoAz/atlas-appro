<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport de Stock Global</title>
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
            width: 50%;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .table th {
            background-color: #f2f2f2;
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
        }
        .table td {
            border: 1px solid #ddd;
            padding: 6px;
            vertical-align: middle;
        }
        .deposit-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
        .sub-table {
            width: 100%;
            border-collapse: collapse;
            margin: 5px 0;
        }
        .sub-table th {
            background-color: #f8f9fa;
            font-size: 8px;
            color: #666;
            border: 1px solid #eee;
        }
        .sub-table td {
            border: 1px solid #eee;
            font-size: 9px;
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
        .badge {
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 8px;
            text-transform: uppercase;
            color: white;
        }
        .badge-storage { background-color: #0d6efd; }
        .badge-loading { background-color: #6c757d; }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #999;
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
            <h1>Rapport de Stock Global</h1>
            <p>Généré le {{ $reportDate }}</p>
        </div>
        <div style="clear: both;"></div>
    </div>

    <div class="filters">
        <table>
            <tr>
                <td><strong>Type de dépôt :</strong>
                    @if($depositType === 'storage') Dépôts de stockage
                    @elseif($depositType === 'loading') Dépôts de chargement
                    @else Tous les types @endif
                </td>
                <td><strong>Dépôt spécifique :</strong>
                    @if($depositId)
                        {{ \App\Models\Operation\Deposit::find($depositId)?->name }}
                    @else Tous les dépôts @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th width="40%">Dépôt / Compartiments</th>
                <th width="15%">Type</th>
                <th width="22%" class="text-right">Capacité Totale</th>
                <th width="23%" class="text-right">Stock Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($deposits as $deposit)
                <tr class="deposit-row">
                    <td>{{ $deposit->name }}</td>
                    <td>
                        <span class="badge {{ $deposit->is_stokage ? 'badge-storage' : 'badge-loading' }}">
                            {{ $deposit->is_stokage ? 'Stockage' : 'Chargement' }}
                        </span>
                    </td>
                    <td class="text-right">{{ number_format($deposit->capacity, 0, '', ' ') }}</td>
                    <td class="text-right">{{ number_format($deposit->compartments->sum('quantity'), 0, '', ' ') }}</td>
                </tr>
                <tr>
                    <td colspan="4" style="padding: 0 10px 10px 10px;">
                        <table class="sub-table">
                            <thead>
                                <tr>
                                    <th width="40%">Compartiment</th>
                                    <th width="30%">Produit</th>
                                    <th width="30%" class="text-right">Stock Actuel</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($deposit->compartments as $comp)
                                    <tr>
                                        <td>{{ $comp->name }}</td>
                                        <td>{{ $comp->product?->name }}</td>
                                        <td class="text-right font-bold">{{ number_format($comp->quantity, 0, '', ' ') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">Aucun dépôt trouvé</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Page <span class="page-number"></span></p>
    </div>
</body>
</html>
