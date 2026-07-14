<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Administration;

use App\Models\Administration\Role;
use Livewire\Attributes\Validate;
use Livewire\Form;

class RoleForm extends Form
{
    public ?Role $role = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|max:255')]
    public string $guard_name = 'web';

    public function setRole(?Role $role): void
    {
        $this->role  = $role;
        $this->fill([
            'name'  => $role?->name  ?? '',
            'guard_name' => $role?->guard_name ?? 'web',
        ]);
    }

    public function store(): Role
    {
        $validated = $this->validate();
        return Role::create($validated);
    }

    public function update(): Role
    {
        $validated = $this->validate();
        $this->role->update($validated);
        return $this->role->fresh();
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function isEditMode(): bool
    {
        return $this->role !== null;
    }
}
