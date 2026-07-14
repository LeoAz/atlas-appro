<nav class="flex flex-1 flex-col">
    <ul class="flex flex-1 flex-col gap-y-5">
        <li>
            <div class="text-sm font-semibold text-gray-600 font-mono uppercase">Menu</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="{{ route('operation.deposits') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->is('operation/deposit*'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('operation/deposit')
                        ])
                        wire:navigate
                    >
                        <flux:icon.hard-hat class="size-5 shrink-0"/>
                        Dépôts
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.loadings') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->is('appro/loadings*'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/loadings*')
                        ]) wire:navigate>
                        <flux:icon.bus-front class="size-5 shrink-0" />
                        Chargements
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.orders') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->is('appro/orders*'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/orders*')
                        ]) wire:navigate>
                        <flux:icon.document-text class="size-5 shrink-0" />
                        Bons de commande
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.purchases') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->is('appro/purchases*'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/purchases*')
                        ]) wire:navigate>
                        <flux:icon.folder-key class="size-5 shrink-0" />
                        Achats
                    </a>
                </li>
            </ul>
        </li>

        <li>
            <div class="text-sm font-semibold text-gray-600 font-mono uppercase">Opérations</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="{{ route('operation.inventories') }}"
                       @class([
                           'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                           'bg-slate-700 text-white' => request()->is('operation/inventories'),
                           'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('operation/inventories')
                       ]) wire:navigate>
                        <flux:icon.folder-code class="size-5 shrink-0" />
                        Inventaire
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.storages') }}"
                       @class([
                           'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                           'bg-slate-700 text-white' => request()->is('appro/storages'),
                           'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/storages')
                       ]) wire:navigate >
                        <flux:icon.layers class="size-5 shrink-0" />
                        Chargements stockés
                    </a>
                </li>
            </ul>
        </li>

        <li>
            <div class="text-sm font-semibold text-gray-600 font-mono uppercase">Rapports</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="{{ route('appro.purchase-reports') }}"
                       @class([
                           'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                           'bg-slate-700 text-white' => request()->is('appro/purchase-reports*'),
                           'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/purchase-reports*')
                       ]) wire:navigate>
                        <flux:icon.chart-bar class="size-5 shrink-0" />
                        Rapport achats
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.storage-reports') }}"
                       @class([
                           'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                           'bg-slate-700 text-white' => request()->is('appro/storage-reports*'),
                           'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/storage-reports*')
                       ]) wire:navigate>
                        <flux:icon.layers-2 class="size-5 shrink-0" />
                        Rapport dépôts
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.loading-reports') }}"
                       @class([
                           'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                           'bg-slate-700 text-white' => request()->is('appro/loading-reports*'),
                           'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/loading-reports*')
                       ]) wire:navigate>
                        <flux:icon.bus-front class="size-5 shrink-0" />
                        Rapport chargements (véhicules)
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.loading-margin-reports') }}"
                       @class([
                           'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                           'bg-slate-700 text-white' => request()->is('appro/loading-margin-reports*'),
                           'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/loading-margin-reports*')
                       ]) wire:navigate>
                        <flux:icon.chart-bar-square class="size-5 shrink-0" />
                        Rapport marges par chargement
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.reports.stock-global') }}"
                       @class([
                           'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                           'bg-slate-700 text-white' => request()->is('appro/stock-reports-global*'),
                           'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/stock-reports-global*')
                       ]) wire:navigate>
                        <flux:icon.chart-pie class="size-5 shrink-0" />
                        Rapport stock global
                    </a>
                </li>
            </ul>
        </li>

        <li>
            <div class="text-sm font-semibold text-gray-600 font-mono uppercase">Bordereaux</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="{{ route('appro.purchase-vouchers') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->is('appro/purchase-vouchers'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/purchase-vouchers')
                        ]) wire:navigate>
                        <flux:icon.file-chart-column class="size-5 shrink-0" />
                        Bon d'achat
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.removals') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->is('appro/removals'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/removals')
                        ]) wire:navigate>
                        <flux:icon.file-check-2 class="size-5 shrink-0" />
                        Bon de chargement
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.removal-vouchers') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->is('appro/removal-vouchers'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/removal-vouchers')
                        ]) wire:navigate>
                        <flux:icon.file-text class="size-5 shrink-0" />
                        Bon d'enlèvement
                    </a>
                </li>
                <li>
                    <a href="{{ route('appro.storage-vouchers') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->is('appro/voucher-storages'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->is('appro/voucher-storages')
                        ]) wire:navigate>
                        <flux:icon.file-check-2 class="size-5 shrink-0" />
                        Bon de stockage
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</nav>
