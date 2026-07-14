<x-layouts.app :title="__('Dashboard')" :secondary-open="false">
    @section('secondary-menu')
        @include('components.layouts.app.menu.administration')
    @endsection

    @section('breadcrumbs')
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="#" separator="slash">Tableau de bord</flux:breadcrumbs.item>
        </flux:breadcrumbs>
    @endsection

    <livewire:dashboard />

</x-layouts.app>
