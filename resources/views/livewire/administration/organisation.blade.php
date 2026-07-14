<?php

use App\Livewire\Forms\Administration\OrganisationForm;
use App\Models\Administration\Organisation;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public OrganisationForm $form;
    public ?Organisation $organisation = null;

    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public bool $settingsMode = false;
    public string $orgName = '';

    public function mount(): void
    {
        $this->organisation = Organisation::first();
        $this->settingsMode = !is_null($this->organisation);
        $this->form->setOrganisation($this->organisation);
    }

    public function create(): void
    {
        $this->form->setOrganisation(null);
        $this->showModal = true;
    }

    public function edit(): void
    {
        $this->form->setOrganisation($this->organisation);
        $this->showModal = true;
    }

    public function save(): void
    {
        // Create or update and get the fresh organisation model
        $saved = $this->form->isEditMode()
            ? $this->form->update()
            : $this->form->store();

        // Sync component state so the UI reflects the new data immediately
        $this->organisation = $saved;
        $this->settingsMode = true;
        $this->form->setOrganisation($this->organisation);

        Flux::toast(
            heading: $this->form->isEditMode() ? 'Organisation mise à jour' : 'Organisation crée',
            text: 'Les informations ont été enregistré avec succès.',
            variant: 'success',
        );

        $this->showModal = false;
    }

    public function with(): array
    {
        return [
            'organisation' => $this->organisation,
        ];
    }

    public function confirmDelete(): void
    {
        $this->orgName = $this->organisation?->name ?? '';
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->organisation) {
            if ($this->organisation->logo) {
                Storage::disk('public')->delete($this->organisation->logo);
            }
            $this->organisation->delete();
            $this->organisation = null;       // nettoie l’objet
            $this->settingsMode = false;
        }

        // Reset the embedded form to avoid stale preview URLs causing 404s
        $this->form->resetForm();

        Flux::toast(
            heading: 'Organisation supprimée',
            text: 'Les informations ont été supprimées avec succès.',
            variant: 'success',
        );
        $this->showDeleteModal = false;
    }

}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.administration')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Administration', 'url' => '/'],
            ['label' => 'Votre organisation', 'url' => ''],
        ]"/>
    @endsection
    @if(!$settingsMode)
        <x-ui.empty-state title="Aucune organisation de disponible"
                          description="Créez la seule organisation dont votre application aura besoin.">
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
                        Details de l'organisation
                    </div>
                    <p class="text-sm text-zinc-500">Ci-dessous les détails des informations de votre organistation</p>
                </div>
                <div>
                    <flux:button wire:click="edit" icon="pencil" variant="primary">
                        Modifier
                    </flux:button>
                    <flux:button wire:click="confirmDelete" icon="trash" variant="danger">
                        Supprimer
                    </flux:button>
                </div>
            </x-slot>
            <div class="mx-auto max-w-4xl space-y-16 sm:space-y-20 lg:mx-0 lg:max-w-none">
                <div>
                    <dl class="divide-y divide-gray-100 text-sm/6">
                        {{-- Logo (pleine largeur) --}}
                        <div class="py-6 flex items-center">
                            <dt class="font-medium text-gray-900 w-32 shrink-0 font-mono uppercase">Logo</dt>
                            <dd>
                                @if($organisation?->logo)
                                    <img src="{{ Storage::url($organisation->logo) }}" alt="Logo"
                                         class="h-16 w-16 rounded-lg object-cover">
                                @else
                                    <span class="text-gray-400 font-mono uppercase">Aucun logo</span>
                                @endif
                            </dd>
                        </div>

                        {{-- Champs en 2 colonnes, même ligne --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 py-6">
                            <div class="flex">
                                <dt class="font-medium text-gray-900 w-32 shrink-0 font-mono uppercase">Nom:</dt>
                                <dd class="text-gray-600">{{ $organisation?->name ?? '-' }}</dd>
                            </div>
                            <div class="flex">
                                <dt class="font-medium text-gray-900 w-32 shrink-0 font-mono uppercase">Acronyme:</dt>
                                <dd class="text-gray-600">{{ $organisation?->acronym ?? '-' }}</dd>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 py-6">
                            <div class="flex">
                                <dt class="font-medium text-gray-900 w-32 shrink-0 font-mono uppercase">Email:</dt>
                                <dd class="text-gray-600">{{ $organisation?->email ?? '-' }}</dd>
                            </div>
                            <div class="flex">
                                <dt class="font-medium text-gray-900 w-32 shrink-0 font-mono uppercase">Téléphone:</dt>
                                <dd class="text-gray-600 font-mono uppercase">{{ $organisation?->tel ?? '-' }}</dd>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 py-6">
                            <div class="flex">
                                <dt class="font-medium text-gray-900 w-32 shrink-0 font-mono uppercase">Cell:</dt>
                                <dd class="text-gray-600 font-mono uppercase">{{ $organisation?->cell ?? '-' }}</dd>
                            </div>
                            <div class="flex">
                                <dt class="font-medium text-gray-00 w-32 shrink-0 font-mono uppercase">Fax:</dt>
                                <dd class="text-gray-600 font-mono uppercase">{{ $organisation?->fax ?? '-' }}</dd>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 py-6">
                            <div class="flex">
                                <dt class="font-medium text-gray-900 w-32 shrink-0 font-mono uppercase">NIF:</dt>
                                <dd class="text-gray-600 font-mono uppercase">{{ $organisation?->nif ?? '-' }}</dd>
                            </div>
                            <div class="flex">
                                <dt class="font-medium text-gray-900 w-32 shrink-0 font-mono uppercase">Adresse:</dt>
                                <dd class="text-gray-600">{{ $organisation?->address ?? '-' }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </div>
        </x-ui.card>
    @endif

    {{-- Modal --}}
    <flux:modal wire:model="showModal" variant="flyout">
        <div class="my-5">
            <flux:heading size="lg">
                {{ $form->isEditMode() ? 'Modifier de votre organisation' : 'Creation de votre organisation' }}
            </flux:heading>
            <flux:description>
                {{ $form->isEditMode() ? 'Modifier les informations de votre organisation et valider le formulaire' : 'Saisir les différentes informations du formulaire pour créer votre organisation' }}
            </flux:description>
            <flux:separator class="my-3"/>
        </div>
        <form wire:submit="save" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Logo + prévisualisation --}}
                <div class="md:col-span-2">
                    <flux:label>Logo</flux:label>
                    <div class="mt-2 flex items-start space-x-4">
                        <!-- Preview -->
                        <div class="shrink-0">
                            @if($form->logo)
                                <img src="{{ $form->logo->temporaryUrl() }}" alt="Preview"
                                     class="h-24 w-24 rounded-lg object-cover border border-zinc-200">
                            @elseif($form->existingLogoUrl)
                                <img src="{{ $form->existingLogoUrl }}" alt="Logo actuel"
                                     class="h-24 w-24 rounded-lg object-cover border border-zinc-200">
                            @else
                                <div
                                    class="h-24 w-24 rounded-lg bg-zinc-100 flex items-center justify-center border border-zinc-200">
                                    <flux:icon name="photo" class="h-8 w-8 text-zinc-400"/>
                                </div>
                            @endif
                        </div>

                        <!-- Upload button (well-placed) -->
                        <div class="flex flex-col justify-center">
                            <label
                                class="inline-flex items-center px-3 py-1.5 border border-zinc-300 rounded-md text-sm bg-white hover:bg-zinc-50 cursor-pointer">
                                <flux:icon name="arrow-up-tray" class="w-4 h-4 mr-2"/>
                                Choisir un fichier
                                <input type="file" wire:model="form.logo" accept="image/*" class="sr-only">
                            </label>

                            @error('form.logo')
                            <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- 2 colonnes --}}
                <flux:input wire:model="form.name" label="Nom *" required/>
                <flux:input wire:model="form.acronym" label="Acronyme"/>
                <flux:input wire:model="form.email" label="Email" type="email"/>
                <flux:input wire:model="form.tel" label="Téléphone"/>
                <flux:input wire:model="form.cell" label="Cell"/>
                <flux:input wire:model="form.fax" label="Fax"/>
                <flux:input wire:model="form.nif" label="NIF"/>
                <flux:input wire:model="form.bp" label="Boîte Postale"/>
            </div>

            <flux:textarea wire:model="form.address" label="Adresse" rows="4"/>

            {{-- Actions --}}
            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showModal', false)" variant="ghost" class="pl-4">Annuler
                </flux:button>
                <flux:button type="submit" variant="primary" class="pl-4">Sauvegarder</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal de confirmation --}}
    <flux:modal wire:model="showDeleteModal">
        <div class="space-y-4">
            <h3 class="text-lg font-medium text-gray-900">Confirmer la suppression</h3>
            <p class="text-sm text-gray-600">
                Êtes-vous sûr de vouloir supprimer définitivement votre organisation <br>
                <strong>{{ $orgName }}</strong> ? <br>
                Cette action est irréversible.
            </p>

            <div class="flex justify-end space-x-3">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger" icon="trash">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
