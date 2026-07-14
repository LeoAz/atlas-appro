<nav class="flex flex-1 flex-col">
    <ul class="flex flex-1 flex-col gap-y-5">
        <li>
            <div class="text-sm font-semibold text-gray-800 font-mono uppercase">Menu</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="{{ route('administration.organisation') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('administration.organisation*'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('administration.organisation*')
                        ]) wire:navigate>
                        <flux:icon.home class="size-5 shrink-0" />
                        Organisation
                    </a>
                </li>
            </ul>
        </li>

        <li>
            <div class="text-sm font-semibold text-gray-800 font-mono uppercase">Utilisateurs & rôles</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="{{ route('administration.users') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('administration.users*'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('administration.users*')
                        ]) wire:navigate>
                        <flux:icon.users class="size-5 shrink-0" />
                        Utilisateurs
                    </a>
                </li>
                <li>
                    <a href="{{ route('administration.roles') }}"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-slate-700 text-white' => request()->routeIs('administration.roles*'),
                            'text-gray-500 hover:bg-gray-50 hover:text-slate-700' => !request()->routeIs('administration.roles*')
                        ]) wire:navigate>
                        <flux:icon.cog-6-tooth class="size-5 shrink-0" />
                        Rôles
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</nav>
