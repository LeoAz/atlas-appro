<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Administration;

use App\Models\Administration\Organisation;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Form;
use Livewire\WithFileUploads;

class OrganisationForm extends Form
{
    use WithFileUploads;

    public ?Organisation $organisation = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string|max:50')]
    public ?string $acronym = null;

    #[Validate('nullable|string')]
    public ?string $address = null;

    #[Validate('nullable|string|max:50')]
    public ?string $nif = null;

    #[Validate('nullable|string|max:50')]
    public ?string $tel = null;

    #[Validate('nullable|string|max:50')]
    public ?string $fax = null;

    #[Validate('nullable|string|max:50')]
    public ?string $cell = null;

    #[Validate('nullable|string|max:50')]
    public ?string $bp = null;

    #[Validate('nullable|email|max:255')]
    public ?string $email = null;

    #[Validate('nullable|image|max:1024')]
    public $logo = null;

    public ?string $existingLogoUrl = null;

    public function setOrganisation(?Organisation $organisation): void
    {
        $this->organisation = $organisation;

        if ($organisation) {
            $this->fill([
                'name' => $organisation->name,
                'acronym' => $organisation->acronym,
                'address' => $organisation->address,
                'nif' => $organisation->nif,
                'tel' => $organisation->tel,
                'fax' => $organisation->fax,
                'cell' => $organisation->cell,
                'bp' => $organisation->bp,
                'email' => $organisation->email,
                'existingLogoUrl' => $organisation->logo ? Storage::url($organisation->logo) : null,
            ]);
        } else {
            $this->reset();
        }
    }

    public function store(): Organisation
    {
        $validated = $this->validate();
        $data = $this->prepareData($validated);

        return Organisation::create($data);
    }

    public function update(): Organisation
    {
        $validated = $this->validate();
        $data = $this->prepareData($validated);

        $this->organisation->update($data);
        return $this->organisation->fresh();
    }

    private function prepareData(array $validated): array
    {
        $data = collect($validated)
            ->except('logo')
            ->toArray();

        // Gérer le logo
        if ($this->logo) {
            // Supprimer l'ancien logo si en mode edit
            if ($this->organisation && $this->organisation->logo) {
                Storage::disk('public')->delete($this->organisation->logo);
            }
            $data['logo'] = $this->logo->store('logos', 'public');
        }

        return $data;
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function isEditMode(): bool
    {
        return $this->organisation !== null;
    }
}
