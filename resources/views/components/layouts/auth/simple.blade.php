<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
    <div class="flex min-h-screen">
        <div class="flex-1 flex justify-center items-center">
            <div class="w-96 max-w-96 space-y-6">
                <div class="flex justify-center opacity-80">
                    <a href="/" class="group flex items-center gap-3">
                        <div>
                            <img class="h-22 w-auto" src="{{ asset('img/logo-color.png') }}" alt="Approfuel">
                        </div>
                    </a>
                </div>
                <x-ui.card class="h-full">
                    <x-slot name="header">
                        <div>
                            <flux:heading class="text-gray-800" size="xl">Bienvenue !</flux:heading>
                        </div>
                    </x-slot>
                    <div>
                        {{ $slot }}
                    </div>

                </x-ui.card>
            </div>
        </div>

        <div class="flex-1 p-4 max-lg:hidden">
                <div class="relative rounded-lg h-full w-full  flex flex-col items-start justify-end p-16 shadow" style="background-image: url('../img/login3.jpg'); background-size: cover">
                </div>
        </div>
    </div>
        @fluxScripts
    </body>
</html>
