@props(['title', 'description', 'icon' => 'plus'])

<x-ui.card class="items-center">
    <div class="text-center py-12">
        <flux:icon :name="$icon" class="mx-auto h-12 w-12 text-zinc-400" />
        <div class="mt-6">
            <h3 class="mt-2 text-sm font-extrabold text-zinc-900 font-mono uppercase">{{ $title }}</h3>
            <p class="mt-2 text-sm text-zinc-500">{{ $description }}</p>
            <div class="mt-5">
                {{ $slot }}
            </div>
        </div>
    </div>
</x-ui.card>


