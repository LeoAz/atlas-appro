@props(['title' => null, 'secondaryOpen' => true])
<x-layouts.app.sidebar :title="$title ?? null" :secondary-open="$secondaryOpen">
        {{ $slot }}
</x-layouts.app.sidebar>
