<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Operation;

use App\Models\Operation\Deposit;
use App\Models\Operation\Compartement;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Validate;
use Livewire\Form;

class DepositForm extends Form
{
    public ?Deposit $deposit = null;
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|max:255')]
    public string $city = '';

    #[Validate('required|integer|min:0')]
    public int $capacity = 1;

    #[Validate('boolean')]
    public bool $is_stokage = true;

    #[Validate('nullable|integer|exists:providers,id')]
    public ?int $provider_id = null;

    #[Validate('array')]
    public array $compartments = [];

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:0'],
            'is_stokage' => ['boolean'],
            'provider_id' => ['nullable', 'integer', 'exists:providers,id'],
            'compartments' => ['array'],
            'compartments.*.id' => ['nullable', 'integer', 'exists:compartements,id'],
            'compartments.*.name' => ['exclude_if:compartments.*._delete,true', 'required', 'string', 'max:255'],
            'compartments.*.quantity' => ['exclude_if:compartments.*._delete,true', 'required', 'integer', 'min:0'],
            'compartments.*.product_id' => ['exclude_if:compartments.*._delete,true', 'required', 'integer', 'exists:products,id', 'distinct'],
        ];
    }

    public function setDeposit(?Deposit $deposit): void
    {
        $this->deposit = $deposit;

        if ($deposit) {
            $this->fill([
                'name'        => (string) $deposit->name,
                'city'        => (string) $deposit->city,
                'capacity'    => (int) $deposit->capacity,
                'is_stokage'  => (bool) $deposit->is_stokage,
                'provider_id' => $deposit->provider_id ? (int) $deposit->provider_id : null,
            ]);

            // Charger les compartiments existants
            $this->compartments = $deposit->compartments->map(function ($compartment) {
                return [
                    'id' => $compartment->id,
                    'name' => $compartment->name,
                    'quantity' => $compartment->quantity,
                    'product_id' => $compartment->product_id,
                ];
            })->toArray();
        } else {
            $this->reset();
            $this->compartments = [];
        }
    }

    public function addCompartment(): void
    {
        $this->compartments[] = [
            'name' => '',
            'quantity' => 0,
            'product_id' => null,
            'is_new' => true,
        ];
    }

    public function removeCompartment(int $index): void
    {
        if (isset($this->compartments[$index]['id'])) {
            $this->compartments[$index]['_delete'] = true;
        } else {
            unset($this->compartments[$index]);
        }
        $this->compartments = array_values($this->compartments);
    }

    public function store(): Deposit
    {
        $validated = $this->validate();

        return DB::transaction(function () use ($validated) {
            $depositData = Arr::only($validated, ['name', 'city', 'capacity', 'is_stokage', 'provider_id']);
            $deposit = Deposit::create($depositData);

            // Création des compartiments (exclure ceux marqués pour suppression)
            foreach ($validated['compartments'] ?? [] as $compartment) {
                if (isset($compartment['_delete']) && $compartment['_delete'] === true) {
                    continue;
                }
                $deposit->compartments()->create([
                    'name' => $compartment['name'],
                    'quantity' => (int) $compartment['quantity'],
                    'product_id' => (int) $compartment['product_id'],
                ]);
            }

            return $deposit;
        });
    }

    public function update(): Deposit
    {
        $validated = $this->validate();

        return DB::transaction(function () use ($validated) {
            $this->deposit->update(Arr::only($validated, ['name', 'city', 'capacity', 'is_stokage', 'provider_id']));

            // Mise à jour des compartiments
            foreach ($validated['compartments'] ?? [] as $compartment) {
                if (isset($compartment['_delete']) && $compartment['_delete'] === true && isset($compartment['id'])) {
                    Compartement::find($compartment['id'])?->delete();
                    continue;
                }

                if (isset($compartment['id'])) {
                    // Mettre à jour le compartiment existant
                    $existing = Compartement::find($compartment['id']);
                    if ($existing) {
                        $existing->update([
                            'name' => $compartment['name'],
                            'quantity' => (int) $compartment['quantity'],
                            'product_id' => (int) $compartment['product_id'],
                        ]);
                    }
                } else {
                    // Créer un nouveau compartiment
                    $this->deposit->compartments()->create([
                        'name' => $compartment['name'],
                        'quantity' => (int) $compartment['quantity'],
                        'product_id' => (int) $compartment['product_id'],
                    ]);
                }
            }

            return $this->deposit->fresh();
        });
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->compartments = [];
    }

    public function isEditMode(): bool
    {
        return $this->deposit !== null;
    }
}
