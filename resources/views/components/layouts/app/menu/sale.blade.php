<nav class="flex flex-1 flex-col">
    <ul class="flex flex-1 flex-col gap-y-5">
        <li>
            <div class="text-sm font-semibold text-gray-600 font-mono uppercase">Menu</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="{{ route('sale.deposit-sales') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('sale.deposit-sales'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('sale.deposit-sales')
                        ]) wire:navigate>
                        <flux:icon.home class="size-5 shrink-0" />
                        Vente sur dépot
                    </a>
                </li>
                <li>
                    <a href="{{ route('sale.loading-sales') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('sale.loading-sales'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('sale.loading-sales')
                        ]) wire:navigate>
                        <flux:icon.users class="size-5 shrink-0" />
                        Vente sur chargement
                    </a>
                </li>
                <li>
                    <a href="{{ route('sale.proformas') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('sale.proformas'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('sale.proformas')
                        ]) wire:navigate>
                        <flux:icon.document-text class="size-5 shrink-0" />
                        Factures proforma
                    </a>
                </li>
                <li>
                    <a href="{{ route('sale.payments') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('sale.payments'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('sale.payments')
                        ]) wire:navigate>
                        <flux:icon.banknotes class="size-5 shrink-0" />
                        Règlements clients
                    </a>
                </li>
                <li>
                    <a href="{{ route('sale.payments-report') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('sale.payments-report'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('sale.payments-report')
                        ]) wire:navigate>
                        <flux:icon.document-chart-bar class="size-5 shrink-0" />
                        Rapport des règlements
                    </a>
                </li>
                <li>
                    <a href="{{ route('sale.client-statement-report') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('sale.client-statement-report'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('sale.client-statement-report')
                        ]) wire:navigate>
                        <flux:icon.document-check class="size-5 shrink-0" />
                        Situation Client
                    </a>
                </li>
                <li>
                    <a href="{{ route('sale.turnover-reports') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('sale.turnover-reports'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('sale.turnover-reports')
                        ]) wire:navigate>
                        <flux:icon.chart-bar class="size-5 shrink-0" />
                        Rapport chiffre d'affaires
                    </a>
                </li>
                <li>
                    <a href="{{ route('exploitation.clients') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('exploitation.clients'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('exploitation.clients')
                        ]) wire:navigate>
                        <flux:icon.users class="size-5 shrink-0" />
                        Gestion des clients
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</nav>
