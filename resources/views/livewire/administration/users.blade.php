<?php

use App\Livewire\Forms\Administration\UserForm;
use App\Models\Administration\User;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Flux\Flux;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

new class extends Component {
    use WithPagination, WithFileUploads;

    public UserForm $form;

    public ?User $editing = null;
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public bool $showBulkDeleteModal = false;
    public int $deletingId = 0;

    // Password change modal state
    public bool $showPasswordModal = false;
    public int $passwordUserId = 0;
    public string $newPassword = '';
    public string $newPassword_confirmation = '';

    public string $search = '';
    public string $sortField = 'name';
    public string $sortDirection = 'asc';
    public array $selected = [];
    public bool $selectAll = false;
    public ?string $roleFilter = null;

    public function mount(): void
    {
        $this->form->setUser(null);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    private function filteredQuery()
    {
        return User::query()
            ->when($this->search, fn($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")
            )
            ->when($this->roleFilter, fn($q) => $q->role($this->roleFilter));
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
        $this->editing = $id ? User::find($id) : null;
        $this->form->setUser($this->editing);
        $this->form->roles = $this->editing ? $this->editing->getRoleNames()->toArray() : [];
        $this->showModal = true;
    }

    public function save(): void
    {
        if ($this->editing) {
            $this->form->update();
            Flux::toast('Utilisateur mis à jour', variant: 'success');
        } else {
            $this->form->store();
            Flux::toast('Utilisateur créé', variant: 'success');
        }
        $this->reset(['showModal']);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        User::find($this->deletingId)?->delete();
        Flux::toast('Utilisateur supprimé', variant: 'success');
        $this->reset(['showDeleteModal', 'selected', 'selectAll']);
    }

    public function with(): array
    {
        $users = $this->filteredQuery()
            ->with('roles')
            ->orderBy($this->sortField, $this->sortDirection)
            ->simplePaginate(10);

        return [
            'users'    => $users,
            'allRoles' => Role::pluck('name')->toArray(),
        ];
    }

    public function confirmBulkDelete(): void
    {
        $this->showBulkDeleteModal = true;
    }

    public function bulkDelete(): void
    {
        User::whereIn('id', $this->selected)->delete();
        Flux::toast(
            heading: 'Utilisateurs supprimés',
            text: count($this->selected) . ' élément(s) supprimé(s).',
            variant: 'success',
        );
        $this->reset(['selected', 'selectAll']);
        $this->dispatch('close-modal', 'bulk-delete');
    }

    // Open password change modal for a given user
    public function openPasswordModal(int $id): void
    {
        $this->passwordUserId = $id;
        $this->reset(['newPassword', 'newPassword_confirmation']);
        $this->showPasswordModal = true;
    }

    // Update user's password
    public function updatePassword(): void
    {
        $this->validate([
            'newPassword' => 'required|min:8|confirmed',
        ], [
            'newPassword.required' => 'Le mot de passe est requis.',
            'newPassword.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'newPassword.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        $user = User::find($this->passwordUserId);
        if ($user) {
            $user->update(['password' => Hash::make($this->newPassword)]);
            Flux::toast('Mot de passe mis à jour', variant: 'success');
        }

        $this->reset(['showPasswordModal', 'passwordUserId', 'newPassword', 'newPassword_confirmation']);
    }
}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.administration')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Administration', 'url' => '/'],
            ['label' => 'Liste des utilisateurs', 'url' => ''],
        ]"/>
    @endsection
    @if(!$users)
        <x-ui.empty-state title="Aucun utilisateur de disponible"
                          description="Créez les utilisateurs pour votre application">
            <flux:button wire:click="create" icon="plus" @class('font-mono uppercase')>
                Creer votre organisation
            </flux:button>
        </x-ui.empty-state>
    @else
        {{-- Settings Panel --}}
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Liste des utilisateurs
                    </div>
                    <p class="text-sm text-zinc-500">Ci-dessous l'ensemble des utilisateurs de votre base de données</p>
                </div>
                <div>
                    <flux:button wire:click="openModal()" icon="plus" variant="primary">
                        Nouvel utilisateur
                    </flux:button>
                </div>
            </x-slot>
            {{-- Callout sélection --}}
            @if(count($selected))
                <flux:callout icon="exclamation-triangle" variant="danger" inline class="mb-5">
                    <flux:callout.heading>
                        <b>{{ count($selected) }}</b> utilisateur(s) sélectionné(s)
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

            {{-- Header --}}
            <div class="flex items-center space-x-4 mb-4">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher..." icon="magnifying-glass" class="max-w-xs" />
                <flux:dropdown>
                    <flux:button icon="funnel" tooltip="Filter par rôles">Rôle</flux:button>
                    <flux:menu>
                        <flux:menu.item wire:click="$set('roleFilter', null)" class="font-mono uppercase">Tous</flux:menu.item>
                        @foreach($allRoles as $role)
                            <flux:menu.item wire:click="$set('roleFilter', '{{ $role }}')" class="font-mono uppercase">{{ ucfirst($role) }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </div>

            {{-- Table --}}
            <flux:table :paginate="$users">
                <flux:table.columns>
                    <flux:table.column>
                        <flux:checkbox wire:model.live="selectAll" />
                    </flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'name'" :direction="$sortDirection" wire:click="sortBy('name')">
                        NOM
                    </flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'email'" :direction="$sortDirection" wire:click="sortBy('email')">
                        EMAIL
                    </flux:table.column>
                    <flux:table.column>Pseudo</flux:table.column>
                    <flux:table.column>Rôles</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($users as $user)
                        <flux:table.row :key="$user->id">
                            <flux:table.cell>
                                <flux:checkbox wire:model.live="selected" value="{{ $user->id }}" />
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold">{{ $user->name }}</flux:table.cell>
                            <flux:table.cell>{{ $user->email }}</flux:table.cell>
                            <flux:table.cell class="font-semibold">{{ $user->pseudo ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="font-mono uppercase text-black">{{ $user->getRoleNames()->implode(', ') }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex space-x-1">
                                    <flux:button wire:click="openModal({{ $user->id }})" size="sm" icon="pencil" tooltip="Modifier"/>
                                    <flux:button wire:click="openPasswordModal({{ $user->id }})" size="sm" icon="key" tooltip="Changer mot de passe"/>
                                    <flux:button wire:click="confirmDelete({{ $user->id }})" variant="danger" size="sm" icon="trash" tooltip="Supprimer"/>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </x-ui.card>
    @endif

    {{-- Modal unique --}}
    <flux:modal wire:model="showModal" class="w-full">
        <form wire:submit="save" class="space-y-6">
            <div class="mt-2 mb-10">
                @if($editing)
                    <flux:heading size="lg">
                        Modifier l'utilisateur
                    </flux:heading>
                    <flux:description>
                        Modifier les informations concernant l'utilisateur
                    </flux:description>
                @else
                    <flux:heading size="lg">
                       Creation d'un nouvel utilisateur
                    </flux:heading>
                    <flux:description>
                        Saisir les différentes informations du formulaire pour créer votre utilisateur
                    </flux:description>
                @endif
                <flux:separator class="my-3"/>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <flux:input wire:model="form.name" label="Nom *" required />
                    @error('form.name') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <flux:input wire:model="form.email" label="Email *" type="email" required />
                    @error('form.email') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                </div>

                @if(!$editing)
                    <div>
                        <flux:input wire:model="form.password" label="Mot de passe *" type="password" required />
                        @error('form.password') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <flux:input wire:model="form.password_confirmation" label="Confirmer mot de passe *" type="password" required />
                        @error('form.password_confirmation') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div>
                    <flux:input wire:model="form.pseudo" label="Pseudo" />
                    @error('form.pseudo') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <flux:input wire:model="form.jobtitle" label="Poste" />
                    @error('form.jobtitle') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <div class="mt-2 space-y-2">
                    <flux:checkbox.group label="Rôles" variant="cards" class="flex-col">
                        @foreach($allRoles as $role)
                            <flux:checkbox
                                wire:model="form.roles"
                                value="{{ $role }}"
                                label="{{ ucfirst($role) }}"
                                class="font-mono uppercase"
                            />
                        @endforeach
                    </flux:checkbox.group>
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showModal', false)" variant="ghost" class="pl-4">Annuler</flux:button>
                <flux:button type="submit" variant="primary" class="pl-4">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal suppression --}}
    <flux:modal wire:model="showDeleteModal">
        <div class="space-y-4">
            <h3 class="text-lg font-semibold">Confirmer la suppression</h3>
            <p>Êtes-vous sûr ? Cette action est irréversible.</p>
            <div class="flex justify-end space-x-2">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost" class="pl-4">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger" class="pl-4">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showBulkDeleteModal">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer {{ count($selected) }} utilisateur(s)</flux:heading>
            <flux:text class="mt-2">
                <p>Êtes-vous sûr ? Cette action est irréversible.</p>
            </flux:text>

            <div class="flex justify-end space-x-2">
                <flux:modal.close>
                    <flux:button variant="ghost" class="pl-4">Annuler</flux:button>
                </flux:modal.close>
                <flux:button wire:click="bulkDelete" variant="danger" class="pl-4">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal: change password --}}
    <flux:modal wire:model="showPasswordModal">
        <form wire:submit="updatePassword" class="space-y-6">
            <div class="mt-2 mb-4">
                <flux:heading size="lg">Changer le mot de passe</flux:heading>
                <flux:description>Définir un nouveau mot de passe pour cet utilisateur</flux:description>
                <flux:separator class="my-3"/>
            </div>

            <div class="grid grid-cols-1 gap-4">
                <div>
                    <flux:input type="password" wire:model.defer="newPassword" label="Nouveau mot de passe *" required />
                    @error('newPassword') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <flux:input type="password" wire:model.defer="newPassword_confirmation" label="Confirmer le mot de passe *" required />
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showPasswordModal', false)" variant="ghost" class="pl-4">Annuler</flux:button>
                <flux:button type="submit" variant="primary" class="pl-4">Mettre à jour</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
