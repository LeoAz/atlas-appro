<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture - {{ $sale->code }}</title>
    <style>
        @page { margin: 40px 30px 100px 30px; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 12px; color: #000; line-height: 1.5; }
        .header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .company-info { text-align: right; font-size: 12px; line-height: 1.6; }
        hr.blue { border: none; height: 1px; background-color: #004A99; margin-top: 15px; margin-bottom: 25px; }
        .details-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        .details-table td { padding: 8px; vertical-align: middle; }
        .details-table strong { color: #004A99; }
        h2 { text-align:center; text-decoration:underline; color:#004A99; margin: 15px 0 10px 0; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 20px; }
        .items-table th, .items-table td { border: 1px solid #000; padding: 8px; }
        .items-table th { background-color: #f0f0f0; text-transform: uppercase; font-size: 11px; }
        .totals { width: 100%; margin-top: 10px; }
        .totals .label { text-align: right; padding-right: 10px; }
        .totals .value { text-align: right; font-weight: bold; }
        .footer { position: fixed; bottom: -20px; left: 0; right: 0; text-align: center; border-top: 1px solid #004A99; padding-top: 10px; }
    </style>
</head>
<body>

<div class="header">
    <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('img/logo-color.png'))) }}" alt="Logo" style="max-height: 100px;">
    <div class="company-info">
        <strong>{{ $org['name'] }}</strong><br>
        {{ $org['address'] }}<br>
        @if(!empty($org['tel']))Tél : {{ $org['tel'] }}@endif @if(!empty($org['email'])) - Email : {{ $org['email'] }}@endif
    </div>
</div>

<hr class="blue">

<table class="details-table">
    <tr>
        <td><strong>Facture N° :</strong> <span>{{ $sale->code }}</span></td>
        <td style="text-align:right;"><img src="{{ $qrUrl }}" alt="QR" style="height:90px;width:90px;"></td>
    </tr>
    <tr>
        <td><strong>Date :</strong> {{ $sale->sale_date?->format('d/m/Y') }}</td>
        <td></td>
    </tr>
</table>

<table class="details-table">
    <tr>
        <td style="width:48%; vertical-align:top;">
            <div style="font-weight:bold; text-transform: uppercase; color:#444;">De</div>
            <div><strong>{{ $org['name'] }}</strong></div>
            @if(!empty($org['address']))<div>{{ $org['address'] }}</div>@endif
            @if(!empty($org['tel']))<div>Tél: {{ $org['tel'] }}</div>@endif
            @if(!empty($org['email']))<div>Email: {{ $org['email'] }}</div>@endif
        </td>
        <td style="width:4%;"></td>
        <td style="width:48%; vertical-align:top;">
            <div style="font-weight:bold; text-transform: uppercase; color:#444;">À</div>
            <div><strong>{{ $sale->client?->name }}</strong></div>
            @if(!empty($sale->client?->address))<div>{{ $sale->client?->address }}</div>@endif
            @if(!empty($sale->client?->contact))<div>Contact: {{ $sale->client?->contact }}</div>@endif
        </td>
    </tr>
</table>

<table class="items-table">
    <thead>
    <tr>
        <th>Description</th>
        <th style="text-align:right;">Quantité (L)</th>
        <th style="text-align:right;">PU</th>
        <th style="text-align:right;">Total</th>
    </tr>
    </thead>
    <tbody>
    @php $subtotal = 0; @endphp
    @foreach($sale->items as $it)
        @php $line = (float)($it->total_price ?? (float)$it->unit_price * ((float)$it->quantity - (float)$it->missing)); $subtotal += $line; @endphp
        <tr>
            <td>
                {{ optional($it->loading->product)->name ?? 'Chargement ' . ($it->loading->code ?? '-') }}
                @php $veh = optional($it->loading->vehicle); @endphp
                @if($veh)
                    — {{ $veh->registration_number }}{{ $veh->trailer_number ? ' / ' . $veh->trailer_number : '' }}
                @endif
                @if($it->missing > 0)
                    <br><small>(Manquant: {{ number_format((float)$it->missing, 0, '', ' ') }} L)</small>
                @endif
            </td>
            <td style="text-align:right;">
                {{ number_format((float)$it->quantity, 0, '', ' ') }}
                @if($it->missing > 0)
                    <br><span style="font-size: 0.8em; color: #666;">Net: {{ number_format((float)$it->quantity - (float)$it->missing, 0, '', ' ') }}</span>
                @endif
            </td>
            <td style="text-align:right;">{{ number_format((float)$it->unit_price, 0, '', ' ') }}</td>
            <td style="text-align:right;">{{ number_format($line, 0, '', ' ') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totals">
    <tr>
        <td class="label" style="width:70%;">Montant Total:</td>
        <td class="value" style="width:30%;">{{ number_format($subtotal, 0, '', ' ') }}</td>
    </tr>
</table>

<div class="footer">
    <div style="font-weight: bold; margin-bottom: 5px;">{{ $org['name'] }}</div>
    <div style="font-size: 10px; color: #333;">
        {{ $org['address'] }} @if(!empty($org['email'])) - Email : {{ $org['email'] }}@endif @if(!empty($org['tel'])) - Tél : {{ $org['tel'] }}@endif<br>
        Registre Ma Bko 22 B 4246 / NIF : 083344146P / Compte BDM : N * 20401420860-70
    </div>
    <div style="margin-top: 10px; font-size: 9px; color: #777;">Imprimé le {{ $printed_at->format('d/m/Y H:i') }}</div>
</div>

</body>
</html>
