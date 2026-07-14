@section('secondary-menu')
    @include('components.layouts.app.menu.administration')
@endsection
<div class="flex items-start max-md:flex-col">
    <div class="flex-1 self-stretch max-md:pt-6">
        <flux:heading>{{ $heading ?? '' }}</flux:heading>
        <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

        <div class="w-full max-w-2xl">
            {{ $slot }}
        </div>
    </div>
</div>
