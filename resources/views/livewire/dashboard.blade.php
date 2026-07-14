<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.card>
            <x-slot name="header">
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">Dépôts</div>
            </x-slot>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-semibold">{{ $kpis['deposits'] }}</div>
                </div>
                <flux:icon name="building" class="size-6 text-slate-600" />
            </div>
        </x-ui.card>
        <x-ui.card>
            <x-slot name="header">
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">Véhicules</div>
            </x-slot>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-semibold">{{ $kpis['vehicles'] }}</div>
                </div>
                <flux:icon name="truck" class="size-6 text-slate-600" />
            </div>
        </x-ui.card>
        <x-ui.card>
            <x-slot name="header">
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">Disponibles</div>
            </x-slot>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-semibold">{{ $kpis['vehicles_available'] }}</div>
                </div>
                <flux:icon name="check" class="size-6 text-slate-600" />
            </div>
        </x-ui.card>
        <x-ui.card>
            <x-slot name="header">
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">En voyage</div>
            </x-slot>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-semibold">{{ $kpis['vehicles_on_trip'] }}</div>
                </div>
                <flux:icon name="arrow-right" class="size-6 text-slate-600" />
            </div>
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">Evolution des marges</div>
                    <flux:text class="mt-1">Evolution mensuelle sur l'année</flux:text>
                </div>
            </x-slot>
            <div class="mt-2">
                <div class="relative h-64" wire:ignore>
                    <div
                        x-data="{
                            init() {
                                const render = () => {
                                    const options = {
                                        chart: { type: 'area', spacing: [8,8,8,8], style: { fontFamily: 'ui-sans-serif, system-ui' } },
                                        title: { text: null },
                                        credits: { enabled: false },
                                        legend: { enabled: false },
                                        xAxis: { categories: @js($margins['labels']), tickWidth: 0, lineColor: 'rgba(148,163,184,0.25)', labels: { style: { color: '#64748b', fontSize: '11px' } } },
                                        yAxis: { title: { text: null }, gridLineColor: 'rgba(148,163,184,0.15)', labels: { style: { color: '#64748b', fontSize: '11px' } } },
                                        plotOptions: { area: { fillColor: { linearGradient: { x1: 0, y1: 0, x2: 0, y2: 1 }, stops: [[0, 'rgba(16,185,129,0.3)'], [1, 'rgba(16,185,129,0)']] }, marker: { enabled: false } } },
                                        series: [{ name: 'Marge', data: @js($margins['values']), color: '#10b981', lineWidth: 2 }]
                                    };
                                    Highcharts.chart(this.$el, options);
                                };

                                if (window.Highcharts) { render(); return; }
                                if (window.__loadingHighcharts) {
                                    const once = () => { document.removeEventListener('highcharts:ready', once); render(); };
                                    document.addEventListener('highcharts:ready', once);
                                    return;
                                }
                                window.__loadingHighcharts = true;
                                const s = document.createElement('script');
                                s.src = 'https://code.highcharts.com/highcharts.js';
                                s.async = true;
                                s.onload = () => { window.__loadingHighcharts = false; document.dispatchEvent(new Event('highcharts:ready')); };
                                document.head.appendChild(s);
                                const once = () => { document.removeEventListener('highcharts:ready', once); render(); };
                                document.addEventListener('highcharts:ready', once);
                            }
                        }"
                        class="w-full h-full"
                    ></div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card>
            <x-slot name="header">
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">Récapitulatif des marges</div>
            </x-slot>
            <div class="space-y-6 py-4">
                <div class="flex items-center justify-between border-b pb-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-green-100 rounded-lg text-green-600">
                            <flux:icon.banknotes class="size-6" />
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 uppercase font-bold">Marge du jour</div>
                            <div class="text-2xl font-bold {{ $margins['day'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($margins['day'], 0, ',', ' ') }} <small class="text-xs">FCFA</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between border-b pb-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-blue-100 rounded-lg text-blue-600">
                            <flux:icon.calendar class="size-6" />
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 uppercase font-bold">Marge du mois</div>
                            <div class="text-2xl font-bold {{ $margins['month'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($margins['month'], 0, ',', ' ') }} <small class="text-xs">FCFA</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-purple-100 rounded-lg text-purple-600">
                            <flux:icon.chart-pie class="size-6" />
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 uppercase font-bold">Marge de l'année</div>
                            <div class="text-2xl font-bold {{ $margins['year'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($margins['year'], 0, ',', ' ') }} <small class="text-xs">FCFA</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <x-slot name="header">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-700 font-bold font-mono uppercase">Evolutiion des chargements du mois en cours
                        </div>
                        <flux:text class="mt-1">Nombre de chargements par jour (mois en cours)</flux:text>
                    </div>
                </div>
            </x-slot>
            <div class="mt-2">
                @php
                    $labels = $shipments['labels'];
                    $values = $shipments['values'];
                @endphp
                <div class="relative h-55" wire:ignore>
                    <div
                        x-data="{
                            init() {
                                const options = {
                                    chart: { type: 'spline', spacing: [8,8,8,8], style: { fontFamily: 'ui-sans-serif, system-ui' } },
                                    title: { text: null },
                                    credits: { enabled: false },
                                    legend: { enabled: false },
                                    xAxis: { categories: @js($labels), tickWidth: 0, lineColor: 'rgba(148,163,184,0.25)', labels: { style: { color: '#64748b', fontSize: '11px' } } },
                                    yAxis: { min: 0, title: { text: null }, gridLineColor: 'rgba(148,163,184,0.15)', labels: { style: { color: '#64748b', fontSize: '11px' } } },
                                    plotOptions: { series: { animation: { duration: 400 } }, spline: { marker: { enabled: false } } },
                                    series: [{ name: 'Chargements', data: @js($values), color: '#0ea5e9', lineWidth: 2 }]
                                };
                                const render = () => Highcharts.chart(this.$el, options);
                                if (window.Highcharts) { render(); return; }
                                if (window.__loadingHighcharts) {
                                    const once = () => { document.removeEventListener('highcharts:ready', once); render(); };
                                    document.addEventListener('highcharts:ready', once);
                                    return;
                                }
                                window.__loadingHighcharts = true;
                                const s = document.createElement('script');
                                s.src = 'https://code.highcharts.com/highcharts.js';
                                s.async = true;
                                s.onload = () => { window.__loadingHighcharts = false; document.dispatchEvent(new Event('highcharts:ready')); };
                                document.head.appendChild(s);
                                const once = () => { document.removeEventListener('highcharts:ready', once); render(); };
                                document.addEventListener('highcharts:ready', once);
                            }
                        }"
                        class="w-full h-full"
                    ></div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Situation du chiffre d'affaires
                    </div>
                    <flux:text class="mt-1">Période personnalisée</flux:text>
                </div>
            </x-slot>
            <div class="space-y-3">
                <div class="flex items-center gap-2">
                    <flux:date-picker type="date" wire:model.live="startDate" class="flex-1" locale="fr-FR" />
                    <flux:date-picker type="date" wire:model.live="endDate" class="flex-1" locale="fr-FR" />
                </div>
                <div class="flex items-end justify-between">
                    <div>
                        <div class="text-2xl font-semibold">{{ number_format($revenue['total'], 0, ',', ' ') }}</div>
                        <div class="text-xs text-gray-500">Période sélectionnée</div>
                    </div>
                    <div class="text-right">
                        @php $chg = round($revenue['change'], 1); @endphp
                        <div class="text-sm {{ $chg >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ $chg >= 0 ? '+' : '' }}{{ $chg }}%
                        </div>
                        <div class="text-xs text-gray-500">vs période précédente</div>
                    </div>
                </div>
                @php
                    $labels2 = $revenue['labels'];
                    $values2 = $revenue['values'];
                    $max2 = max(1, $revenue['max']);
                    $count2 = max(1, count($labels2));
                    $width2 = 600;
                    $height2 = 160;
                    $padding2 = 24;
                    $plotW2 = $width2 - $padding2 * 2;
                    $plotH2 = $height2 - $padding2 * 2;
                    $barGap = 4; // px between bars in viewport units
                    // Compute bar width based on count
                    $barW = $count2 > 0 ? max(2, floor($plotW2 / $count2) - $barGap) : 6;
                @endphp
                <svg viewBox="0 0 {{ $width2 }} {{ $height2 }}" class="w-full">
                    @for($i = 0; $i < $count2; $i++)
                        @php
                            $x = $padding2 + $i * (($plotW2) / max(1, $count2));
                            $val = (float)($values2[$i] ?? 0);
                            $h = ($max2 > 0) ? ($plotH2 * ($val / $max2)) : 0;
                            $y = $padding2 + ($plotH2 - $h);
                            $delay = 50 * $i; // ms
                        @endphp
                        <rect x="{{ $x }}" y="{{ $y }}" width="{{ $barW }}" height="{{ $h }}" rx="5" ry="5" fill="#22c55e"
                              style="transform-origin: {{ $x + $barW/2 }}px {{ $padding2 + $plotH2 }}px; transform: scaleY(0); animation: barGrow 600ms ease-out {{ $delay }}ms forwards;">
                            <title>{{ ($labels2[$i] ?? '') }}: {{ number_format($val, 0, ',', ' ') }}</title>
                        </rect>
                    @endfor
                </svg>
                <style>
                    @keyframes barGrow { to { transform: scaleY(1); } }
                </style>
            </div>
        </x-ui.card>
    </div>

    <x-ui.card>
        <x-slot name="header">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Situation des dépôts
                    </div>
                    <flux:text class="mt-1">Barres empilées par dépôt (compartiments)</flux:text>
                </div>
            </div>
        </x-slot>
        @php
            $items = collect($stocks['items'] ?? []);

            // Prepare a compact structure per deposit for frontend to build stacks per deposit
            // 1) Filter out zero-quantity compartments
            // 2) Exclude deposits that end up with no compartments
            $depositsForJs = $items->map(function($dep){
                $comps = collect($dep['compartments'] ?? [])
                    ->filter(function($c){ return (float)($c['quantity'] ?? 0) > 0; })
                    ->map(function($c){
                        return [
                            'name' => trim(($c['name'] ?? '—') . ' — ' . ($c['product'] ?? '—')),
                            'product' => (string)($c['product'] ?? '—'),
                            'quantity' => (float)($c['quantity'] ?? 0),
                        ];
                    })->values();
                return [
                    'label' => trim(($dep['deposit'] ?? '—')),
                    'compartments' => $comps,
                ];
            })
            ->filter(function($d){ return (collect($d['compartments'])->count() ?? 0) > 0; })
            ->values();

            // X-axis categories: one per remaining (filtered) deposit
            $labelsDeposits = collect($depositsForJs)->pluck('label')->values();

            // A color palette to assign colors deterministically (used on the frontend)
            $palette = ['#0ea5e9','#22c55e','#f59e0b','#6366f1','#14b8a6','#ef4444','#84cc16','#a855f7','#06b6d4','#f97316','#64748b'];
        @endphp
        <div class="relative" wire:ignore>
            <div
                x-data="{
                    deposits: @js($depositsForJs),
                    labels: @js($labelsDeposits),
                    palette: @js($palette),
                    showPie: false,
                    selectedIndex: null,
                    selectedTitle: '',
                    ensureHighcharts(cb){
                        const run = () => typeof cb === 'function' && cb();
                        if (window.Highcharts) { run(); return; }
                        if (window.__loadingHighcharts) {
                            const once = () => { document.removeEventListener('highcharts:ready', once); run(); };
                            document.addEventListener('highcharts:ready', once);
                            return;
                        }
                        window.__loadingHighcharts = true;
                        const s = document.createElement('script');
                        s.src = 'https://code.highcharts.com/highcharts.js';
                        s.async = true;
                        s.onload = () => { window.__loadingHighcharts = false; document.dispatchEvent(new Event('highcharts:ready')); };
                        document.head.appendChild(s);
                        const once = () => { document.removeEventListener('highcharts:ready', once); run(); };
                        document.addEventListener('highcharts:ready', once);
                    },
                    renderBars(){
                        const depositCount = this.deposits.length;
                        const buildEmpty = () => Array.from({length: Math.max(1, depositCount)}, () => 0);

                        const series = [];
                        // For each deposit, add compartment series stacked under the deposit name
                        this.deposits.forEach((dep, depIndex) => {
                            const stackKey = dep.label;
                            const comps = Array.isArray(dep.compartments) ? dep.compartments : [];
                            comps.forEach((c, i) => {
                                const data = buildEmpty();
                                const val = parseFloat(c.quantity || 0);
                                data[depIndex] = isNaN(val) ? 0 : val;
                                series.push({
                                    name: c.name || '—',
                                    data,
                                    stack: stackKey,
                                    showInLegend: false,
                                    color: this.palette[(depIndex + i) % this.palette.length],
                                });
                            });
                            // Control series to display only deposit name in legend and toggle its stack
                            const controlData = buildEmpty(); // zeros: invisible
                            series.push({
                                name: stackKey,
                                data: controlData,
                                stack: stackKey,
                                showInLegend: true,
                                enableMouseTracking: false,
                                color: 'rgba(0,0,0,0)',
                                borderColor: 'rgba(0,0,0,0)',
                                _isControl: true,
                            });
                        });

                        const options = {
                            chart: { type: 'column', spacing: [8,8,8,8], style: { fontFamily: 'ui-sans-serif, system-ui' } },
                            title: { text: null },
                            credits: { enabled: false },
                            legend: { enabled: false },
                            xAxis: { categories: this.labels, tickWidth: 0, lineColor: 'rgba(148,163,184,0.25)', labels: { style: { color: '#64748b', fontSize: '11px' } } },
                            yAxis: { min: 0, title: { text: null }, gridLineColor: 'rgba(148,163,184,0.15)', labels: { style: { color: '#64748b', fontSize: '11px' } } },
                            tooltip: {
                                shared: true,
                                formatter: function () {
                                    const points = (this.points || []).filter(p => (p.y || 0) > 0 && !p.series.options._isControl);
                                    if (!points.length) return false;
                                    const nf = (window.Highcharts && Highcharts.numberFormat) ? Highcharts.numberFormat : (v => v);
                                    const header = this.x + '\n';
                                    const rows = points.map(p => {
                                        const name = p.series && p.series.name ? p.series.name : '';
                                        const val = nf(p.y, 0, ',', ' ');
                                        return '\u25CF ' + name + ': ' + val;
                                    }).join('\n');
                                    const total = points.reduce((sum, p) => sum + (p.y || 0), 0);
                                    const totalStr = nf(total, 0, ',', ' ');
                                    return header + rows + '\nTotal: ' + totalStr;
                                }
                            },
                            plotOptions: {
                                column: { borderRadius: 4, pointPadding: 0.02, groupPadding: 0.04 },
                                series: {
                                    stacking: 'normal',
                                    point: {
                                        events: {
                                            click: (e) => {
                                                const x = e.point.x;
                                                this.selectedIndex = x;
                                                this.selectedTitle = this.labels[x] || '';
                                                this.showPie = true;
                                                this.$nextTick(() => this.renderPie());
                                            }
                                        }
                                    },
                                    events: {
                                        legendItemClick: function(){
                                            // Only intercept for control series
                                            if (!this.options._isControl) return true;
                                            const stack = this.options.stack;
                                            const chart = this.chart;
                                            const targets = chart.series.filter(s => s.options.stack === stack && !s.options._isControl);
                                            const anyVisible = targets.some(s => s.visible);
                                            targets.forEach(s => { anyVisible ? s.hide() : s.show(); });
                                            return false; // prevent default
                                        }
                                    }
                                }
                            },
                            series
                        };
                        this.ensureHighcharts(() => Highcharts.chart(this.$refs.column, options));
                    },
                    renderPie(){
                        const dep = this.deposits[this.selectedIndex] || {};
                        const raw = (dep.compartments || []).reduce((acc, c) => {
                            const key = c.product || '—';
                            const val = parseFloat(c.quantity || 0);
                            acc[key] = (acc[key] || 0) + (isNaN(val) ? 0 : val);
                            return acc;
                        }, {});
                        const data = Object.keys(raw).map(k => ({ name: k, y: raw[k] }))
                            .filter(p => p.y > 0)
                            .sort((a,b) => b.y - a.y);
                        const options = {
                            chart: { type: 'pie', spacing: [8,8,8,8], style: { fontFamily: 'ui-sans-serif, system-ui' } },
                            title: { text: this.selectedTitle || 'Répartition par produits' },
                            credits: { enabled: false },
                            tooltip: { pointFormat: '<b>{point.y:,.0f}</b>' },
                            accessibility: { point: { valueSuffix: '' } },
                            plotOptions: {
                                pie: {
                                    allowPointSelect: true,
                                    cursor: 'pointer',
                                    dataLabels: { enabled: true, format: '{point.name}: {point.y:,.0f}' }
                                }
                            },
                            series: [{ name: 'Quantité', colorByPoint: true, data }]
                        };
                        this.ensureHighcharts(() => Highcharts.chart(this.$refs.pie, options));
                    },
                    init(){ this.renderBars(); }
                }"
                class="w-full"
            >
                <div class="h-96" x-ref="column"></div>
                <template x-if="showPie">
                    <div class="mt-4 h-80">
                        <div class="mb-2 text-sm text-slate-600" x-text="'Répartition par produits — ' + selectedTitle"></div>
                        <div class="h-full" x-ref="pie"></div>
                    </div>
                </template>
            </div>
        </div>
        @if(collect($depositsForJs)->isEmpty())
            <div class="mt-4 text-sm text-gray-500">Aucun dépôt</div>
        @endif
    </x-ui.card>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-ui.card>
            <x-slot name="header">
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                    Produits les plus transportés
                </div>
            </x-slot>
            <ul class="divide-y divide-gray-100">
                @forelse($transportedProducts as $p)
                    <li class="flex items-center justify-between py-2">
                        <span class="text-sm">{{ $p['product'] }}</span>
                        <span class="text-sm font-medium">{{ number_format($p['quantity'], 0, ',', ' ') }}</span>
                    </li>
                @empty
                    <li class="py-2 text-sm text-gray-500">Aucune donnée</li>
                @endforelse
            </ul>
        </x-ui.card>

        <x-ui.card>
            <x-slot name="header">
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                    Top produits vendus
                </div>
            </x-slot>
            <ul class="divide-y divide-gray-100">
                @forelse($sellingProducts as $p)
                    <li class="flex items-center justify-between py-2">
                        <span class="text-sm">{{ $p['product'] }}</span>
                        <span class="text-sm font-medium">{{ number_format($p['revenue'], 0, ',', ' ') }}</span>
                    </li>
                @empty
                    <li class="py-2 text-sm text-gray-500">Aucune donnée</li>
                @endforelse
            </ul>
        </x-ui.card>

        <x-ui.card>
            <x-slot name="header">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                            Top 5 clients
                        </div>
                        <flux:text class="mt-1">Classement par chiffre d'affaires</flux:text>
                    </div>
                </div>
            </x-slot>

            @php $top = $customers['top']; @endphp
            @if($top)
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-yellow-300 to-amber-500 text-white shadow-sm">
                                <flux:icon name="trophy" class="size-4" />
                            </div>
                            <div>
                                <div class="text-xs text-emerald-700">Meilleur client</div>
                                <div class="text-sm font-semibold text-emerald-900">{{ $top['client'] }}</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-semibold text-emerald-900">{{ number_format($top['revenue'], 0, ',', ' ') }}</div>
                            <div class="text-[11px] text-emerald-700">{{ $top['orders'] ?? 0 }} ventes · {{ number_format($top['quantity'] ?? 0, 0, ',', ' ') }} qté</div>
                        </div>
                    </div>
                </div>
            @endif

            @php
                $list = collect($customers['top5'] ?? []);
            @endphp
            <ul class="divide-y divide-gray-100">
                @forelse($list as $i => $c)
                    @php
                        $rank = $i + 1;
                        $name = (string)($c['client'] ?? '—');
                        $initials = collect(preg_split('/\s+/', trim($name)))->filter()->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('');
                        $revenue = (float)($c['revenue'] ?? 0);
                        $orders = (int)($c['orders'] ?? 0);
                        $qty = (float)($c['quantity'] ?? 0);
                        $pct = max(0, min(100, (float)($c['pct_of_top'] ?? 0)));
                        $medalBg = $rank === 1 ? 'from-yellow-300 to-amber-500' : ($rank === 2 ? 'from-zinc-200 to-zinc-400' : ($rank === 3 ? 'from-amber-600 to-orange-500' : 'from-sky-100 to-sky-200'));
                        $medalText = $rank <= 3 ? 'text-white' : 'text-slate-600';
                    @endphp
                    <li class="py-3">
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br {{ $medalBg }} {{ $medalText }} text-[11px] font-bold shadow">
                                    {{ $rank }}
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <div class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold text-slate-600">
                                            {{ $initials }}
                                        </div>
                                        <div class="truncate text-sm font-medium text-slate-800" title="{{ $name }}">{{ $name }}</div>
                                    </div>
                                    <div class="ml-3 shrink-0 text-sm font-semibold text-slate-800">{{ number_format($revenue, 0, ',', ' ') }}</div>
                                </div>
                                <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500">
                                    <div>{{ $orders }} ventes · {{ number_format($qty, 0, ',', ' ') }} qté</div>
                                    <div>{{ round($pct, 0) }}% du meilleur</div>
                                </div>
                                <div class="mt-1 h-1.5 w-full rounded bg-slate-100">
                                    <div class="h-1.5 rounded bg-slate-500" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-gray-500">Aucune donnée</li>
                @endforelse
            </ul>
        </x-ui.card>
    </div>
</div>
