<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $delivery->code }} - Bon de livraison</title>
    <style>
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 12px; color: #111; }
        .container { width: 100%; }
        .row { display: flex; flex-wrap: nowrap; justify-content: space-between; align-items: center; }
        .col { display: block; }
        .mb-2 { margin-bottom: 8px; }
        .mb-4 { margin-bottom: 16px; }
        .mt-2 { margin-top: 8px; }
        .mt-4 { margin-top: 16px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .muted { color: #666; }
        .box { border: 1px solid #e5e7eb; padding: 10px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        th { text-transform: uppercase; font-size: 11px; color: #444; text-align: left; }
        .mono { font-family: monospace; }
        .logo { height: 54px; }
        .qr { height: 96px; }
        .field-grid { display: flex; flex-wrap: wrap; gap: 10px; }
        .field { border: 1px solid #e5e7eb; border-radius: 4px; padding: 6px 8px; flex: 1 1 48%; min-height: 46px; }
        .field.sm { min-height: 38px; }
        .field.full { flex-basis: 100%; }
        .label { font-size: 11px; color: #555; text-transform: uppercase; margin-bottom: 4px; }
        .sig-row { display:flex; gap: 10px; margin-top: 12px; }
        .sig { border: 1px solid #e5e7eb; border-radius: 4px; padding: 8px; height: 90px; flex: 1; display:flex; flex-direction:column; justify-content:space-between; }
        .sig .title { font-size: 11px; color:#444; text-transform: uppercase; }
        .sig .line { border-top: 1px dashed #bbb; height: 1px; margin-top: 8px; }
    </style>
</head>
<body>
<div class="container">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col">
            @if(!empty($org['logo']))
                <div style="width:90px; height:90px; display:flex; align-items:center; justify-content:center; background:#f4f4f5;">
                    <img src="{{ asset('img/logo-color.png') }}" alt="Logo" style="max-width:80px; max-height:80px; object-fit:contain;">
                </div>
            @endif
            <div style="margin-top:8px; font-weight: 700; font-size:14px;">{{ $org['name'] ?? config('app.name') }}@if(!empty($org['acronym'])) ({{ $org['acronym'] }})@endif</div>
            @if(!empty($org['address']))<div class="muted">{{ $org['address'] }}</div>@endif
            <div class="muted">
                @if(!empty($org['tel']))<span>Tél: {{ $org['tel'] }}</span>@endif
                @if(!empty($org['cell']))<span style="margin-left:8px;">Cell: {{ $org['cell'] }}</span>@endif
                @if(!empty($org['fax']))<span style="margin-left:8px;">Fax: {{ $org['fax'] }}</span>@endif
                @if(!empty($org['email']))<span style="margin-left:8px;">Email: {{ $org['email'] }}</span>@endif
            </div>
            <div class="muted">
                @if(!empty($org['nif']))<span>NIF: {{ $org['nif'] }}</span>@endif
                @if(!empty($org['bp']))<span style="margin-left:8px;">BP: {{ $org['bp'] }}</span>@endif
            </div>
        </div>
        <div class="col text-right">
            <div style="font-weight:700; font-size:16px;">BON DE LIVRAISON</div>
            <div>BL: <span class="mono">{{ $delivery->code }}</span></div>
            <div>Date: {{ $delivery->date_delivery ? \Illuminate\Support\Carbon::parse($delivery->date_delivery)->format('d/m/Y') : '' }}</div>
        </div>
    </div>

    <!-- Parties -->
    <div class="row mb-4">
        <div class="col box" style="width:48%">
            <div class="muted" style="text-transform: uppercase; font-size: 11px;">De</div>
            <div><strong>{{ $org['name'] ?? config('app.name') }}</strong></div>
            @if(!empty($org['address']))<div class="muted">{{ $org['address'] }}</div>@endif
            @if(!empty($org['tel']))<div class="muted">Tél: {{ $org['tel'] }}</div>@endif
            @if(!empty($org['email']))<div class="muted">Email: {{ $org['email'] }}</div>@endif
            @if(!empty($org['nif']))<div class="muted">NIF: {{ $org['nif'] }}</div>@endif
            @if(!empty($org['bp']))<div class="muted">BP: {{ $org['bp'] }}</div>@endif
        </div>
        <div class="col box" style="width:48%">
            <div class="muted" style="text-transform: uppercase; font-size: 11px;">À</div>
            <div><strong>{{ $customer['name'] ?? $delivery->customer }}</strong></div>
            @if(!empty($customer['address']))<div class="muted">{{ $customer['address'] }}</div>@endif
            @if(!empty($customer['contact']))<div class="muted">Contact: {{ $customer['contact'] }}</div>@endif
        </div>
    </div>

    <!-- Détail Livraison -->
    <table class="mb-4">
        <thead>
        <tr>
            <th>Produit</th>
            <th>Véhicule</th>
            <th style="text-align:right;">Qté (L)</th>
            <th style="text-align:right;">Livré (L)</th>
            <th style="text-align:right;">Manquant (L)</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>{{ $delivery->product }}</td>
            <td>{{ $delivery->vehicle }}</td>
            <td style="text-align:right;" class="mono">{{ number_format((float)$delivery->quantity, 0, '', ' ') }}</td>
            <td style="text-align:right;" class="mono">{{ number_format((float)$delivery->delivery_quantity, 0, '', ' ') }}</td>
            <td style="text-align:right;" class="mono">{{ number_format((float)$delivery->missing, 0, '', ' ') }}</td>
        </tr>
        </tbody>
    </table>

    @if(!empty($delivery->description))
        <div class="mb-4">
            <div class="muted" style="text-transform: uppercase; font-size: 11px;">Description</div>
            <div>{{ $delivery->description }}</div>
        </div>
    @endif

    <!-- Zone de saisie manuelle -->
    <div class="mb-4">
        <div class="label">Informations complémentaires (à renseigner manuellement)</div>
        <div class="field-grid">
            <div class="field"><div class="label">Chauffeur</div></div>
            <div class="field"><div class="label">Matricule véhicule</div></div>
            <div class="field"><div class="label">Téléphone</div></div>
            <div class="field"><div class="label">Lieu de livraison</div></div>
            <div class="field"><div class="label">Heure départ</div></div>
            <div class="field"><div class="label">Heure arrivée</div></div>
            <div class="field full"><div class="label">Référence commande</div></div>
            <div class="field full" style="min-height:64px;"><div class="label">Observations</div></div>
        </div>
        <div class="sig-row">
            <div class="sig">
                <div class="title">Préparé par</div>
                <div class="line"></div>
                <div class="muted" style="font-size:11px;">Nom et signature</div>
            </div>
            <div class="sig">
                <div class="title">Transporteur (Chauffeur)</div>
                <div class="line"></div>
                <div class="muted" style="font-size:11px;">Nom et signature</div>
            </div>
            <div class="sig">
                <div class="title">Réceptionnaire (Client)</div>
                <div class="line"></div>
                <div class="muted" style="font-size:11px;">Nom et signature</div>
            </div>
            <div class="sig">
                <div class="title">Cachet du client</div>
            </div>
        </div>
    </div>

    <!-- Pied de page avec QR et horodatage -->
    <div class="row mt-4">
        <div class="col">
            @if(!empty($qrUrl))
                <img src="{{ $qrUrl }}" alt="QR" class="qr">
            @endif
        </div>
        <div class="col text-right muted">
            Imprimé le {{ $printed_at->format('d/m/Y H:i') }}
        </div>
    </div>
</div>
</body>
</html>
