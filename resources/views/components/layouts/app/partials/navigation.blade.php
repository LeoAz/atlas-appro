<nav class="mt-8 flex flex-col items-center space-y-3">
    @php
        $currentRoute = Route::currentRouteName();

        $links = [
            [
                'label' => 'Tableau de bord',
                'icon' => 'chart-column-big',
                'route' => 'dashboard',
                'active' => $currentRoute === 'dashboard'
            ],
            [
                'label' => 'Administration',
                'icon' => 'building',
                'route' => 'administration.organisation',
                'active' => str_starts_with($currentRoute, 'administration.')
            ],
            [
                'label' => 'Exploitation',
                'icon' => 'columns-3-cog',
                'route' => 'exploitation.vehicles',
                'active' => str_starts_with($currentRoute, 'exploitation.')
            ],
            [
                'label' => 'Dépôts / Chargements / Achat',
                'icon' => 'wallet-cards',
                'route' => 'operation.deposits',
                'active' => str_starts_with($currentRoute, 'operation.') || str_starts_with($currentRoute, 'appro.')
            ],
            [
                'label' => 'Vente de carburant',
                'icon' => 'file-text',
                'route' => 'sale.deposit-sales',
                'active' => str_starts_with($currentRoute, 'sale.')
            ],
        ];
    @endphp

    @foreach ($links as $link)
        <flux:tooltip content="{{ $link['label'] }}" position="right" class="max-w-sm">
            <a href="{{ $link['route'] !== '#' ? route($link['route']) : '#' }}"
                @class([
                    'flex items-center justify-center rounded-md p-2',
                    'bg-slate-700 text-white' => $link['active'],
                    'text-gray-400 hover:bg-gray-100 hover:text-slate-700' => !$link['active'],
                ]) wire:navigate>
                <flux:icon :name="$link['icon']" class="size-5 shrink-0" />
                <span class="sr-only">{{ $link['label'] }}</span>
            </a>
        </flux:tooltip>
    @endforeach
</nav>
