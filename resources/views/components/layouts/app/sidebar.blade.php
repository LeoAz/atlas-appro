@props(['secondaryOpen' => true])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50/70">
    <head>
        @include('partials.head')
    </head>
    <body class="h-full">

    <div class="bg-slate-50/70">

        <div x-data="{ open: false, secondaryOpen: {{ $secondaryOpen ? 'true' : 'false' }} }" @keydown.window.escape="open = false">

            <div x-show="open" class="relative z-50 lg:hidden" x-description="Off-canvas menu for mobile, show/hide based on off-canvas menu state." x-ref="dialog" aria-modal="true">

                <div x-show="open" x-transition:enter="transition-opacity ease-linear duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/80" x-description="Off-canvas menu backdrop, show/hide based on off-canvas menu state." aria-hidden="true"></div>


                <div class="fixed inset-0 flex">

                    <div x-show="open" x-transition:enter="transition ease-in-out duration-300 transform" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in-out duration-300 transform" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full" x-description="Off-canvas menu, show/hide based on off-canvas menu state." class="relative mr-16 flex w-full max-w-xs flex-1" @click.away="open = false">

                        <div x-show="open" x-transition:enter="ease-in-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in-out duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" x-description="Close button, show/hide based on off-canvas menu state." class="absolute top-0 left-full flex w-16 justify-center pt-5">
                            <button type="button" class="-m-2.5 p-2.5" @click="open = false">
                                <span class="sr-only">Close sidebar</span>
                                <svg class="size-6 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true" data-slot="icon">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>

                        @include('components.layouts.app.partials.mobile-menu')
                    </div>

                </div>
            </div>
            <!-- Static sidebar for desktop -->
            <!-- Desktop sidebar ------------------------------------------------------->
            @include('components.layouts.app.partials.sidebar')

            <div class="sticky top-0 z-40 flex items-center gap-x-6 bg-gray-100 px-4 py-4 shadow-xs sm:px-6 lg:hidden">
                <button type="button" class="-m-2.5 p-2.5 text-amber-600-400 lg:hidden" @click="open = true">
                    <span class="sr-only">Open sidebar</span>
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true" data-slot="icon">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"></path>
                    </svg>
                </button>
                <div class="flex-1 text-sm/6 font-semibold text-gray-600">Dashboard</div>
                <a href="#">
                    <span class="sr-only">Your profile</span>
                    <img class="size-8 rounded-full bg-gray-500" src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-1.2.1&amp;ixid=eyJhcHBfaWQiOjEyMDd9&amp;auto=format&amp;fit=facearea&amp;facepad=2&amp;w=256&amp;h=256&amp;q=80" alt="">
                </a>
            </div>
            <!-- NAVBAR FIXE -->
            <nav class="fixed inset-x-0 top-0 z-50 border-b border-gray-200 bg-slate-800">
                <div class="flex h-16 max-w-9xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <!-- Logo + Mobile menu button à gauche -->
                    <div class="flex items-center gap-3">
                        <!-- Mobile menu button (mobile only) -->
                        <button type="button" class="-m-2.5 p-2.5 text-white lg:hidden" @click="open = true" aria-label="Ouvrir le menu">
                            <span class="sr-only">Ouvrir le menu</span>
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true" data-slot="icon">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"></path>
                            </svg>
                        </button>
                        <img class="h-8 w-auto lg:hidden"
                             src="{{ asset('img/logo-blanc.png') }}"
                             alt="Approfuel">
                        <img class="hidden h-10 w-auto lg:block"
                             src="{{ asset('img/logo-blanc.png') }}"
                             alt="Approfuel">
                    </div>

                    <!-- Barre de recherche / Command Palette au centre -->
                    <div class="hidden md:flex flex-1 items-center justify-center px-4">
                        <div class="w-full max-w-xl">
                            <flux:modal.trigger name="command-palette" shortcut="cmd.k">
                                <button type="button" class="w-full group flex items-center gap-3 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-left text-sm text-white shadow-xs hover:bg-white/10 focus:outline-hidden">
                                    <flux:icon.magnifying-glass class="size-4 text-white/70" kbd="⌘K"/>
                                    <span class="flex-1 text-white/80">Rechercher...</span>
                                    <span class="hidden sm:inline-flex items-center gap-1 rounded-md bg-white/10 px-1.5 py-0.5 text-[10px] font-medium text-white/70">
                                        <kbd class="font-sans">⌘</kbd> K
                                    </span>
                                </button>
                            </flux:modal.trigger>
                        </div>
                    </div>

                    <!-- Menu utilisateur à droite -->
                    <flux:dropdown align="end">
                       <button class="flex items-center justify-center">
                            <flux:avatar
                                initials="{{ auth()->user()->name ? Str::limit(Str::upper(auth()->user()->name), 2, '') : 'ME' }}"
                                alt="{{ auth()->user()->name ?? 'Account' }}"
                                class="size-8"
                            />
                           <flux:heading @class('ml-3 text-white')>{{ auth()->user()->name }}</flux:heading>
                        </button>

                        <flux:navmenu class="max-w-[16rem]">
                            <div class="px-2 py-1.5">
                                <flux:text class="text-black font-mono uppercase text-green-700">Connecté</flux:text>
                                <flux:heading class="mt-1! text-gray-500 truncate">{{ auth()->user()->email }}</flux:heading>
                            </div>
                            <flux:navmenu.separator />
                            <div class="px-2 py-1.5 font-mono uppercase">
                                <flux:text size="sm" class="pl-7">Menu</flux:text>
                            </div>
                            <flux:navmenu.item
                                href="{{ route('settings.profile') }}"
                                icon="user" class="text-zinc-800 ">Profil utilisateur</flux:navmenu.item>
                            <flux:navmenu.separator />
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <flux:navmenu.item
                                    as="button"
                                    type="submit"
                                    icon="arrow-right-start-on-rectangle"
                                    class="w-full text-left text-zinc-800 dark:text-white">
                                    Se déconnecter
                                </flux:navmenu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </nav>

            <div class="lg:pt-16">
                <main class="lg:pl-16">
                    <div :class="secondaryOpen ? 'xl:pl-72' : 'xl:pl-14'">
                        <div class="max-w-7xl mx-auto px-7 my-5">
                            <div class="mb-3 flex items-center gap-2 text-sm text-gray-700 font-bold font-mono uppercase">
                                <flux:button
                                    square
                                    size="sm"
                                    class="text-gray-700"
                                    x-on:click="secondaryOpen = !secondaryOpen"
                                    x-bind:aria-expanded="secondaryOpen.toString()"
                                    aria-controls="secondary-menu-aside"
                                    aria-label="Afficher/masquer le menu secondaire"
                                >
                                    <span class="sr-only" x-text="secondaryOpen ? 'Masquer le menu secondaire' : 'Afficher le menu secondaire'"></span>
                                    <flux:icon.chevron-right x-show="secondaryOpen" class="size-4" />
                                    <flux:icon.chevron-left x-show="!secondaryOpen" x-cloak class="size-4" />
                                </flux:button>
                                <flux:separator  class="mx-3" />
                                <span>NAVIGATION</span>
                            </div>
                            @yield('breadcrumbs')
                        </div>

                        <div class="mt-10 rounded-2xl max-w-7xl mx-auto px-7 min-h-screen">
                            {{ $slot }}
                        </div>

                        {{-- Footer --}}
                        @hasSection('footer')
                            @yield('footer')
                        @else
                            @include('components.layouts.app.partials.footer')
                        @endif

                    </div>
                </main>
                <aside id="secondary-menu-aside"
                       class="fixed inset-y-0 left-14 hidden w-72 overflow-y-auto px-4 pb-6 sm:px-6 lg:px-6 xl:block pt-20 border-r-1 border-slate-800/15"
                       x-show="secondaryOpen"
                       x-transition:enter="transition ease-in-out duration-200"
                       x-transition:enter-start="-translate-x-4 opacity-0"
                       x-transition:enter-end="translate-x-0 opacity-100"
                       x-transition:leave="transition ease-in-out duration-200"
                       x-transition:leave-start="translate-x-0 opacity-100"
                       x-transition:leave-end="-translate-x-4 opacity-0"
                       x-cloak>
                    @yield('secondary-menu')
                </aside>

            </div>
        </div>

    </div>

        <!-- Command Palette Modal -->
        <flux:modal name="command-palette" variant="bare" focusable class="w-full max-w-[30rem] my-[12vh] max-h-screen overflow-y-hidden">
            <flux:command class="border-none shadow-lg inline-flex flex-col max-h-[76vh]">
                <flux:command.input placeholder="Rechercher une action..." closable />
                <flux:command.items>
                    <ui-close>
                        <flux:command.item icon="chart-column-big" kbd="G">
                            <span x-on:click="window.location='{{ route('dashboard') }}'" wire:navigate>Accéder au tableau de bord</span>
                        </flux:command.item>
                    </ui-close>

                    <ui-close>
                        <flux:command.item icon="truck" kbd="V">
                            <span x-on:click="window.location='{{ route('exploitation.vehicles') }}'">Accéder aux véhicules</span>
                        </flux:command.item>
                    </ui-close>

                    <ui-close>
                        <flux:command.item icon="bars-3" kbd="P">
                            <span x-on:click="window.location='{{ route('exploitation.products') }}'">Accéder aux produits</span>
                        </flux:command.item>
                    </ui-close>

                    <ui-close>
                        <flux:command.item icon="bus-front" kbd="L">
                            <span x-on:click="window.location='{{ route('appro.loadings') }}'">Créer un chargement</span>
                        </flux:command.item>
                    </ui-close>

                    <ui-close>
                        <flux:command.item icon="hard-hat" kbd="D">
                            <span x-on:click="window.location='{{ route('operation.deposits') }}'">Accéder à la liste des dépôts</span>
                        </flux:command.item>
                    </ui-close>

                    <ui-close>
                        <flux:command.item icon="folder-key" kbd="A">
                            <span x-on:click="window.location='{{ route('appro.purchases') }}'">Accéder aux achats</span>
                        </flux:command.item>
                    </ui-close>
                </flux:command.items>
            </flux:command>
        </flux:modal>

        @fluxScripts
        @persist('toast')
            <flux:toast />
        @endpersist
    @stack('scripts')
    </body>
</html>
