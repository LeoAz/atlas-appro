@php
    $currentRoute = Route::currentRouteName();

    $links = [
        [
            'label' => 'Tableau de bord',
            'icon' => 'chart-column-big',
            'route' => 'dashboard',
            'active' => $currentRoute === 'dashboard',
            'children' => [],
        ],
        [
            'label' => 'Administration',
            'icon' => 'building',
            'route' => 'administration.organisation',
            'active' => str_starts_with($currentRoute, 'administration.'),
            'children' => [
                [
                    'label' => 'Organisation',
                    'route' => 'administration.organisation',
                    'active' => $currentRoute === 'administration.organisation',
                ],
                // Add more admin submenu items here if needed
            ],
        ],
        [
            'label' => 'Exploitation',
            'icon' => 'columns-3-cog',
            'route' => 'exploitation.vehicles',
            'active' => str_starts_with($currentRoute, 'exploitation.'),
            'children' => [
                [
                    'label' => 'Véhicules',
                    'route' => 'exploitation.vehicles',
                    'active' => $currentRoute === 'exploitation.vehicles',
                ],
            ],
        ],
        [
            'label' => 'Dépôts / Chargements / Achat',
            'icon' => 'wallet-cards',
            'route' => 'operation.deposits',
            'active' => str_starts_with($currentRoute, 'operation.') || str_starts_with($currentRoute, 'appro.'),
            'children' => [
                [
                    'label' => 'Dépôts',
                    'route' => 'operation.deposits',
                    'active' => $currentRoute === 'operation.deposits',
                ],
                [
                    'label' => 'Chargements',
                    'route' => 'appro.loadings',
                    'active' => $currentRoute === 'appro.loadings',
                ],
            ],
        ],
        [
            'label' => 'Vente de carburant',
            'icon' => 'file-text',
            'route' => 'sale.deposit-sales',
            'active' => str_starts_with($currentRoute, 'sale.'),
            'children' => [
                [
                    'label' => 'Ventes dépôt',
                    'route' => 'sale.deposit-sales',
                    'active' => $currentRoute === 'sale.deposit-sales',
                ],
            ],
        ],
    ];
@endphp

<div class="flex grow flex-col gap-y-5 overflow-y-auto bg-gray-900 px-6 pb-2 ring-1 ring-white/10">
    <div class="flex h-16 shrink-0 items-center">
        <img class="h-8 w-auto" src="{{ asset('img/logo-blanc.png') }}" alt="Approfuel">
    </div>
    <nav class="flex flex-1 flex-col">
        <ul role="list" class="-mx-2 flex-1 space-y-1">
            @foreach ($links as $link)
                <li x-data="{ open: {{ $link['active'] ? 'true' : 'false' }} }">
                    @if (!empty($link['children']))
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                class="w-full group flex items-center justify-between gap-x-3 rounded-md p-2 text-sm font-semibold"
                                :class="open ? 'bg-gray-800 text-white' : '{{ $link['active'] ? 'bg-gray-800 text-white' : 'text-gray-300 hover:text-white hover:bg-gray-800' }}'">
                            <span class="flex items-center gap-x-3">
                                <flux:icon :name="$link['icon']" class="size-6 shrink-0" />
                                <span>{{ $link['label'] }}</span>
                            </span>
                            <span class="ml-auto flex items-center">
                                <flux:icon.chevron-down x-show="open" class="size-5 text-gray-400 group-hover:text-white" />
                                <flux:icon.chevron-right x-show="!open" x-cloak class="size-5 text-gray-400 group-hover:text-white" />
                            </span>
                        </button>
                        <ul x-show="open" x-transition.opacity x-transition:enter.duration.150ms x-transition:leave.duration.100ms class="mt-1 ml-9 space-y-1" x-cloak>
                            @foreach ($link['children'] as $child)
                                <li>
                                    <a href="{{ route($child['route']) }}"
                                       @class([
                                           'group flex gap-x-2 rounded-md p-2 text-sm',
                                           'bg-gray-800 text-white' => $child['active'],
                                           'text-gray-300 hover:text-white hover:bg-gray-800' => !$child['active'],
                                       ])
                                       wire:navigate>
                                        <span class="inline-block w-1.5 h-1.5 mt-1 rounded-full {{ $child['active'] ? 'bg-white' : 'bg-gray-500 group-hover:bg-white' }}"></span>
                                        <span>{{ $child['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <a href="{{ $link['route'] !== '#' ? route($link['route']) : '#' }}"
                           @class([
                               'group flex gap-x-3 rounded-md p-2 text-sm font-semibold',
                               'bg-gray-800 text-white' => $link['active'],
                               'text-gray-300 hover:text-white hover:bg-gray-800' => !$link['active'],
                           ])
                           wire:navigate>
                            <flux:icon :name="$link['icon']" class="size-6 shrink-0" />
                            <span>{{ $link['label'] }}</span>
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
</div>
