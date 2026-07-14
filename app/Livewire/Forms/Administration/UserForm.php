<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Administration;

use App\Models\Administration\User;
use Livewire\Attributes\Validate;
use Livewire\Form;
use Livewire\WithFileUploads;

class UserForm extends Form
{
    use WithFileUploads;

    public ?User $user = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|email|max:255')]
    public string $email = '';

    #[Validate('nullable|string|max:50')]
    public ?string $pseudo = null;

    #[Validate('nullable|string|max:255')]
    public ?string $jobtitle = null;

    #[Validate('nullable|string|min:8|confirmed')]
    public ?string $password = null;

    #[Validate('nullable|string|required_with:password')]
    public ?string $password_confirmation = null;

    #[Validate('array')]
    public array $roles = [];

    public function setUser(?User $user): void
    {
        $this->user = $user;

        if ($user) {
            $this->fill([
                'name'     => $user->name,
                'email'    => $user->email,
                'pseudo'   => $user->pseudo,
                'jobtitle' => $user->jobtitle,
                'roles'    => $user->getRoleNames()->toArray(),
            ]);
        } else {
            $this->reset();
        }
    }

    public function store(): User
    {
        $validated = $this->validate();
        $data = $this->prepareData($validated);

        $user = User::create($data);
        $user->syncRoles($this->roles);

        return $user;
    }


    public function update(): User
    {
        $validated = $this->validate();
        $data = $this->prepareData($validated);

        $this->user->update($data);
        $this->user->syncRoles($this->roles);

        return $this->user->fresh();
    }

    private function prepareData(array $validated): array
    {
        $data = collect($validated)
            ->except(['password_confirmation', 'roles'])
            ->filter(fn ($value, $key) => $key !== 'password' || filled($value)) // retire password si vide
            ->toArray();

        // Seulement si un nouveau mot de passe est fourni
        if (!empty($validated['password'])) {
            $data['password'] = bcrypt($validated['password']);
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
        return $this->user !== null;
    }
}
