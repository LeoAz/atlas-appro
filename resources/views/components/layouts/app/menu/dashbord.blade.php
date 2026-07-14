<nav class="flex flex-1 flex-col">
    <ul class="flex flex-1 flex-col gap-y-7">
        <li>
            <div class="text-sm font-semibold text-gray-600 font-mono uppercase">Menu</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="#"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-red-500 text-white' => false,  // changez à true pour "current"
                            'text-gray-500 hover:bg-gray-50 hover:text-red-500' => true
                        ])>
                        <flux:icon.users class="size-6 shrink-0" />
                        Approvionnement
                    </a>
                </li>
                <li>
                    <a href="#"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-red-500 text-white' => false,
                            'text-gray-500 hover:bg-gray-50 hover:text-red-500' => true
                        ])>
                        <flux:icon.cog-6-tooth class="size-6 shrink-0" />
                        Vente
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</nav>
