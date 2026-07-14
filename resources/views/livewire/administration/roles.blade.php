<?php

use App\Livewire\Forms\Administration\RoleForm;
use App\Models\Administration\Role;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    public RoleForm $form;

    public ?Role $editing = null;
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public bool $showBulkDeleteModal = false;
    public int $deletingId = 0;

    public string $search = '';
    public string $sortField = 'name';
    public string $sortDirection = 'asc';
    public array $selected = [];
    public bool $selectAll = false;

    public function mount(): void
    {
        $this->form->setRole(null);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    private function filteredQuery()
    {
        return Role::query()
            ->when($this->search, fn($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('guard_name', 'like', "%{$this->search}%")
            );
    }

    public function updatedSelected(): void
    {
        $count = $this->filteredQuery()->count();
        $this->selectAll = count($this->selected) === $count;
    }

    public function updatedSelectAll(bool $value): void
    {
        $ids = $this->filteredQuery()->pluck('id')->toArray();
        $this->selected = $value ? $ids : [];
    }

    public function getSelectedCountProperty(): int
    {
        return count($this->selected);
    }

    public function sortBy(string $field): void
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    public function openModal(?int $id = null): void
    {
        $this->editing = $id ? Role::find($id) : null;
        $this->form->setRole($this->editing);
        $this->showModal = true;
    }

    public function save(): void
    {
        if ($this->editing) {
            $this->form->update();
            Flux::toast('Rôle mis à jour', variant: 'success');
        } else {
            $this->form->store();
            Flux::toast('Rôle créé', variant: 'success');
        }

        $this->reset(['showModal', 'selected', 'selectAll']);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        Role::find($this->deletingId)?->delete();
        Flux::toast('Rôle supprimé', variant: 'success');
        $this->reset(['showDeleteModal', 'selected', 'selectAll']);
    }

    public function confirmBulkDelete(): void
    {
        $this->showBulkDeleteModal = true;
    }

    public function bulkDelete(): void
    {
        Role::whereIn('id', $this->selected)->delete();
        Flux::toast(
            heading: 'Rôles supprimés',
            text: count($this->selected) . ' élément(s) supprimé(s).',
            variant: 'success',
        );
        $this->reset(['selected', 'selectAll']);
        $this->dispatch('close-modal', 'bulk-delete');
    }

    public function with(): array
    {
        $roles = $this->filteredQuery()
            ->orderBy($this->sortField, $this->sortDirection)
            ->simplePaginate(10);

        return [
            'roles' => $roles,
        ];
    }
}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.administration')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Administration', 'url' => '/'],
            ['label' => 'Liste des rôles', 'url' => ''],
        ]"/>
    @endsection

    <x-ui.card>
        <x-slot name="header">
            <div>
                <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                    Liste des rôles
                </div>
                <p class="text-sm text-zinc-500">Gérez les rôles de votre application</p>
            </div>
            <flux:button wire:click="openModal()" icon="plus" variant="primary">
                Nouveau rôle
            </flux:button>
        </x-slot>

        {{-- Callout sélection --}}
        @if(count($selected))
            <flux:callout icon="exclamation-triangle" variant="danger" inline class="mb-5">
                <flux:callout.heading>
                    <b>{{ count($selected) }}</b> rôle(s) sélectionné(s)
                </flux:callout.heading>
                <x-slot name="actions">
                    <flux:button
                        wire:click="confirmBulkDelete"
                        variant="danger"
                        icon="trash">
                        Supprimer ({{ $this->selectedCount }})
                    </flux:button>
                </x-slot>
            </flux:callout>
        @endif

        {{-- Barre de filtres --}}
        <div class="flex items-center space-x-4 mb-4">
            <flux:input
                wire:model.live.debounce.300ms="search"
                placeholder="Rechercher..."
                icon="magnifying-glass"
                class="max-w-xs"
            />
        </div>

        {{-- Table --}}
        <flux:table :paginate="$roles">
            <flux:table.columns>
                <flux:table.column>
                    <flux:checkbox wire:model.live="selectAll" />
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortField === 'name'" :direction="$sortDirection" wire:click="sortBy('name')">
                    NOM
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortField === 'guard_name'" :direction="$sortDirection" wire:click="sortBy('guard_name')">
                    GUARD
                </flux:table.column>
                <flux:table.column>Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach($roles as $role)
                    <flux:table.row :key="$role->id">
                        <flux:table.cell>
                            <flux:checkbox wire:model.live="selected" value="{{ $role->id }}" />
                        </flux:table.cell>
                        <flux:table.cell class="font-mono uppercase">{{ $role->name }}</flux:table.cell>
                        <flux:table.cell class="font-mono uppercase">{{ $role->guard_name }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex space-x-1">
                                <flux:button
                                    wire:click="openModal({{ $role->id }})"
                                    size="sm"
                                    icon="pencil"
                                    tooltip="Modifier"
                                />
                                <flux:button
                                    wire:click="confirmDelete({{ $role->id }})"
                                    variant="danger"
                                    size="sm"
                                    icon="trash"
                                    tooltip="Supprimer"
                                />
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </x-ui.card>

    {{-- Modal unique --}}
    <flux:modal wire:model="showModal" class="w-full">
        <form wire:submit="save" class="space-y-6">
            <div class="mt-2 mb-10">
                <flux:heading size="lg">
                    {{ $editing ? 'Modifier le rôle' : 'Créer un rôle' }}
                </flux:heading>
                <flux:separator class="my-3"/>
            </div>

            <flux:input wire:model="form.name" label="Nom *" required />
            <flux:input wire:model="form.guard_name" label="Guard *" required />

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showModal', false)" variant="ghost" @class('pl-4')>Annuler</flux:button>
                <flux:button type="submit" variant="primary" @class('pl-4')>Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Confirmation suppression simple --}}
    <flux:modal wire:model="showDeleteModal">
        <div class="space-y-4">
            <h3 class="text-lg font-semibold">Confirmer la suppression</h3>
            <p>Êtes-vous sûr ? Cette action est irréversible.</p>
            <div class="flex justify-end space-x-2">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost" @class('pl-4')>Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger" @class('pl-4')>Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal suppression groupée --}}
    <flux:modal wire:model="showBulkDeleteModal">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer {{ count($selected) }} rôle(s)</flux:heading>
            <p>Êtes-vous sûr ? Cette action est irréversible.</p>
            <div class="flex justify-end space-x-2">
                <flux:button wire:click="$set('showBulkDeleteModal', false)" variant="ghost" @class('pl-4')>Annuler</flux:button>
                <flux:button wire:click="bulkDelete" variant="danger" @class('pl-4')>Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
