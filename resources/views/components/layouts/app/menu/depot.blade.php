<nav class="flex flex-1 flex-col">
    <ul class="flex flex-1 flex-col gap-y-5">
        <li>
            <div class="text-sm font-semibold text-gray-600 font-mono uppercase">Menu</div>
        </li>

        <li>
            <ul role="list" class="-mx-2 space-y-1">
                <li>
                    <a href="#"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-amber-600 text-white' => true,   // current
                            'text-gray-500 hover:bg-gray-50 hover:text-amber-600' => false
                        ])>
                        <flux:icon.hard-hat class="size-5 shrink-0" />
                        Dépôts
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
                    <a href="#"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-amber-600 text-white' => false,  // changez à true pour "current"
                            'text-gray-500 hover:bg-gray-50 hover:text-amber-600' => true
                        ])>
                        <flux:icon.folder-code class="size-5 shrink-0" />
                        Inventaire
                    </a>
                </li>
                <li>
                    <a href="#"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-amber-600 text-white' => false,
                            'text-gray-500 hover:bg-gray-50 hover:text-amber-600' => true
                        ])>
                        <flux:icon.layers-2 class="size-5 shrink-0" />
                        Stockage
                    </a>
                </li>

                <li>
                    <a href="#"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-amber-600 text-white' => false,
                            'text-gray-500 hover:bg-gray-50 hover:text-amber-600' => true
                        ])>
                        <flux:icon.blocks class="size-5 shrink-0" />
                        Dépotages
                    </a>
                </li>
                <li>
                    <a href="#"
                        @class([
                            'group flex gap-x-3 rounded-md p-2 text-sm/6 font-semibold transition-colors',
                            'bg-amber-600 text-white' => false,
                            'text-gray-500 hover:bg-gray-50 hover:text-amber-600' => true
                        ])>
                        <flux:icon.file-box class="size-5 shrink-0" />
                        Bon de stockage
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</nav>
